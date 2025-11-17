<?php

namespace App\Livewire\Kpi;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\project\Project;

class ProjectsKpi extends Component
{
    // Filtros
    public ?int $project_id = null;
    public ?string $from = null; // Y-m-d
    public ?string $to   = null; // Y-m-d

    // Datos de selects
    public array $projects = [];

    // Payload charts
    public array $payload = [];

    public function mount(): void
    {
        $this->from = now()->subDays(29)->toDateString();
        $this->to   = now()->toDateString();
        $this->projects = Project::orderBy('name')->get(['id','name'])->toArray();

        $this->loadData();
    }

    public function updated($prop): void
    {
        if (in_array($prop, ['project_id','from','to'], true)) {
            $this->loadData();
        }
    }


    protected function baseTasksQuery()
    {
        $from = ($this->from ?: now()->toDateString()) . ' 00:00:00';
        $to   = ($this->to   ?: now()->toDateString()) . ' 23:59:59';

        $q = DB::table('project_tasks as t')
            ->whereBetween('t.start_date', [$from, $to]);

        if ($this->project_id) {
            $q->where('t.project_id', $this->project_id);
        }

        return $q;
    }

    protected function loadData(): void
    {
        $from = Carbon::parse($this->from ?? now()->toDateString())->startOfDay();
        $to   = Carbon::parse($this->to   ?? now()->toDateString())->endOfDay();
        $nowRef = $to->copy(); // para "vencidas" y retraso

        $openStatuses = ['Pendiente','En Progreso','En pruebas','Retrasada'];

        $base = $this->baseTasksQuery();

        // -------- Totales base --------
        $totalTasks = (clone $base)->count();

        // Avance ponderado por tareas: SUM(weight*progress)/SUM(weight)
        $agg = (clone $base)
            ->selectRaw('COALESCE(SUM(t.weight * t.progress_pct),0) as num, COALESCE(SUM(t.weight),0) as den')
            ->first();
        $progressTasks = ($agg->den > 0) ? round(($agg->num / $agg->den), 2) : 0.0;

        // Avance ponderado por hitos (si hay hitos con weight_pct>0, pondera; si no, fallback a tareas)
        $milestoneRows = (clone $base)
            ->whereNotNull('t.milestone_id')
            ->join('project_milestones as m', 'm.id', '=', 't.milestone_id')
            ->selectRaw('m.id, m.weight_pct, COALESCE(SUM(t.weight * t.progress_pct),0) as num, COALESCE(SUM(t.weight),0) as den')
            ->groupBy('m.id','m.weight_pct')
            ->get();

        $sumWeightsPct = 0; $sumMilestoneProgWeighted = 0.0;
        foreach ($milestoneRows as $r) {
            $mp = ($r->den > 0) ? ($r->num / $r->den) : 0.0;      // progreso del hito 0-100
            $w  = (int) $r->weight_pct;
            if ($w > 0) {
                $sumWeightsPct += $w;
                $sumMilestoneProgWeighted += ($mp * $w);
            }
        }
        $progressMilestones = ($sumWeightsPct > 0)
            ? round($sumMilestoneProgWeighted / $sumWeightsPct, 2)
            : $progressTasks;

        // % tareas a tiempo (completadas con updated_at <= due_date)
        $completedBase = (clone $base)->where('t.status', 'Completada')->whereNotNull('t.due_date');
        $completedTotal = (int) (clone $completedBase)->count();
        $completedOnTime = (int) (clone $completedBase)
            ->whereRaw('DATE(t.updated_at) <= t.due_date')
            ->count();
        $pctOnTime = ($completedTotal > 0) ? round(100.0 * $completedOnTime / $completedTotal, 2) : 0.0;

        // % tareas vencidas (SLA breach) -> abiertas y due_date < nowRef
        $openCount = (int) (clone $base)->whereIn('t.status', $openStatuses)->count();
        $overdueOpen = (int) (clone $base)
            ->whereIn('t.status', $openStatuses)
            ->whereNotNull('t.due_date')
            ->where('t.due_date', '<', $nowRef->toDateString())
            ->count();
        $pctOverdue = ($openCount > 0) ? round(100.0 * $overdueOpen / $openCount, 2) : 0.0;

        // Retraso promedio (días) -> abiertos vencidos + completados tarde
        $lateOpenRows = (clone $base)
            ->whereIn('t.status', $openStatuses)
            ->whereNotNull('t.due_date')
            ->where('t.due_date', '<', $nowRef->toDateString())
            ->get(['t.due_date']);

        $lateCompletedRows = (clone $base)
            ->where('t.status', 'Completada')
            ->whereNotNull('t.due_date')
            ->whereRaw('DATE(t.updated_at) > t.due_date')
            ->get(['t.due_date','t.updated_at']);

        $sumDays = 0; $nLate = 0;

        foreach ($lateOpenRows as $r) {
            $dd = Carbon::parse($r->due_date)->endOfDay();
            $sumDays += max(0, $dd->diffInDays($nowRef));
            $nLate++;
        }
        foreach ($lateCompletedRows as $r) {
            $dd = Carbon::parse($r->due_date)->endOfDay();
            $ud = Carbon::parse($r->updated_at ?? $nowRef);
            $sumDays += max(0, $dd->diffInDays($ud));
            $nLate++;
        }
        $avgDelayDays = ($nLate > 0) ? round($sumDays / $nLate, 2) : 0.0;

        // WIP actual
        $wip = (int) (clone $base)->whereIn('t.status', $openStatuses)->count();

        // Backlog
        $backlog = (int) (clone $base)->where('t.status', 'Pendiente')->count();

        // % sin due_date
        $noDue = (int) (clone $base)->whereNull('t.due_date')->count();
        $pctNoDue = ($totalTasks > 0) ? round(100.0 * $noDue / $totalTasks, 2) : 0.0;

        // % "En pruebas"
        $inQa = (int) (clone $base)->where('t.status', 'En pruebas')->count();
        $pctInQa = ($totalTasks > 0) ? round(100.0 * $inQa / $totalTasks, 2) : 0.0;

        // % sin responsable
        $noAssignee = (int) (clone $base)
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('project_task_assignees as ta')
                    ->whereColumn('ta.project_task_id', 't.id');
            })
            ->count();
        $pctNoAssignee = ($totalTasks > 0) ? round(100.0 * $noAssignee / $totalTasks, 2) : 0.0;

        // Serie diaria simple (área): tareas creadas por día: Backlog (Pendiente) vs WIP (resto abiertos)
        $daily = (clone $base)
            ->selectRaw('DATE(t.start_date) as d, t.status, COUNT(*) as c')
            ->groupBy('d','t.status')
            ->orderBy('d')
            ->get();

        // Construir ejes por día
        $days = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $days[] = $d->toDateString();
        }
        $seriesBacklog = array_fill(0, count($days), 0);
        $seriesWip     = array_fill(0, count($days), 0);

        $dayIndex = array_flip($days);

        foreach ($daily as $row) {
            $idx = $dayIndex[$row->d] ?? null;
            if ($idx === null) continue;
            if ($row->status === 'Pendiente') {
                $seriesBacklog[$idx] += (int)$row->c;
            } elseif (in_array($row->status, $openStatuses, true) && $row->status !== 'Pendiente') {
                $seriesWip[$idx] += (int)$row->c;
            }
        }

        $this->payload = [
            'cards' => [
                'wip' => $wip,
                'backlog' => $backlog,
                'total' => (int)$totalTasks,
                'avgDelayDays' => $avgDelayDays,
            ],
            'gauges' => [
                'progressTasks'      => round($progressTasks, 2),
                'progressMilestones' => round($progressMilestones, 2),
                'pctOnTime'          => $pctOnTime,
                'pctOverdue'         => $pctOverdue,
                'pctNoDue'           => $pctNoDue,
                'pctInQa'            => $pctInQa,
                'pctNoAssignee'      => $pctNoAssignee,
            ],
            'areaDaily' => [
                'labels' => $days,
                'series' => [
                    [ 'name' => 'Pendiente (creadas/día)', 'data' => $seriesBacklog ],
                    [ 'name' => 'En trabajo (creadas/día)', 'data' => $seriesWip ],
                ]
            ],
        ];

        // Dispara evento para Alpine/Apex y muestra loader amigable
        $this->dispatch('kpi-projects-updated', payload: $this->payload);
    }

    public function render()
    {
        return view('livewire.kpi.projects-kpi', [
            'projects' => $this->projects,
            'payload'  => $this->payload,
        ]);
    }
}

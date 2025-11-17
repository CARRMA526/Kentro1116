<?php

namespace App\Livewire\Projects;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProjectsGantt extends Component
{
    // Filtros
    public ?int $project_id  = null;
    public ?string $status   = null; // Pendiente, En Progreso, En pruebas, Retrasada, Completada, Cancelada
    public ?int $assignee_id = null;

    // Opciones de selects
    public array $projects  = [];
    public array $statuses  = ['Pendiente','En Progreso','En pruebas','Retrasada','Cancelada','Completada'];
    public array $assignees = [];

    // Payload para DHTMLX Gantt
    public array $payload = ['data' => [], 'links' => []];

    public function mount(): void
    {
        $this->projects = DB::table('projects')
            ->orderBy('name')->get(['id','name'])
            ->map(fn($r) => ['id'=>$r->id,'name'=>$r->name])->toArray();

        $this->assignees = DB::table('project_task_assignees as ta')
            ->join('users as u','u.id','=','ta.user_id')
            ->select('u.id','u.name')->distinct()->orderBy('u.name')->get()
            ->map(fn($r)=>['id'=>$r->id,'name'=>$r->name])->toArray();

        $this->loadData();
    }

    public function updated($prop): void
    {
        if (in_array($prop, ['project_id','status','assignee_id'], true)) {
            $this->loadData();
        }
    }

    /** Construye data (Proyecto > Hito > Tarea) y links (predecesores) */
    protected function loadData(): void
    {
        $q = DB::table('project_tasks as t')
            ->leftJoin('project_milestones as m','m.id','=','t.milestone_id')
            ->leftJoin('projects as p','p.id','=','t.project_id')
            ->selectRaw("
                t.id as task_id,
                t.project_id,
                p.name as project_name,
                t.milestone_id,
                m.title as milestone_title,
                t.title,
                t.status,
                t.progress_pct,
                t.priority,
                t.start_date,
                t.due_date,
                t.created_at,
                t.weight
            ");

        if ($this->project_id)  $q->where('t.project_id', $this->project_id);
        if ($this->status)      $q->where('t.status', $this->status);
        if ($this->assignee_id) {
            $assigneeId = $this->assignee_id;
            $q->whereExists(function($sub) use ($assigneeId) {
                $sub->selectRaw('1')
                    ->from('project_task_assignees as ta')
                    ->whereColumn('ta.project_task_id','t.id')
                    ->where('ta.user_id', $assigneeId);
            });
        }

        $rows = $q->orderBy('p.name')
                  ->orderBy('m.id')
                  ->orderBy('t.start_date')
                  ->orderBy('t.created_at')
                  ->get();

        $taskIds = $rows->pluck('task_id')->unique()->all();

        $assigneeMap = [];
        if ($taskIds) {
            $assigneeMap = DB::table('project_task_assignees as ta')
                ->join('users as u','u.id','=','ta.user_id')
                ->whereIn('ta.project_task_id', $taskIds)
                ->orderBy('u.name')
                ->get(['ta.project_task_id','u.name'])
                ->groupBy('project_task_id')
                ->map(fn($group) => $group->pluck('name')->all())
                ->toArray();
        }

        $predMap = [];
        if ($taskIds) {
            $predMap = DB::table('project_task_predecessors')
                ->whereIn('project_task_id', $taskIds)
                ->get(['project_task_id','predecessor_task_id'])
                ->groupBy('project_task_id')
                ->map(fn($group) => $group->pluck('predecessor_task_id')->all())
                ->toArray();
        }

        $data        = [];
        $links       = [];
        $seenProject = [];
        $seenMil     = [];

        // Acumuladores para progreso ponderado y rangos de fecha
        $milStats  = []; // [mKey => ['min'=>Carbon|null,'max'=>Carbon|null,'num'=>0,'den'=>0]]
        $projStats = []; // [pKey => ['num'=>0,'den'=>0]]

        foreach ($rows as $r) {
            $start = $this->resolveTaskStart($r);
            $end   = $this->resolveTaskEnd($r, $start);

            // Proyecto (nodo contenedor)
            $pKey = "p{$r->project_id}";
            if (!isset($seenProject[$pKey])) {
                $data[] = [
                    'id'         => $pKey,
                    'text'       => $r->project_name ?? "Proyecto {$r->project_id}",
                    'type'       => 'project',
                    'open'       => true,
                    'start_date' => $start->toDateString(),
                    'duration'   => 1,
                    'progress'   => 0,
                ];
                $seenProject[$pKey] = true;
                $projStats[$pKey] = ['num'=>0, 'den'=>0];
            }

            // Hito (nodo contenedor); uno especial para "Sin hito"
            $mKey = $r->milestone_id ? "m{$r->milestone_id}" : "m0-p{$r->project_id}";
            if (!isset($seenMil[$mKey])) {
                $data[] = [
                    'id'         => $mKey,
                    'text'       => $r->milestone_id ? ($r->milestone_title ?? "Hito #{$r->milestone_id}") : 'Sin hito',
                    'type'       => 'project',
                    'parent'     => $pKey,
                    'open'       => true,
                    'start_date' => $start->toDateString(),
                    'duration'   => 1,
                    'progress'   => 0,
                ];
                $seenMil[$mKey]  = true;
                $milStats[$mKey] = ['min'=>null, 'max'=>null, 'num'=>0, 'den'=>0];
            }

            // Fechas de tarea
            if ($end->lessThan($start)) $end = $start->copy()->addDay();
            $duration = max(1, $start->diffInDays($end));
            $pp100    = max(0, min(100, (int)$r->progress_pct));
            $progress = $pp100 / 100;

            // CSS por estado
            $cls = match ($r->status) {
                'Pendiente'    => 'st-pendiente',
                'En Progreso'  => 'st-progreso',
                'En pruebas'   => 'st-pruebas',
                'Retrasada'    => 'st-retraso',
                'Completada'   => 'st-completado',
                'Cancelada'    => 'st-cancelado',
                default        => 'st-pendiente',
            };

            $names = $assigneeMap[$r->task_id] ?? [];
            $taskText = $r->title;
            if (!empty($names)) {
                $taskText .= ' - ' . implode(', ', $names);
            }

            // Tarea
            $data[] = [
                'id'         => (string)$r->task_id,
                'text'       => $taskText,
                'parent'     => $mKey,
                'start_date' => $start->toDateString(),
                'duration'   => $duration,
                'progress'   => $progress,
                'status'     => $r->status,
                'priority'   => $r->priority,
                'css'        => $cls,
            ];

            // Link de dependencia
            $predecessors = $predMap[$r->task_id] ?? [];
            foreach ($predecessors as $predId) {
                $links[] = [
                    'id'     => 'l' . $predId . '_' . $r->task_id,
                    'source' => (string)$predId,
                    'target' => (string)$r->task_id,
                    'type'   => 0, // finish-to-start
                ];
            }

            // Rango de fechas por hito
            if (!$milStats[$mKey]['min'] || $start->lt($milStats[$mKey]['min'])) $milStats[$mKey]['min'] = $start->copy();
            if (!$milStats[$mKey]['max'] || $end->gt($milStats[$mKey]['max']))   $milStats[$mKey]['max'] = $end->copy();

            // Progreso ponderado (por weight)
            $w = max(1, (int)($r->weight ?? 1));
            $milStats[$mKey]['num'] += $w * $pp100;
            $milStats[$mKey]['den'] += $w;

            $projStats[$pKey]['num'] += $w * $pp100;
            $projStats[$pKey]['den'] += $w;
        }

        // Ajusta duraciÃ³n de hitos y asigna progreso ponderado (0..1)
        foreach ($data as &$node) {
            $id = (string)$node['id'];

            // Hitos
            if (str_starts_with($id, 'm')) {
                $st = $milStats[$id] ?? null;
                if ($st) {
                    if ($st['min'] && $st['max']) {
                        $node['start_date'] = $st['min']->toDateString();
                        $node['duration']   = max(1, $st['min']->diffInDays($st['max']));
                    }
                    if (($st['den'] ?? 0) > 0) {
                        $pct = $st['num'] / $st['den'];          // 0..100
                        $node['progress'] = round($pct / 100, 4); // 0..1
                    }
                }
            }
        }
        unset($node);

        // Progreso ponderado para proyectos (0..1)
        foreach ($data as &$node) {
            $id = (string)$node['id'];
            if (str_starts_with($id, 'p')) {
                $st = $projStats[$id] ?? null;
                if ($st && ($st['den'] ?? 0) > 0) {
                    $pct = $st['num'] / $st['den'];              // 0..100
                    $node['progress'] = round($pct / 100, 4);     // 0..1
                }
            }
        }
        unset($node);

        $this->payload = ['data' => $data, 'links' => $links];
        $this->dispatch('gantt-projects-updated', payload: $this->payload);
    }

    /**
     * Determina la fecha de inicio de una tarea, tolerando valores nulos.
     */
    protected function resolveTaskStart(object $row): Carbon
    {
        $raw = $row->start_date
            ?? $row->due_date
            ?? $row->created_at
            ?? now();

        return Carbon::parse($raw)->startOfDay();
    }

    /**
     * Calcula la fecha de tÃ©rmino a partir de due_date o un margen por defecto.
     */
    protected function resolveTaskEnd(object $row, Carbon $start): Carbon
    {
        if ($row->due_date) {
            return Carbon::parse($row->due_date)->endOfDay();
        }

        return $start->copy()->addDays(7);
    }

    public function render()
    {
        return view('livewire.projects.projects-gantt', [
            'projects'  => $this->projects,
            'statuses'  => $this->statuses,
            'assignees' => $this->assignees,
            'payload'   => $this->payload,
        ]);
    }
}

<?php

namespace App\Livewire\Kpi;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

// Catálogos
use App\Models\Warehouse;
use App\Models\TestStatus;
use App\Models\IncidentPriority;
use App\Models\IncidentType;
use App\Models\IncidentResponsible;
use App\Models\IncidentFlow;
use App\Models\Tool;

class TestsKpi extends Component
{
    // Filtros
    public ?int $warehouse_id         = null;
    public ?int $test_status_id       = null;
    public ?int $incident_priority_id = null;
    public ?int $incident_type_id     = null;
    public ?int $responsible_id       = null;
    public ?int $incident_flow_id     = null;
    public ?int $tool_id              = null;

    /**
     * Tri-estado: null=todos, '1'=GoLive, '0'=No GoLive
     * El toggle del UI alterna entre '1' y '0'; si quieres volver a "Todos" añade un select.
     */
    public $golive = null;

    public ?string $from = null; // Y-m-d
    public ?string $to   = null; // Y-m-d

    // Opciones para los selects
    public array $warehouses   = [];
    public array $allowedWarehouseIds = [];
    public array $statuses     = [];
    public array $priorities   = [];
    public array $types        = [];
    public array $responsibles = [];
    public array $flows        = [];
    public array $tools        = [];

    // Payload para charts
    public array $payload = [];

    public bool $lockWarehouse = false;

    public function mount(): void
    {
        $this->from = now()->subDays(29)->toDateString();
        $this->to   = now()->toDateString();

        $this->statuses     = TestStatus::orderBy('name')->get(['id','name'])->toArray();
        $this->priorities   = IncidentPriority::orderBy('name')->get(['id','name'])->toArray();
        $this->types        = IncidentType::orderBy('name')->get(['id','name'])->toArray();
        $this->responsibles = IncidentResponsible::orderBy('name')->get(['id','name'])->toArray();
        $this->flows        = IncidentFlow::orderBy('name')->get(['id','name'])->toArray();
        $this->tools        = Tool::orderBy('name')->get(['id','name'])->toArray();

        // --- Catálogo de almacenes por rol + lista de permitidos ---
        $this->warehouses = $this->buildWarehousesCatalog();
        $this->allowedWarehouseIds = array_map('intval', array_column($this->warehouses, 'id'));

        /** @var \App\Models\User|null $me */
        $me = Auth::user();

        // Operador / Key user → forzar su almacén y bloquear selector
        if ($me && method_exists($me, 'hasAnyRole') && $me->hasAnyRole(['operador','key_user'])) {
            $this->lockWarehouse = true;
            $wid = (int) ($me->warehouse_id ?? 0);

            if ($wid > 0) {
                $this->warehouse_id = $wid;
            } else {
                // sin almacén asignado → no habrá datos
                $this->warehouse_id = null;
                $this->warehouses   = [];
                $this->allowedWarehouseIds = [];
            }
        }

        // Consultor externo → respetar query param si viene; por defecto "Todos" (null)
        if ($me && method_exists($me, 'hasRole') && $me->hasRole('consultor_externo')) {
            if (empty($this->allowedWarehouseIds)) {
                $this->warehouse_id = null;
            } else {
                $param = request()->query('warehouse_id', null);
                if ($param === null || $param === '') {
                    $this->warehouse_id = null; // Todos los almacenes de su empresa
                } else {
                    $wid = (int) $param;
                    $this->warehouse_id = in_array($wid, $this->allowedWarehouseIds, true) ? $wid : null;
                }
            }
        }

        $this->loadData();
    }

    public function updated($prop): void
    {
        // Si está bloqueado por rol, impedir cambios en el almacén
        if ($prop === 'warehouse_id' && $this->lockWarehouse) {
            $this->warehouse_id = Auth::user()?->warehouse_id ?: null;
            $this->loadData();
            return;
        }

        // Normalización del select y refuerzo para consultor_externo
        if ($prop === 'warehouse_id') {
            // '' (opción "Todos…") → null; numérico → int
            $this->warehouse_id = ($this->warehouse_id === '' ? null : (int)$this->warehouse_id);

            /** @var \App\Models\User|null $me */
            $me = Auth::user();
            if ($me && method_exists($me, 'hasRole') && $me->hasRole('consultor_externo')) {
                if ($this->warehouse_id !== null && !in_array($this->warehouse_id, $this->allowedWarehouseIds, true)) {
                    $this->warehouse_id = null;
                }
            }
        }

        if (in_array($prop, [
            'warehouse_id','test_status_id','incident_priority_id',
            'incident_type_id','responsible_id','incident_flow_id','tool_id',
            'golive','from','to'
        ], true)) {
            $this->loadData();
        }
    }

    /** Catálogo de almacenes según el rol del usuario */
    protected function buildWarehousesCatalog(): array
    {
        $u = Auth::user();
        if (!$u) return [];

        // Operador / Key user: solo su almacén
        if ($u->hasAnyRole(['operador','key_user'])) {
            return $u->warehouse
                ? [['id' => $u->warehouse->id, 'name' => $u->warehouse->name]]
                : [];
        }

        // Consultor externo: almacenes de su empresa
        if ($u->hasRole('consultor_externo')) {
            if (!$u->company) {
                Log::warning("Usuario consultor_externo {$u->id} no tiene empresa asignada");
                return [];
            }

            $rows = $u->company->warehouses()
                ->orderBy('warehouses.name')
                ->get(['warehouses.id', 'warehouses.name']);

            return $rows->map(fn($w) => ['id' => (int)$w->id, 'name' => $w->name])->all();
        }

        // Root (u otros roles globales): todos
        return Warehouse::orderBy('name')
            ->get(['id','name'])
            ->map(fn($w) => ['id' => $w->id, 'name' => $w->name])
            ->all();
    }

    /** Aplica filtros comunes (tabla test con alias t) */
    protected function applyFilters($q)
    {
        if ($this->from) $q->where('t.opened_at', '>=', $this->from.' 00:00:00');
        if ($this->to)   $q->where('t.opened_at', '<=', $this->to.' 23:59:59');

        /** @var \App\Models\User|null $me */
        $me = Auth::user();

        // operador / key_user → forzar almacén
        if ($me && method_exists($me, 'hasAnyRole') && $me->hasAnyRole(['operador','key_user'])) {
            $wid = (int) ($me->warehouse_id ?? 0);
            if ($wid > 0) {
                $q->where('t.warehouse_id', $wid);
                $this->warehouse_id = $wid; // reflejar en UI
            } else {
                $q->whereRaw('1=0'); // sin almacén → 0 resultados
            }
        }

        // consultor_externo → limitar a sus almacenes
        if ($me && method_exists($me, 'hasRole') && $me->hasRole('consultor_externo')) {
            if (!empty($this->allowedWarehouseIds)) {
                $q->whereIn('t.warehouse_id', $this->allowedWarehouseIds);

                // sanea selección manual si no es permitida
                if ($this->warehouse_id !== null && !in_array((int)$this->warehouse_id, $this->allowedWarehouseIds, true)) {
                    $this->warehouse_id = null;
                }
            } else {
                $q->whereRaw('1=0');
            }
        }

        // Filtro manual (solo cuando aplica)
        if ($this->warehouse_id) $q->where('t.warehouse_id', $this->warehouse_id);

        if ($this->test_status_id)       $q->where('t.test_status_id', $this->test_status_id);
        if ($this->incident_priority_id) $q->where('t.incident_priority_id', $this->incident_priority_id);
        if ($this->incident_type_id)     $q->where('t.incident_type_id', $this->incident_type_id);
        if ($this->responsible_id)       $q->where('t.responsible_id', $this->responsible_id);
        if ($this->incident_flow_id)     $q->where('t.incident_flow_id', $this->incident_flow_id);
        if ($this->tool_id)              $q->where('t.tool_id', $this->tool_id);

        if ($this->golive !== null && $this->golive !== '') {
            $bool = in_array((string)$this->golive, ['1','true','t','on','yes'], true);
            $q->where('t.golive', $bool);
        }

        return $q;
    }

    protected function loadData(): void
    {
        // OJO: mantengo el nombre de tabla que ya usabas: 'test as t'
        // Si tu tabla real es 'tests', cámbialo a DB::table('tests as t')
        $base = DB::table('test as t');

        // Cerrados vs Abiertos
        $qClosed = (clone $base);
        $this->applyFilters($qClosed);
        $closed = (int) $qClosed->whereNotNull('t.closed_at')->count();

        $qOpen = (clone $base);
        $this->applyFilters($qOpen);
        $open = (int) $qOpen->whereNull('t.closed_at')->count();

        // Por Estado (test_statuses)
        $qStatus = (clone $base)
            ->leftJoin('test_statuses as s', 's.id', '=', 't.test_status_id')
            ->selectRaw("COALESCE(s.name, 'Sin estado') as label, COUNT(*) as c")
            ->groupBy('label')->orderByDesc('c');
        $this->applyFilters($qStatus);
        $statusRows = $qStatus->get();

        // Por Prioridad
        $qPriority = (clone $base)
            ->leftJoin('incident_priorities as p', 'p.id', '=', 't.incident_priority_id')
            ->selectRaw("COALESCE(p.name, 'Sin prioridad') as label, COUNT(*) as c")
            ->groupBy('label')->orderByDesc('c');
        $this->applyFilters($qPriority);
        $priorityRows = $qPriority->get();

        // Por Tipo
        $qType = (clone $base)
            ->leftJoin('incident_types as it', 'it.id', '=', 't.incident_type_id')
            ->selectRaw("COALESCE(it.name, 'Sin tipo') as label, COUNT(*) as c")
            ->groupBy('label')->orderByDesc('c');
        $this->applyFilters($qType);
        $typeRows = $qType->get();

        // Por Almacén
        $qWh = (clone $base)
            ->leftJoin('warehouses as w', 'w.id', '=', 't.warehouse_id')
            ->selectRaw("COALESCE(w.name, 'Sin almacén') as label, COUNT(*) as c")
            ->groupBy('label')->orderByDesc('c');
        $this->applyFilters($qWh);
        $whRows = $qWh->get();

        // Por Responsable
        $qResp = (clone $base)
            ->leftJoin('incident_responsibles as r', 'r.id', '=', 't.responsible_id')
            ->selectRaw("COALESCE(r.name, 'Sin responsable') as label, COUNT(*) as c")
            ->groupBy('label')->orderByDesc('c');
        $this->applyFilters($qResp);
        $respRows = $qResp->get();

        // Por Herramienta
        $qTool = (clone $base)
            ->leftJoin('tools as tt', 'tt.id', '=', 't.tool_id')
            ->selectRaw("COALESCE(tt.name, 'Sin herramienta') as label, COUNT(*) as c")
            ->groupBy('label')->orderByDesc('c');
        $this->applyFilters($qTool);
        $toolRows = $qTool->get();

        // GoLive
        $qGo = (clone $base)
            ->selectRaw("CASE WHEN t.golive THEN 'GoLive' ELSE 'No GoLive' END as label, COUNT(*) as c")
            ->groupBy('label')->orderByDesc('c');
        $this->applyFilters($qGo);
        $goRows = $qGo->get();

        // Motivos de cierre
        $qClosedReason = (clone $base)
            ->selectRaw("COALESCE(NULLIF(TRIM(t.closed_reason), ''), 'Sin motivo') as label, COUNT(*) as c")
            ->groupBy('label')->orderByDesc('c');
        $this->applyFilters($qClosedReason);
        $closedReasonRows = $qClosedReason->get();

        // Top creadores
        $qCreators = (clone $base)
            ->leftJoin('users as uo', 'uo.id', '=', 't.opened_by')
            ->selectRaw("COALESCE(uo.name, 'Sin usuario') as label, COUNT(*) as c")
            ->whereNotNull('t.opened_by')
            ->groupBy('label')->orderByDesc('c')->limit(5);
        $this->applyFilters($qCreators);
        $creatorRows = $qCreators->get();

        // Top cerradores
        $qClosers = (clone $base)
            ->leftJoin('users as uc', 'uc.id', '=', 't.closed_by')
            ->selectRaw("COALESCE(uc.name, 'Sin usuario') as label, COUNT(*) as c")
            ->whereNotNull('t.closed_by')
            ->groupBy('label')->orderByDesc('c')->limit(5);
        $this->applyFilters($qClosers);
        $closerRows = $qClosers->get();

        // Payload
        $this->payload = [
            'openClosed' => [
                'labels' => ['Cerrados', 'Abiertos'],
                'series' => [$closed, $open],
            ],
            'byStatus' => [
                'labels' => $statusRows->pluck('label')->all(),
                'series' => $statusRows->pluck('c')->map(fn($v)=>(int)$v)->all(),
            ],
            'byPriority' => [
                'labels' => $priorityRows->pluck('label')->all(),
                'series' => $priorityRows->pluck('c')->map(fn($v)=>(int)$v)->all(),
            ],
            'byType' => [
                'labels' => $typeRows->pluck('label')->all(),
                'series' => $typeRows->pluck('c')->map(fn($v)=>(int)$v)->all(),
            ],
            'byWarehouse' => [
                'labels' => $whRows->pluck('label')->all(),
                'series' => $whRows->pluck('c')->map(fn($v)=>(int)$v)->all(),
            ],
            'byResponsible' => [
                'labels' => $respRows->pluck('label')->all(),
                'series' => $respRows->pluck('c')->map(fn($v)=>(int)$v)->all(),
            ],
            'byTool' => [
                'labels' => $toolRows->pluck('label')->all(),
                'series' => $toolRows->pluck('c')->map(fn($v)=>(int)$v)->all(),
            ],
            'byGoLive' => [
                'labels' => $goRows->pluck('label')->all(),
                'series' => $goRows->pluck('c')->map(fn($v)=>(int)$v)->all(),
            ],
            'byClosedReason' => [
                'labels' => $closedReasonRows->pluck('label')->all(),
                'series' => $closedReasonRows->pluck('c')->map(fn($v)=>(int)$v)->all(),
            ],
            'topCreators' => [
                'labels' => $creatorRows->pluck('label')->all(),
                'series' => $creatorRows->pluck('c')->map(fn($v)=>(int)$v)->all(),
            ],
            'topClosers' => [
                'labels' => $closerRows->pluck('label')->all(),
                'series' => $closerRows->pluck('c')->map(fn($v)=>(int)$v)->all(),
            ],
        ];

        $this->dispatch('kpi-tests-updated', payload: $this->payload);
    }

    public function render()
    {
        return view('livewire.kpi.tests-kpi', [
            'payload' => $this->payload,
        ]);
    }
}

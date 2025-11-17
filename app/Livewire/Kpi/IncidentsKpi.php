<?php

namespace App\Livewire\Kpi;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

// Modelos para poblar selects
use App\Models\Warehouse;
use App\Models\IncidentStatus;
use App\Models\IncidentPriority;
use App\Models\IncidentType;
use App\Models\IncidentResponsible;
use App\Models\IncidentFlow;
use App\Models\Tool;

class IncidentsKpi extends Component
{
    // Filtros
    public ?int $warehouse_id         = null;
    public ?int $incident_status_id   = null;
    public ?int $incident_priority_id = null;
    public ?int $incident_type_id     = null;
    public ?int $responsible_id       = null;
    public ?int $incident_flow_id     = null;
    public ?int $tool_id              = null;

    /**
     * Tri-estado: null=todos, '1'=GoLive, '0'=No GoLive
     * (lo más seguro en Livewire es usar string desde el <select>)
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

    // Payload para los charts
    public array $payload = [];

    // flag para bloquear select de almacén en UI
    public bool $lockWarehouse = false;

    public function mount(): void
    {
        $this->from = now()->subDays(29)->toDateString();
        $this->to   = now()->toDateString();

        // Catálogos base
        $this->statuses     = IncidentStatus::orderBy('name')->get(['id','name'])->toArray();
        $this->priorities   = IncidentPriority::orderBy('name')->get(['id','name'])->toArray();
        $this->types        = IncidentType::orderBy('name')->get(['id','name'])->toArray();
        $this->responsibles = IncidentResponsible::orderBy('name')->get(['id','name'])->toArray();
        $this->flows        = IncidentFlow::orderBy('name')->get(['id','name'])->toArray();
        $this->tools        = Tool::orderBy('name')->get(['id','name'])->toArray();

        // Catálogo de almacenes según rol
        $this->warehouses = $this->buildWarehousesCatalog();
        $this->allowedWarehouseIds = array_map('intval', array_column($this->warehouses, 'id'));

        // Control por rol: operador / key_user → forzar almacén propio y bloquear selector
        /** @var \App\Models\User|null $me */
        $me = Auth::user();
        if ($me && method_exists($me, 'hasAnyRole') && $me->hasAnyRole(['operador','key_user'])) {
            $this->lockWarehouse = true;
            $wid = (int) ($me->warehouse_id ?? 0);

            if ($wid > 0) {
                $this->warehouse_id = $wid;
                // ya dejamos el catálogo en buildWarehousesCatalog() a 1 almacén
            } else {
                // sin almacén asignado → la consulta devolverá 0 en todo
                $this->warehouse_id = null;
                $this->warehouses   = [];
                $this->allowedWarehouseIds = [];
            }
        }

        // Consultor externo: respetar query param si viene; por defecto "Todos" (null)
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
        // impedir cambiar de almacén si está bloqueado por rol
        if ($prop === 'warehouse_id' && $this->lockWarehouse) {
            $this->warehouse_id = Auth::user()?->warehouse_id ?: null;
            $this->loadData();
            return;
        }

        // Normalización del select de almacén y refuerzo para consultor_externo
        if ($prop === 'warehouse_id') {
            // '' (opción "Todos…") → null; numérico → int
            $this->warehouse_id = ($this->warehouse_id === '' ? null : (int) $this->warehouse_id);

            /** @var \App\Models\User|null $me */
            $me = Auth::user();
            if ($me && method_exists($me, 'hasRole') && $me->hasRole('consultor_externo')) {
                if ($this->warehouse_id !== null && !in_array($this->warehouse_id, $this->allowedWarehouseIds, true)) {
                    $this->warehouse_id = null;
                }
            }
        }

        if (in_array($prop, [
            'warehouse_id','incident_status_id','incident_priority_id',
            'incident_type_id','responsible_id','incident_flow_id','tool_id',
            'golive','from','to'
        ], true)) {
            $this->loadData();
        }
    }

    /** Catálogo de almacenes según rol del usuario */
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

    /** Aplica filtros comunes a un query builder */
    protected function applyFilters($q)
    {
        // Rango fechas
        if ($this->from) $q->where('i.opened_at', '>=', $this->from.' 00:00:00');
        if ($this->to)   $q->where('i.opened_at', '<=', $this->to.' 23:59:59');

        /** @var \App\Models\User|null $me */
        $me = Auth::user();

        // operador / key_user → forzar almacén
        if ($me && method_exists($me, 'hasAnyRole') && $me->hasAnyRole(['operador','key_user'])) {
            $wid = (int) ($me->warehouse_id ?? 0);
            if ($wid > 0) {
                $q->where('i.warehouse_id', $wid);
                $this->warehouse_id = $wid; // reflejar en UI
            } else {
                $q->whereRaw('1=0'); // sin almacén → nada
            }
        }

        // consultor_externo → limitar por almacenes de su empresa
        if ($me && method_exists($me, 'hasRole') && $me->hasRole('consultor_externo')) {
            if (!empty($this->allowedWarehouseIds)) {
                $q->whereIn('i.warehouse_id', $this->allowedWarehouseIds);
                // sanear selección manual si no pertenece a los permitidos
                if ($this->warehouse_id !== null && !in_array((int)$this->warehouse_id, $this->allowedWarehouseIds, true)) {
                    $this->warehouse_id = null;
                }
            } else {
                $q->whereRaw('1=0');
            }
        }

        // Filtro manual por almacén (solo cuando aplica)
        if ($this->warehouse_id) {
            $q->where('i.warehouse_id', $this->warehouse_id);
        }

        if ($this->incident_status_id)   $q->where('i.incident_status_id', $this->incident_status_id);
        if ($this->incident_priority_id) $q->where('i.incident_priority_id', $this->incident_priority_id);
        if ($this->incident_type_id)     $q->where('i.incident_type_id', $this->incident_type_id);
        if ($this->responsible_id)       $q->where('i.responsible_id', $this->responsible_id);
        if ($this->incident_flow_id)     $q->where('i.incident_flow_id', $this->incident_flow_id);
        if ($this->tool_id)              $q->where('i.tool_id', $this->tool_id);

        // golive como booleano real (Postgres/SQL)
        if ($this->golive !== null && $this->golive !== '') {
            $bool = in_array((string)$this->golive, ['1','true','t','on','yes'], true);
            $q->where('i.golive', $bool);
        }

        return $q;
    }

    protected function loadData(): void
    {
        $base = DB::table('incidents as i');

        // Cerrados vs Abiertos
        $qClosed = (clone $base);
        $this->applyFilters($qClosed);
        $closed = (int) $qClosed->whereNotNull('i.closed_at')->count();

        $qOpen = (clone $base);
        $this->applyFilters($qOpen);
        $open = (int) $qOpen->whereNull('i.closed_at')->count();

        // Por Estado
        $qStatus = (clone $base)
            ->leftJoin('incident_statuses as s', 's.id', '=', 'i.incident_status_id')
            ->selectRaw("COALESCE(s.name, 'Sin estado') as label, COUNT(*) as c")
            ->groupBy('label')
            ->orderByDesc('c');
        $this->applyFilters($qStatus);
        $statusRows = $qStatus->get();

        // Por Prioridad
        $qPriority = (clone $base)
            ->leftJoin('incident_priorities as p', 'p.id', '=', 'i.incident_priority_id')
            ->selectRaw("COALESCE(p.name, 'Sin prioridad') as label, COUNT(*) as c")
            ->groupBy('label')
            ->orderByDesc('c');
        $this->applyFilters($qPriority);
        $priorityRows = $qPriority->get();

        // Por Tipo
        $qType = (clone $base)
            ->leftJoin('incident_types as t', 't.id', '=', 'i.incident_type_id')
            ->selectRaw("COALESCE(t.name, 'Sin tipo') as label, COUNT(*) as c")
            ->groupBy('label')
            ->orderByDesc('c');
        $this->applyFilters($qType);
        $typeRows = $qType->get();

        // Por Almacén
        $qWh = (clone $base)
            ->leftJoin('warehouses as w', 'w.id', '=', 'i.warehouse_id')
            ->selectRaw("COALESCE(w.name, 'Sin almacén') as label, COUNT(*) as c")
            ->groupBy('label')
            ->orderByDesc('c');
        $this->applyFilters($qWh);
        $whRows = $qWh->get();

        // Por Responsable
        $qResp = (clone $base)
            ->leftJoin('incident_responsibles as r', 'r.id', '=', 'i.responsible_id')
            ->selectRaw("COALESCE(r.name, 'Sin responsable') as label, COUNT(*) as c")
            ->groupBy('label')
            ->orderByDesc('c');
        $this->applyFilters($qResp);
        $respRows = $qResp->get();

        // Por Herramienta
        $qTool = (clone $base)
            ->leftJoin('tools as tt', 'tt.id', '=', 'i.tool_id')
            ->selectRaw("COALESCE(tt.name, 'Sin herramienta') as label, COUNT(*) as c")
            ->groupBy('label')
            ->orderByDesc('c');
        $this->applyFilters($qTool);
        $toolRows = $qTool->get();

        // GoLive (boolean)
        $qGo = (clone $base)
            ->selectRaw("CASE WHEN i.golive THEN 'GoLive' ELSE 'No GoLive' END as label, COUNT(*) as c")
            ->groupBy('label')
            ->orderByDesc('c');
        $this->applyFilters($qGo);
        $goRows = $qGo->get();

        // Motivos de cierre
        $qClosedReason = (clone $base)
            ->selectRaw("COALESCE(NULLIF(TRIM(i.closed_reason), ''), 'Sin motivo') as label, COUNT(*) as c")
            ->groupBy('label')
            ->orderByDesc('c');
        $this->applyFilters($qClosedReason);
        $closedReasonRows = $qClosedReason->get();

        // Top creadores
        $qCreators = (clone $base)
            ->leftJoin('users as uo', 'uo.id', '=', 'i.opened_by')
            ->selectRaw("COALESCE(uo.name, 'Sin usuario') as label, COUNT(*) as c")
            ->groupBy('label')
            ->orderByDesc('c')
            ->limit(5)->whereNotNull('i.opened_by');
        $this->applyFilters($qCreators);
        $creatorRows = $qCreators->get();

        // Top cerradores
        $qClosers = (clone $base)
            ->leftJoin('users as uc', 'uc.id', '=', 'i.closed_by')
            ->selectRaw("COALESCE(uc.name, 'Sin usuario') as label, COUNT(*) as c")
            ->groupBy('label')
            ->orderByDesc('c')
            ->limit(5)->whereNotNull('i.closed_by');
        $this->applyFilters($qClosers);
        $closerRows = $qClosers->get();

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

        $this->dispatch('kpi-incidents-updated', payload: $this->payload);
    }

    public function render()
    {
        return view('livewire.kpi.incidents-kpi', [
            'payload' => $this->payload,
        ]);
    }
}

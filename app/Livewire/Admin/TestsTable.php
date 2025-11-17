<?php

namespace App\Livewire\Admin;

use App\Models\Test as TestModel;
use App\Models\IncidentFlow;
use App\Models\IncidentPriority;
use App\Models\IncidentResponsible;
use App\Models\TestStatus;
use App\Models\IncidentType;
use App\Models\Tool;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class TestsTable extends Component
{
    use WithPagination, WithFileUploads;

    // ---------- Filtros ----------
    #[Url(history: true)] public string $search = '';
    #[Url(history: true)] public ?int $warehouseId = null;
    #[Url(history: true)] public ?int $typeId = null;
    #[Url(history: true)] public ?int $priorityId = null;
    #[Url(history: true)] public ?int $statusId = null; // test_status_id

    public int $perPage = 15;

    // ---------- Catálogos ----------
    public array $warehouses = [];
    public array $allowedWarehouseIds = [];
    public array $types = [];
    public array $priorities = [];
    public array $statuses = []; // test_statuses
    public array $flows = [];
    public array $responsibles = [];

    // Herramientas (modal)
    public array $toolsForModal = [];

    // ---------- Modal CREAR/EDITAR ----------
    public bool $modalOpen = false;
    public ?int $editingId = null;

    public bool $lockWarehouse = false;

    public ?string $title = null;
    public ?string $description = null;
    public ?int $warehouse_id = null;
    public ?int $tool_id = null;
    public ?int $incident_type_id = null;
    public ?int $incident_priority_id = null;
    public ?int $test_status_id = null;   // ← clave
    public ?int $incident_flow_id = null;
    public ?int $responsible_id = null;
    public ?string $eta = null;
    public bool $golive = false;
    public ?string $closed_reason = null;

    public ?string $newComment = null;
    public array $newFiles = [];

    public ?int $closedStatusId = null;
    public ?int $activeClosedId = null;
    public array $statusesForModal = [];

    // ---------- Modal VER ----------
    public bool $viewOpen = false;
    public array $view = [];

    public string $sortField = 'opened_at';
    public string $sortDir   = 'desc';

    protected function rules(): array
    {
        $closeRule = [];
        if ((int) $this->test_status_id === (int) ($this->closedStatusId ?? 0)) {
            $closeRule = ['closed_reason' => ['required','string','min:3']];
        }

        return array_merge([
            'title'                => ['required','string','min:3'],
            'description'          => ['required','string'],
            'warehouse_id'         => ['required','integer', Rule::exists('warehouses','id')],
            'tool_id'              => ['required','integer', Rule::exists('tools','id')],
            'incident_type_id'     => ['required','integer', Rule::exists('incident_types','id')],
            'incident_priority_id' => ['required','integer', Rule::exists('incident_priorities','id')],
            'test_status_id'       => ['required','integer', Rule::exists('test_statuses','id')], // ←
            'incident_flow_id'     => ['required','integer', Rule::exists('incident_flows','id')],
            'responsible_id'       => ['required','integer', Rule::exists('incident_responsibles','id')],
            'eta'                  => ['nullable','string'],
            'newFiles.*'           => ['file','max:10240'],
        ], $closeRule);
    }

    public function validationAttributes(): array
    {
        return [
            'title'                => 'título',
            'description'          => 'descripción',
            'warehouse_id'         => 'almacén',
            'tool_id'              => 'herramienta',
            'incident_type_id'     => 'tipo',
            'incident_priority_id' => 'prioridad',
            'test_status_id'       => 'estado',
            'incident_flow_id'     => 'flujo',
            'responsible_id'       => 'responsable',
            'eta'                  => 'ETA',
            'closed_reason'        => 'razón de cierre',
            'newFiles'             => 'archivos',
            'newFiles.*'           => 'archivo',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'          => 'El título es obligatorio.',
            'title.min'               => 'El título debe tener al menos :min caracteres.',
            'description.required'    => 'La descripción es obligatoria.',
            'warehouse_id.required'   => 'Selecciona un almacén.',
            'tool_id.required'        => 'Selecciona una herramienta.',
            'tool_id.exists'          => 'La herramienta seleccionada no es válida.',
            'incident_type_id.required' => 'Selecciona un tipo.',
            'incident_priority_id.required' => 'Selecciona una prioridad.',
            'incident_priority_id.exists' => 'La prioridad seleccionada no es válida.',
            'test_status_id.required' => 'Selecciona un estado.',
            'test_status_id.exists'   => 'El estado seleccionado no es válido.',
            'closed_reason.required'  => 'Debes indicar la razón de cierre.',
            'newFiles.*.file'         => 'Cada :attribute debe ser un archivo válido.',
            'newFiles.*.max'          => 'Cada :attribute no debe superar 10 MB.',
        ];
    }

    // ---------- Ciclo de vida ----------
    public function mount(): void
    {
        // Catálogos base (independientes de rol)
        $this->types        = IncidentType::orderBy('name')->get(['id','name'])->toArray();
        $this->priorities   = IncidentPriority::orderBy('id')->get(['id','name'])->toArray();
        $this->statuses     = TestStatus::orderBy('id')->get(['id','name'])->toArray();
        $this->flows        = IncidentFlow::orderBy('name')->get(['id','name'])->toArray();
        $this->responsibles = IncidentResponsible::orderBy('name')->get(['id','name'])->toArray();

        // Estado "Cerrado"
        $this->closedStatusId = TestStatus::whereRaw('LOWER(name) = ?', ['cerrado'])->value('id');
        $this->activeClosedId = $this->closedStatusId;

        // Estado por defecto para el modal
        $defaultStatus          = collect($this->statuses)->firstWhere('id','!=',$this->closedStatusId)
                                  ?? collect($this->statuses)->first();
        $this->test_status_id   = $defaultStatus['id'] ?? null;
        $this->statusesForModal = $this->statuses;

        // --- Catálogo de almacenes según rol + IDs permitidos ---
        $this->warehouses = $this->buildWarehousesCatalog();

        $this->allowedWarehouseIds = array_map(
            'intval',
            array_column($this->warehouses, 'id')
        );

        // Forzar por rol (operador/key_user): fijar filtro y bloquear cambios de select
        $me = Auth::user();
        if ($me && method_exists($me, 'hasAnyRole') && $me->hasAnyRole(['operador','key_user'])) {
            $this->lockWarehouse = true;
            $wid = (int) ($me->warehouse_id ?? 0);
            if ($wid > 0) {
                $this->warehouseId = $wid;
            } else {
                $this->warehouseId = null; // sin almacén → no verá nada
            }
        }

        // Consultor externo: respetar query param si viene y es permitido; por defecto "Todos" (null)
        if ($me && method_exists($me, 'hasRole') && $me->hasRole('consultor_externo')) {
            if (empty($this->allowedWarehouseIds)) {
                $this->warehouseId = null;
            } else {
                $param = request()->query('warehouseId', null);
                if ($param === null || $param === '') {
                    $this->warehouseId = null; // Todos los almacenes de su empresa
                } else {
                    $wid = (int) $param;
                    $this->warehouseId = in_array($wid, $this->allowedWarehouseIds, true) ? $wid : null;
                }
            }
        }
    }

    // Construye catálogo de almacenes según el rol del usuario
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

    public function updatingSearch()     { $this->resetPage(); }
    public function updatingWarehouseId(){ $this->resetPage(); }
    public function updatingTypeId()     { $this->resetPage(); }
    public function updatingPriorityId() { $this->resetPage(); }
    public function updatingStatusId()   { $this->resetPage(); }

    // ---------- Query base ----------
    protected function baseQuery(): Builder
    {
        return TestModel::query()
            ->with([
                'testStatus:id,name',
                'priority:id,name',
                'type:id,name',
                'flow:id,name',
                'responsible:id,name',
                'tool:id,name,version',
                'warehouse:id,name',
                'opener:id,name',
                'closer:id,name',
            ]);
    }

    // ---------- Filtros y seguridad por rol ----------
    protected function applyFilters(Builder $q): Builder
    {
        /** @var \App\Models\User|null $me */
        $me = Auth::user();

        // Operador / Key user: solo su almacén
        if ($me && method_exists($me, 'hasAnyRole') && $me->hasAnyRole(['operador','key_user'])) {
            $wid = (int) ($me->warehouse_id ?? 0);
            if ($wid > 0) {
                $q->where('warehouse_id', $wid);
                $this->warehouseId = $wid; // refleja en el filtro
            } else {
                $q->whereRaw('1 = 0'); // sin almacén asignado → nada
            }
        }

        // Consultor externo: solo almacenes asignados a su empresa
        if ($me && method_exists($me, 'hasRole') && $me->hasRole('consultor_externo')) {
            if (!empty($this->allowedWarehouseIds)) {
                $q->whereIn('warehouse_id', $this->allowedWarehouseIds);

                // Asegurar que el warehouseId del filtro esté permitido
                if ($this->warehouseId !== null && !in_array((int)$this->warehouseId, $this->allowedWarehouseIds, true)) {
                    $this->warehouseId = null;
                }
            } else {
                // Si no tiene almacenes permitidos, no mostrar nada
                $q->whereRaw('1 = 0');
            }
        }

        // --- Búsqueda ---
        if (filled($this->search)) {
            $raw = trim($this->search);
            $idCandidate = preg_replace('/\D+/', '', $raw);
            $idValue = $idCandidate !== '' ? (int) $idCandidate : null;

            $q->where(function (Builder $qq) use ($raw, $idValue) {
                $qq->where('title', 'like', '%' . $raw . '%')
                   ->orWhere('description', 'like', '%' . $raw . '%');

                if ($idValue) {
                    $qq->orWhere('id', $idValue);
                }
            });
        }

        // --- Filtros manuales ---
        if ($this->warehouseId)    $q->where('warehouse_id', $this->warehouseId);
        if ($this->typeId)         $q->where('incident_type_id', $this->typeId);
        if ($this->priorityId)     $q->where('incident_priority_id', $this->priorityId);
        if ($this->statusId)       $q->where('test_status_id', $this->statusId);

        // Orden
        return $q->orderBy($this->sortField, $this->sortDir)
                 ->orderBy('id','desc');
    }

    // ---------- Acciones ----------
    public function openCreate(): void
    {
        $this->resetForm();
        $this->modalOpen = true;
    }

    public function edit(int $id): void
    {
        $t = TestModel::findOrFail($id);

        $this->editingId            = $t->id;
        $this->title                = $t->title;
        $this->description          = $t->description;
        $this->warehouse_id         = $t->warehouse_id;
        $this->tool_id              = $t->tool_id;
        $this->incident_type_id     = $t->incident_type_id;
        $this->incident_priority_id = $t->incident_priority_id;
        $this->test_status_id       = $t->test_status_id; // ←
        $this->incident_flow_id     = $t->incident_flow_id;
        $this->responsible_id       = $t->responsible_id;
        $this->eta                  = $t->eta ? Carbon::parse($t->eta)->format('Y-m-d\TH:i') : null;
        $this->closed_reason        = $t->closed_reason;

        $this->loadToolsForModal();
        $this->modalOpen = true;
    }

    public function save(): void
    {
        $this->validate();

        $isEditing = (bool) $this->editingId;
        $isClosing = ((int) $this->test_status_id === (int) ($this->closedStatusId ?? 0));

        $payload = [
            'title'                => $this->title,
            'description'          => $this->description,
            'warehouse_id'         => $this->warehouse_id,
            'tool_id'              => $this->tool_id,
            'incident_type_id'     => $this->incident_type_id,
            'incident_priority_id' => $this->incident_priority_id,
            'test_status_id'       => $this->test_status_id, // ←
            'incident_flow_id'     => $this->incident_flow_id,
            'responsible_id'       => $this->responsible_id,
            'eta'                  => $this->eta ? Carbon::parse($this->eta) : null,
        ];

        if ($this->editingId) {
            $t = TestModel::findOrFail($this->editingId);

            if ($isClosing && (int)$t->test_status_id !== (int)$this->closedStatusId) {
                $payload['closed_by']     = Auth::id();
                $payload['closed_at']     = now();
                $payload['closed_reason'] = $this->closed_reason;
            } else {
                if ($isClosing) $payload['closed_reason'] = $this->closed_reason;
            }

            $t->update($payload);

        } else {
            $payload['opened_by'] = Auth::id();
            $payload['opened_at'] = now();

            if ($isClosing) {
                $payload['closed_by']     = Auth::id();
                $payload['closed_at']     = now();
                $payload['closed_reason'] = $this->closed_reason;
            }

            $t = TestModel::create($payload);
            $this->editingId = $t->id;
        }

        // Archivos
        if (!empty($this->newFiles)) {
            $existing = $t->files ?? [];
            foreach ($this->newFiles as $file) {
                $stored = $file->store("tests/{$t->id}", ['disk' => 'public']); // ← carpeta
                $existing[] = [
                    'path'          => $stored,
                    'original_name' => $file->getClientOriginalName(),
                    'mime'          => $file->getClientMimeType(),
                    'size'          => $file->getSize(),
                    'uploaded_at'   => now()->toISOString(),
                ];
            }
            $t->update(['files' => $existing]);
            $this->newFiles = [];
        }

        // Comentario
        if (filled($this->newComment)) {
            $comments   = $t->comments ?? [];
            $comments[] = [
                'user_id'    => Auth::id(),
                'created_at' => now()->toISOString(),
                'body'       => trim((string)$this->newComment),
            ];
            $t->update(['comments' => $comments]);
            $this->newComment = null;
        }

        $this->resetPage();
        $this->dispatch('$refresh');

        // Al crear/editar cerramos y limpiamos
        $this->resetForm();
        $this->modalOpen = false;
    }

    public function removeNewFile(int $index): void
    {
        if (array_key_exists($index, $this->newFiles)) {
            unset($this->newFiles[$index]);
            $this->newFiles = array_values($this->newFiles);
        }
    }

    public function updated($name, $value): void
    {
        // Si es operador/key_user, el filtro superior queda fijo a su almacén
        if ($name === 'warehouseId' && $this->lockWarehouse) {
            $this->warehouseId = Auth::user()?->warehouse_id ?: null;
            $this->resetPage();
            return;
        }

        // Normalización del select superior de almacenes
        if ($name === 'warehouseId') {
            // '' (opción "Todos…") → null; numérico → int
            $this->warehouseId = ($value === '' ? null : (int) $value);

            // Refuerzo para consultor_externo: sólo IDs permitidos
            $me = Auth::user();
            if ($me && method_exists($me, 'hasRole') && $me->hasRole('consultor_externo')) {
                if ($this->warehouseId !== null && !in_array($this->warehouseId, $this->allowedWarehouseIds, true)) {
                    $this->warehouseId = null;
                }
            }

            $this->resetPage();
            return;
        }

        if (in_array($name, ['search','typeId','priorityId','statusId'], true)) {
            $this->resetPage();
        }

        // Cambio de almacén en el modal → refrescar herramientas
        if ($name === 'warehouse_id') {
            $this->tool_id = null;
            $this->loadToolsForModal();
        }
    }

    protected function loadToolsForModal(): void
    {
        $this->toolsForModal = [];
        if (!$this->warehouse_id) return;

        $warehouse = Warehouse::with([
            'tools' => fn ($q) => $q->orderBy('name')->select('tools.id','tools.name','tools.version')
        ])->find($this->warehouse_id);

        $tools = $warehouse?->tools ?? collect();

        $this->toolsForModal = $tools
            ->map(fn($t) => ['id'=>$t->id,'name'=>$t->name,'version'=>$t->version])
            ->toArray();

        if ($this->tool_id && !$tools->contains('id', $this->tool_id)) {
            $this->tool_id = null;
        }
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingId','title','description','warehouse_id','tool_id',
            'incident_type_id','incident_priority_id','test_status_id',
            'incident_flow_id','responsible_id','eta','golive','closed_reason',
            'newComment','newFiles',
        ]);

        $defaultStatus        = collect($this->statuses)->firstWhere('id','!=',$this->closedStatusId)
                                 ?? collect($this->statuses)->first();
        $this->test_status_id = $defaultStatus['id'] ?? null;

        $this->toolsForModal = [];
    }

    // ---------- VER ----------
    public function openView(int $id): void
    {
        $t = $this->baseQuery()->findOrFail($id);

        $this->view = [
            'id'            => $t->id,
            'code'          => 'TST' . str_pad((string)$t->id, 6, '0', STR_PAD_LEFT),
            'title'         => $t->title,
            'description'   => $t->description,
            'warehouse'     => optional($t->warehouse)->name,
            'type'          => optional($t->type)->name,
            'priority'      => optional($t->priority)->name,
            'status'        => optional($t->testStatus)->name,
            'flow'          => optional($t->flow)->name,
            'responsible'   => optional($t->responsible)->name,
            'golive'        => (string) (int) $t->golive,
            'eta_date'      => $t->eta ? Carbon::parse($t->eta)->toDateString() : null,
            'eta_ago'       => $t->eta ? Carbon::parse($t->eta)->diffForHumans() : null,
            'opened_date'   => $t->opened_at?->format('Y-m-d H:i'),
            'closed_date'   => $t->closed_at?->format('Y-m-d H:i'),
            'opened_by'     => optional($t->opener)->name,
            'closed_by'     => optional($t->closer)->name,
            'closed_reason' => $t->closed_reason,
            'files'         => $t->files ?? [],
            'comments'      => $t->comments ?? [],
        ];

        $this->viewOpen = true;
    }

    public function closeView(): void
    {
        $this->viewOpen = false;
        $this->view = [];
    }

    public function delete(int $id): void
    {
        $user = Auth::user();
        if (!$user || !method_exists($user,'hasRole') || !$user->hasRole('root')) abort(403);

        $t = TestModel::findOrFail($id);

        foreach (($t->files ?? []) as $f) {
            if (!empty($f['path']) && Storage::disk('public')->exists($f['path'])) {
                Storage::disk('public')->delete($f['path']);
            }
        }

        $t->delete();
        $this->dispatch('$refresh');
    }

    public function render()
    {
        $query = $this->applyFilters($this->baseQuery());
        $tests = $query->paginate($this->perPage);

        $this->statusesForModal = $this->statuses;

        return view('livewire.admin.tests-table', [
            'tests'            => $tests,
            'closedStatusId'   => $this->closedStatusId,
            'activeClosedId'   => $this->activeClosedId,
            'closedStatusName' => collect($this->statuses)->firstWhere('id',$this->closedStatusId)['name'] ?? 'Cerrado',
        ]);
    }
}

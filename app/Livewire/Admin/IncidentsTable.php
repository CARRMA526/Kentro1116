<?php

namespace App\Livewire\Admin;

use App\Events\DomainEventFired;
use App\Models\Incident;
use App\Models\IncidentFlow;
use App\Models\IncidentPriority;
use App\Models\IncidentResponsible;
use App\Models\IncidentStatus;
use App\Models\IncidentType;
use App\Models\Tool;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class IncidentsTable extends Component
{
    use WithPagination, WithFileUploads;

    // ---------- Filtros ---------- 
    #[Url(history: true)] public string $search = '';
    #[Url(history: true)] public ?int $warehouseId = null;
    #[Url(history: true)] public ?int $typeId = null;
    #[Url(history: true)] public ?int $priorityId = null;
    #[Url(history: true)] public ?int $statusId = null;
    public int $perPage = 15;

    // --- NUEVO: combobox buscable (filtro) ---
    public string $warehouseSearch = '';
    public array  $warehouseOptions = [];

    // ---------- Catálogos ----------
    public array $warehouses = [];
    public array $allowedWarehouseIds = [];
    public array $types = [];
    public array $priorities = [];
    public array $statuses = [];
    public array $flows = [];
    public array $responsibles = [];

    public array $toolsForModal = [];

    // ---------- Modal C/E ----------
    public bool $modalOpen = false;
    public ?int $editingId = null;

    public ?string $title = null;
    public ?string $description = null;
    public ?int $warehouse_id = null;
    public ?int $tool_id = null;
    public ?int $incident_type_id = null;
    public ?int $incident_priority_id = null;
    public ?int $incident_status_id = null;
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

    // --- NUEVO: combobox buscable (modal) ---
    public string $warehouseSearchModal = '';
    public array  $warehouseOptionsModal = [];

    // ---------- Modal VER ----------
    public bool $viewOpen = false;
    public array $view = [];

    // ---------- Orden ----------
    public string $sortField = 'opened_at';
    public string $sortDir   = 'desc';

    // ---------- Reglas ----------
    protected function rules(): array
    {
        $closeRule = [];
        if ((int) $this->incident_status_id === (int) ($this->closedStatusId ?? 0)) {
            $closeRule = ['closed_reason' => ['required','string','min:3']];
        }

        return array_merge([
            'title'                 => ['required','string','min:3'],
            'description'           => ['required','string'],
            'warehouse_id'          => ['required','integer', Rule::exists('warehouses','id')],
            'tool_id'               => ['required','integer', Rule::exists('tools','id')],
            'incident_type_id'      => ['required','integer', Rule::exists('incident_types','id')],
            'incident_priority_id'  => ['required','integer', Rule::exists('incident_priorities','id')],
            'incident_status_id'    => ['required','integer', Rule::exists('incident_statuses','id')],
            'incident_flow_id'      => ['required','integer', Rule::exists('incident_flows','id')],
            'responsible_id'        => ['required','integer', Rule::exists('incident_responsibles','id')],
            'eta'                   => ['nullable','string'],
            'newFiles.*'            => ['file','max:10240'],
        ], $closeRule);
    }

    public function validationAttributes(): array
    {
        return [
            'title'                 => 'título',
            'description'           => 'descripción',
            'warehouse_id'          => 'almacén',
            'tool_id'               => 'herramienta',
            'incident_type_id'      => 'tipo',
            'incident_priority_id'  => 'prioridad',
            'incident_status_id'    => 'estado',
            'incident_flow_id'      => 'flujo',
            'responsible_id'        => 'responsable',
            'eta'                   => 'ETA',
            'closed_reason'         => 'razón de cierre',
            'newFiles'              => 'archivos',
            'newFiles.*'            => 'archivo',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'                => 'El título es obligatorio.',
            'title.min'                     => 'El título debe tener al menos :min caracteres.',
            'description.required'          => 'La descripción es obligatoria.',
            'tool_id.required'              => 'Selecciona una herramienta.',
            'incident_priority_id.required' => 'Selecciona una prioridad.',
            'incident_priority_id.exists'   => 'La prioridad seleccionada no es válida.',
            'incident_status_id.required'   => 'Selecciona un estado.',
            'incident_status_id.exists'     => 'El estado seleccionado no es válido.',
            'warehouse_id.exists'           => 'El almacén seleccionado no es válido.',
            'tool_id.exists'                => 'La herramienta seleccionada no es válida.',
            'incident_type_id.exists'       => 'El tipo seleccionado no es válido.',
            'incident_flow_id.exists'       => 'El flujo seleccionado no es válido.',
            'responsible_id.exists'         => 'El responsable seleccionado no es válido.',
            'closed_reason.required'        => 'Debes indicar la razón de cierre.',
            'newFiles.*.file'               => 'Cada :attribute debe ser un archivo válido.',
            'newFiles.*.max'                => 'Cada :attribute no debe superar 10 MB.',
        ];
    }

    // ---------- Ciclo de vida ----------
    public function mount(): void
    {
        // Catálogos base (independientes de rol)
        $this->types        = IncidentType::orderBy('name')->get(['id','name'])->toArray();
        $this->priorities   = IncidentPriority::orderBy('id')->get(['id','name'])->toArray();
        $this->statuses     = IncidentStatus::orderBy('id')->get(['id','name'])->toArray();
        $this->flows        = IncidentFlow::orderBy('name')->get(['id','name'])->toArray();
        $this->responsibles = IncidentResponsible::orderBy('name')->get(['id','name'])->toArray();

        // Estado "Cerrado"
        $this->closedStatusId = IncidentStatus::whereRaw('LOWER(name) = ?', ['cerrado'])->value('id');
        $this->activeClosedId = $this->closedStatusId;
        $defaultStatus = collect($this->statuses)->firstWhere('id', '!=', $this->closedStatusId)
                        ?? collect($this->statuses)->first();
        $this->incident_status_id = $defaultStatus['id'] ?? null;
        $this->statusesForModal = $this->statuses;

        // --- Catálogo de almacenes filtrado por rol (para dejar la vista limpia) ---
        $this->warehouses = $this->buildWarehousesCatalog();

        $this->allowedWarehouseIds = array_map(
            'intval',
            array_column($this->warehouses, 'id')
        );

        // Si es operador/key_user y tiene almacén, fijamos el filtro por defecto
        /** @var \App\Models\User|null $me */
        $me = Auth::user();
        if ($me && method_exists($me, 'hasAnyRole') && $me->hasAnyRole(['operador','key_user'])) {
            $wid = (int) ($me->warehouse_id ?? 0);
            if ($wid > 0) {
                $this->warehouseId = $wid;
            }
        }

        if ($me && method_exists($me, 'hasRole') && $me->hasRole('consultor_externo')) {
            // Si no tiene almacenes permitidos → nada
            if (empty($this->allowedWarehouseIds)) {
                $this->warehouseId = null;
            } else {
                // Respetar query param si viene; si no viene, dejar "Todos" (null)
                $param = request()->query('warehouseId', null);
                if ($param === null || $param === '') {
                    $this->warehouseId = null;
                } else {
                    $wid = (int)$param;
                    $this->warehouseId = in_array($wid, $this->allowedWarehouseIds, true) ? $wid : null;
                }
            }
        }

        // --- NUEVO: precargar etiqueta visible si hay selección previa ---
        if ($this->warehouseId && $this->warehouseSearch === '') {
            $this->warehouseSearch = Warehouse::find($this->warehouseId)?->name ?? '';
        }
        if ($this->warehouse_id && $this->warehouseSearchModal === '') {
            $this->warehouseSearchModal = Warehouse::find($this->warehouse_id)?->name ?? '';
        }
    }

    // Construye catálogo de almacenes según el rol del usuario
    protected function buildWarehousesCatalog(): array
    {
        $u = Auth::user();
        if (! $u) return [];

        // Operador / Key user: solo su almacén
        if ($u->hasAnyRole(['operador','key_user'])) {
            return $u->warehouse
                ? [['id' => $u->warehouse->id, 'name' => $u->warehouse->name]]
                : [];
        }

        // Consultor externo: almacenes de su empresa
        if ($u->hasRole('consultor_externo')) {
            // Verificación más robusta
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
        return Warehouse::whereRaw('LOWER(name) <> ?', ['proyectos'])
            ->orderBy('name')
            ->get(['id','name'])
            ->map(fn($w) => ['id' => $w->id, 'name' => $w->name])
            ->all();
    }

    public function updatingSearch()     { $this->resetPage(); }
    public function updatingWarehouseId(){ $this->resetPage(); }
    public function updatingTypeId()     { $this->resetPage(); }
    public function updatingPriorityId() { $this->resetPage(); }
    public function updatingStatusId()   { $this->resetPage(); }

    // ---------- Consulta base ----------
    protected function baseQuery(): Builder
    {
        return Incident::query()
            ->with([
                'status:id,name',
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
                $this->warehouseId = $wid; // refleja en UI
            } else {
                $q->whereRaw('1 = 0'); // sin almacén asignado → nada
            }
        }

        // Consultor externo: solo almacenes asignados a su empresa
        if ($me && method_exists($me, 'hasRole') && $me->hasRole('consultor_externo')) {
            if (!empty($this->allowedWarehouseIds)) {
                $q->whereIn('warehouse_id', $this->allowedWarehouseIds);

                // Asegurar que el warehouseId del filtro esté permitido
                if ($this->warehouseId && !in_array((int)$this->warehouseId, $this->allowedWarehouseIds, true)) {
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
        if ($this->statusId)       $q->where('incident_status_id', $this->statusId);

        // Orden
        $q->orderBy($this->sortField, $this->sortDir)
          ->orderBy('id', 'desc');

        return $q;
    }

    // ---------- Acciones ----------
    public function refreshList(): void
    {
        $this->dispatch('$refresh');
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->modalOpen = true;
    }

    public function edit(int $id): void
    {
        $inc = Incident::findOrFail($id);

        $this->editingId            = $inc->id;
        $this->title                = $inc->title;
        $this->description          = $inc->description;
        $this->warehouse_id         = $inc->warehouse_id;
        $this->tool_id              = $inc->tool_id;
        $this->incident_type_id     = $inc->incident_type_id;
        $this->incident_priority_id = $inc->incident_priority_id;
        $this->incident_status_id   = $inc->incident_status_id;
        $this->incident_flow_id     = $inc->incident_flow_id;
        $this->responsible_id       = $inc->responsible_id;
        $this->eta                  = $inc->eta ? Carbon::parse($inc->eta)->format('Y-m-d\TH:i') : null;
        $this->closed_reason        = $inc->closed_reason;

        // NUEVO: precargar etiqueta visible del combobox del modal
        $this->warehouseSearchModal = Warehouse::find($this->warehouse_id)?->name ?? '';

        $this->loadToolsForModal();
        $this->modalOpen = true;
    }

    public function save(): void
    {
        $this->validate();

        $isEditing = (bool) $this->editingId;
        $isClosing = ((int) $this->incident_status_id === (int) ($this->closedStatusId ?? 0));

        $payload = [
            'title'                 => $this->title,
            'description'           => $this->description,
            'warehouse_id'          => $this->warehouse_id,
            'tool_id'               => $this->tool_id,
            'incident_type_id'      => $this->incident_type_id,
            'incident_priority_id'  => $this->incident_priority_id,
            'incident_status_id'    => $this->incident_status_id,
            'incident_flow_id'      => $this->incident_flow_id,
            'responsible_id'        => $this->responsible_id,
            'eta'                   => $this->eta ? Carbon::parse($this->eta) : null,
        ];

        if ($this->editingId) {
            $inc = Incident::findOrFail($this->editingId);
            $original = $inc->getOriginal();

            if ($isClosing && (int)$inc->incident_status_id !== (int)$this->closedStatusId) {
                $payload['closed_by']     = Auth::id();
                $payload['closed_at']     = now();
                $payload['closed_reason'] = $this->closed_reason;
            } elseif ($isClosing) {
                $payload['closed_reason'] = $this->closed_reason;
            }

            $inc->update($payload);

            try {
                $after = $inc->getAttributes();
                $changed = [];
                foreach ($after as $k => $newVal) {
                    if (!array_key_exists($k, $original)) continue;
                    $oldVal = $original[$k];
                    if ($oldVal instanceof \DateTimeInterface) $oldVal = $oldVal->format('c');
                    if ($newVal instanceof \DateTimeInterface) $newVal = $newVal->format('c');
                    if ($oldVal != $newVal) $changed[$k] = ['old' => $oldVal, 'new' => $newVal];
                }

                event(new DomainEventFired(
                    eventKey:   'modificacion.incidente',
                    entityType: 'Incident',
                    entityId:   $inc->id,
                    payload: [
                        'ticket'      => $inc->code ?? ('INC-'.$inc->id),
                        'title'       => $inc->title,
                        'description' => $inc->description,
                        'url'         => Route::has('incidents.show') ? route('incidents.show',$inc) : url('/incidents'),
                        'author'      => Auth::user()->name ?? 'Sistema',
                        'changes'     => $changed,
                    ],
                    severity: 'Info',
                    triggeredBy: Auth::id()
                ));
            } catch (\Throwable $e) {
                Log::warning('No se pudo disparar evento modificación', ['e'=>$e->getMessage()]);
            }
        } else {
            $payload['opened_by'] = Auth::id();
            $payload['opened_at'] = now();
            if ($isClosing) {
                $payload['closed_by']     = Auth::id();
                $payload['closed_at']     = now();
                $payload['closed_reason'] = $this->closed_reason;
            }

            $inc = Incident::create($payload);
            $this->editingId = $inc->id;

            try {
                event(new DomainEventFired(
                    eventKey:   'creacion.incidente',
                    entityType: 'Incident',
                    entityId:   $inc->id,
                    payload: [
                        'ticket'      => $inc->code ?? ('INC-'.$inc->id),
                        'title'       => $inc->title,
                        'description' => $inc->description,
                        'url'         => Route::has('incidents.show') ? route('incidents.show',$inc) : url('/incidents'),
                        'author'      => Auth::user()->name ?? 'Sistema',
                    ],
                    severity: 'Info',
                    triggeredBy: Auth::id()
                ));
            } catch (\Throwable $e) {
                Log::warning('No se pudo disparar evento creación', ['e'=>$e->getMessage()]);
            }
        }

        // Archivos nuevos
        if (!empty($this->newFiles)) {
            $existing = $inc->files ?? [];
            foreach ($this->newFiles as $file) {
                /** @var \Illuminate\Http\UploadedFile $file */
                $stored = $file->store("incidents/{$inc->id}", ['disk' => 'public']);
                $existing[] = [
                    'path'          => $stored,
                    'original_name' => $file->getClientOriginalName(),
                    'mime'          => $file->getClientMimeType(),
                    'size'          => $file->getSize(),
                    'uploaded_at'   => now()->toISOString(),
                ];
            }
            $inc->update(['files' => $existing]);
            $this->newFiles = [];
        }

        // Comentario nuevo
        if (filled($this->newComment)) {
            $comments = $inc->comments ?? [];
            $comments[] = [
                'user_id'    => Auth::id(),
                'created_at' => now()->toISOString(),
                'body'       => trim((string)$this->newComment),
            ];
            $inc->update(['comments' => $comments]);
            $this->newComment = null;
        }

        $this->resetPage();
        $this->dispatch('$refresh');
        $this->modalOpen = false;

        if (!$isEditing) $this->resetForm();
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
        if ($name === 'warehouseId') {
            // '' (opción "Todos…") → null; numérico → int
            $this->warehouseId = ($value === '' ? null : (int)$value);
            // Si es consultor, además reforzamos que sea permitido
            $me = Auth::user();
            if ($me && method_exists($me,'hasRole') && $me->hasRole('consultor_externo')) {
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

        if ($name === 'warehouse_id') {
            $this->tool_id = null;
            $this->loadToolsForModal();
        }
    }

    protected function loadToolsForModal(): void
    {
        $this->toolsForModal = [];
        if (! $this->warehouse_id) return;

        $warehouse = Warehouse::with([
            'tools' => fn ($q) => $q->orderBy('name')->select('tools.id','tools.name','tools.version')
        ])->find($this->warehouse_id);

        $tools = $warehouse?->tools ?? collect();

        $this->toolsForModal = $tools
            ->map(fn($t) => ['id'=>$t->id,'name'=>$t->name,'version'=>$t->version])
            ->toArray();

        if ($this->tool_id && ! $tools->contains('id', $this->tool_id)) {
            $this->tool_id = null;
        }
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingId','title','description','warehouse_id','tool_id',
            'incident_type_id','incident_priority_id','incident_status_id',
            'incident_flow_id','responsible_id','eta','golive','closed_reason',
            'newComment','newFiles',
        ]);

        $defaultStatus = collect($this->statuses)->firstWhere('id', '!=', $this->closedStatusId)
                        ?? collect($this->statuses)->first();
        $this->incident_status_id = $defaultStatus['id'] ?? null;

        $this->toolsForModal = [];

        // NUEVO: limpiar etiquetas visibles de los combobox del modal
        $this->warehouseSearchModal = '';
        $this->warehouseOptionsModal = [];
    }

    public function openView(int $id): void
    {
        $inc = $this->baseQuery()->findOrFail($id);

        $this->view = [
            'id'            => $inc->id,
            'code'          => 'INC' . str_pad((string)$inc->id, 6, '0', STR_PAD_LEFT),
            'title'         => $inc->title,
            'description'   => $inc->description,
            'warehouse'     => optional($inc->warehouse)->name,
            'type'          => optional($inc->type)->name,
            'priority'      => optional($inc->priority)->name,
            'status'        => optional($inc->status)->name,
            'flow'          => optional($inc->flow)->name,
            'responsible'   => optional($inc->responsible)->name,
            'golive'        => (string) (int) $inc->golive,
            'eta_date'      => $inc->eta ? Carbon::parse($inc->eta)->toDateString() : null,
            'eta_ago'       => $inc->eta ? Carbon::parse($inc->eta)->diffForHumans() : null,
            'opened_date'   => $inc->opened_at?->format('Y-m-d H:i'),
            'closed_date'   => $inc->closed_at?->format('Y-m-d H:i'),
            'opened_by'     => optional($inc->opener)->name,
            'closed_by'     => optional($inc->closer)->name,
            'closed_reason' => $inc->closed_reason,
            'files'         => $inc->files ?? [],
            'comments'      => $inc->comments ?? [],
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
        if (! $user || ! method_exists($user, 'hasRole') || ! $user->hasRole('root')) {
            abort(403);
        }

        $inc = Incident::findOrFail($id);
        foreach (($inc->files ?? []) as $f) {
            if (!empty($f['path']) && Storage::disk('public')->exists($f['path'])) {
                Storage::disk('public')->delete($f['path']);
            }
        }

        $inc->delete();
        $this->dispatch('$refresh');
    }

    // =========================
    // NUEVO: Lógica combobox
    // =========================

    // Buscar almacenes (filtro superior)
    public function updatedWarehouseSearch(): void
    {
        $this->warehouseOptions = $this->searchWarehouses($this->warehouseSearch);
    }

    public function selectWarehouse(int $id): void
    {
        // Restringir a los permitidos
        if (!empty($this->allowedWarehouseIds) && !in_array($id, $this->allowedWarehouseIds, true)) {
            return;
        }

        $this->warehouseId = $id;
        $this->warehouseSearch = Warehouse::find($id)?->name ?? '';
        $this->warehouseOptions = [];
        $this->resetPage();
    }

    public function clearWarehouse(): void
    {
        $this->warehouseId = null;
        $this->warehouseSearch = '';
        $this->warehouseOptions = [];
        $this->resetPage();
    }

    // Buscar almacenes (modal)
    public function updatedWarehouseSearchModal(): void
    {
        $this->warehouseOptionsModal = $this->searchWarehouses($this->warehouseSearchModal);
    }

    public function selectWarehouseModal(int $id): void
    {
        if (!empty($this->allowedWarehouseIds) && !in_array($id, $this->allowedWarehouseIds, true)) {
            return;
        }

        $this->warehouse_id = $id;
        $this->warehouseSearchModal = Warehouse::find($id)?->name ?? '';
        $this->warehouseOptionsModal = [];

        // Reset dependientes
        $this->tool_id = null;
        $this->loadToolsForModal();
    }

    public function clearWarehouseModal(): void
    {
        $this->warehouse_id = null;
        $this->warehouseSearchModal = '';
        $this->warehouseOptionsModal = [];
        $this->tool_id = null;
        $this->toolsForModal = [];
    }

    // Utilidad de búsqueda (común a filtro y modal)
    protected function searchWarehouses(string $term): array
    {
        $term = trim($term);
        $op = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $like = '%'.$term.'%';

        $q = Warehouse::query()
            ->when(!empty($this->allowedWarehouseIds), function ($qq) {
                $qq->whereIn('id', $this->allowedWarehouseIds);
            });

        if ($term !== '') {
            $q->where('name', $op, $like);
        }

        return $q->orderBy('name')
            ->limit(8)
            ->get(['id','name'])
            ->map(fn ($w) => ['id' => (int)$w->id, 'name' => $w->name])
            ->all();
    }

    public function render()
    {
        $incidents = $this->applyFilters($this->baseQuery())->paginate($this->perPage);

        // Los estados del modal pueden filtrarse dinámicamente si quieres; por ahora, todos. 
        $this->statusesForModal = $this->statuses;

        return view('livewire.admin.incidents-table', [
            'incidents'       => $incidents,
            'closedStatusId'  => $this->closedStatusId,
            'activeClosedId'  => $this->activeClosedId,
            'closedStatusName'=> collect($this->statuses)->firstWhere('id', $this->closedStatusId)['name'] ?? 'Cerrado',
        ]);
    }
}

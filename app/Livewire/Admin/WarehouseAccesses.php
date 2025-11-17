<?php

namespace App\Livewire\Admin;

use App\Models\Warehouse;
use App\Models\WarehouseAccess;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class WarehouseAccesses extends Component
{
    use WithPagination;

    // Filtros
    #[Url(history:true)]
    public string $search = '';

    #[Url(history:true)]
    public string $environment = 'all'; // all | Produccion | TEST | Desarrollo

    #[Url(history:true)]
    public ?int $warehouseId = null;

    public int $perPage = 12;

    // Catálogos
    public array $warehouses = [];

    // Conjunto de almacenes permitidos por rol
    public array $allowedWarehouseIds = [];

    // Bloqueo de filtro de almacén (operador/key_user)
    public bool $lockWarehouse = false;

    // Modal
    public bool $modalOpen = false;
    public ?int $editingId = null;

    // Form
    public ?string $name = null;
    public ?int $warehouse_id = null;
    public ?string $environment_form = 'Produccion';
    public ?string $url = null;
    public ?string $description = null;

    // ---- Panel de salud
    /** @var array<int,array{ok:bool, ts:string}> */
    public array $upStatus = []; // [access_id => ['ok'=>bool,'ts'=>'2025-10-19 12:00']]

    protected function rules(): array
    {
        return [
            'name'             => ['required','string','max:120'],
            'warehouse_id'     => [
                'nullable',
                'integer',
                Rule::exists('warehouses','id'),
                Rule::in($this->allowedWarehouseIds),
            ],
            'environment_form' => ['required','string', Rule::in(WarehouseAccess::ENVIRONMENTS)],
            'url'              => ['required','url','max:500'],
            'description'      => ['nullable','string','max:2000'],
        ];
    }

    public function mount(): void
    {
        $u = Auth::user();

        // ----- Catálogo & allowed ids según rol -----
        if ($u && method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['operador','key_user'])) {
            $this->lockWarehouse = true;
            $wid = (int) ($u->warehouse_id ?? 0);

            if ($wid > 0) {
                $this->warehouses = Warehouse::whereKey($wid)->orderBy('name')->get(['id','name'])->toArray();
                $this->allowedWarehouseIds = [$wid];
                $this->warehouseId = $wid;
            } else {
                $this->warehouses = [];
                $this->allowedWarehouseIds = [];
                $this->warehouseId = null;
            }

        } elseif ($u && method_exists($u, 'hasRole') && $u->hasRole('consultor_externo')) {
            if ($u->company) {
                $rows = $u->company->warehouses()->orderBy('warehouses.name')->get(['warehouses.id','warehouses.name']);
                $this->warehouses = $rows->map(fn($w)=>['id'=>(int)$w->id,'name'=>$w->name])->all();
                $this->allowedWarehouseIds = array_map('intval', array_column($this->warehouses, 'id'));
            } else {
                $this->warehouses = [];
                $this->allowedWarehouseIds = [];
            }
        } else {
            $rows = Warehouse::orderBy('name')->get(['id','name']);
            $this->warehouses = $rows->map(fn($w)=>['id'=>(int)$w->id,'name'=>$w->name])->all();
            $this->allowedWarehouseIds = array_map('intval', array_column($this->warehouses, 'id'));
        }

        if (!is_null($this->warehouseId) && $this->warehouseId !== 0) {
            if (!in_array((int)$this->warehouseId, $this->allowedWarehouseIds, true)) {
                $this->warehouseId = null;
            }
        }
    }

    public function updatingSearch()     { $this->resetPage(); }
    public function updatingEnvironment(){ $this->resetPage(); }
    public function updatingWarehouseId()
    {
        if ($this->lockWarehouse) {
            $this->warehouseId = Auth::user()?->warehouse_id ?: null;
        } else {
            if (!is_null($this->warehouseId) && !in_array((int)$this->warehouseId, $this->allowedWarehouseIds, true)) {
                $this->warehouseId = null;
            }
        }
        $this->resetPage();
    }

    protected function baseQuery(): Builder
    {
        return WarehouseAccess::query()->with(['warehouse:id,name']);
    }

    protected function applyFilters(Builder $q): Builder
    {
        $u = Auth::user();
        $isOpKey   = $u && method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['operador','key_user']);
        $isConsult = $u && method_exists($u, 'hasRole') && $u->hasRole('consultor_externo');

        if ($isOpKey) {
            $wid = (int) ($u->warehouse_id ?? 0);
            if ($wid > 0) {
                $q->where('warehouse_id', $wid);
                $this->warehouseId = $wid;
            } else {
                $q->whereRaw('1=0');
            }
        } elseif ($isConsult) {
            if (!empty($this->allowedWarehouseIds)) {
                $q->whereIn('warehouse_id', $this->allowedWarehouseIds);
            } else {
                $q->whereRaw('1=0');
            }
        }

        if (filled($this->search)) {
            $raw = trim($this->search);
            $q->where(function(Builder $qq) use ($raw) {
                $qq->where('name','like',"%{$raw}%")
                   ->orWhere('description','like',"%{$raw}%")
                   ->orWhereHas('warehouse', fn($w)=>$w->where('name','like',"%{$raw}%"));
            });
        }

        if ($this->environment !== 'all') {
            $q->where('environment', $this->environment);
        }

        if (!is_null($this->warehouseId) && in_array((int)$this->warehouseId, $this->allowedWarehouseIds, true)) {
            $q->where('warehouse_id', (int)$this->warehouseId);
        }

        return $q->orderBy('name');
    }

    // ---- Panel de salud: obtiene los targets actuales (según filtros), limitado para no castigar
    protected function panelTargets(int $limit = 12)
    {
        $q = $this->applyFilters($this->baseQuery());

        return (clone $q)
            ->select('id','name','url','environment','warehouse_id')
            ->with('warehouse:id,name')
            ->take($limit)
            ->get();
    }

    // ---- Ping (se invoca al cargar y cada 5 min con wire:poll)
    public function checkStatuses(): void
    {
        $targets = $this->panelTargets(18); // un poquito más que la grilla visible
        foreach ($targets as $acc) {
            $ok = $this->pingUrl($acc->url);
            $this->upStatus[$acc->id] = [
                'ok' => $ok,
                'ts' => Carbon::now()->format('Y-m-d H:i'),
            ];
        }
    }

    protected function pingUrl(string $url): bool
    {
        try {
            // Algunos servers niegan HEAD, probamos ambos
            $resp = Http::timeout(6)->withHeaders(['User-Agent' => 'kentro-monitor'])->head($url);
            if ($resp->successful() || ($resp->status() >= 200 && $resp->status() < 400)) {
                return true;
            }
        } catch (\Throwable $e) {
            // continúa al GET
        }

        try {
            $resp = Http::timeout(8)->withHeaders(['User-Agent' => 'kentro-monitor'])->get($url);
            return $resp->successful() || ($resp->status() >= 200 && $resp->status() < 400);
        } catch (\Throwable $e) {
            return false;
        }
    }

    // --- permisos mínimos para botones (si los quieres usar)
    protected function isAdmin(): bool
    {
        $u = Auth::user();
        return $u && method_exists($u, 'hasRole') && ($u->hasRole('proyectos') || $u->hasRole('root'));
    }

    // --- Modal CRUD (igual a lo que tenías, con validaciones arriba)
    public function openCreate(): void
    {
        $this->resetForm();
        $this->environment_form = 'Produccion';
        $this->modalOpen = true;
    }

    public function edit(int $id): void
    {
        $a = WarehouseAccess::findOrFail($id);

        if (!is_null($a->warehouse_id) && !in_array((int)$a->warehouse_id, $this->allowedWarehouseIds, true)) {
            abort(403);
        }

        $this->editingId        = $a->id;
        $this->name             = $a->name;
        $this->warehouse_id     = $a->warehouse_id;
        $this->environment_form = $a->environment;
        $this->url              = $a->url;
        $this->description      = $a->description;

        $this->modalOpen = true;
    }

    public function save(): void
    {
        $this->validate();

        if (!is_null($this->warehouse_id) && !in_array((int)$this->warehouse_id, $this->allowedWarehouseIds, true)) {
            abort(403);
        }

        $payload = [
            'name'        => $this->name,
            'warehouse_id'=> $this->warehouse_id,
            'environment' => $this->environment_form,
            'url'         => $this->url,
            'description' => $this->description,
        ];

        if ($this->editingId) {
            $prev = WarehouseAccess::findOrFail($this->editingId);
            if (!is_null($prev->warehouse_id) && !in_array((int)$prev->warehouse_id, $this->allowedWarehouseIds, true)) {
                abort(403);
            }
            $prev->update($payload + ['updated_by' => Auth::id()]);
        } else {
            $acc = WarehouseAccess::create($payload + [
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
            $this->editingId = $acc->id;
        }

        $this->resetPage();
        $this->dispatch('$refresh');
        $this->modalOpen = false;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $a = WarehouseAccess::findOrFail($id);
        if (!is_null($a->warehouse_id) && !in_array((int)$a->warehouse_id, $this->allowedWarehouseIds, true)) {
            abort(403);
        }
        $a->delete();
        $this->dispatch('$refresh');
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingId','name','warehouse_id','environment_form','url','description'
        ]);
    }

    public function render()
    {
        $accesses = $this->applyFilters($this->baseQuery())->paginate($this->perPage);
        $panel    = $this->panelTargets(30);

        return view('livewire.admin.warehouse-accesses', [
            'accesses'     => $accesses,
            'panel'        => $panel,
            'environments' => WarehouseAccess::ENVIRONMENTS,
            'isAdmin'      => $this->isAdmin(),
        ]);
    }
}

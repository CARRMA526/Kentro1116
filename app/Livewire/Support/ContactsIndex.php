<?php

namespace App\Livewire\Support;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Validation\Rule;
use App\Models\SupportContact;
use App\Models\Tool;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;

class ContactsIndex extends Component
{
    use WithPagination;

    // Filtros
    public ?string $toolId = null;
    public ?string $warehouseId = null;
    public ?string $level = null;
    public string $q = '';

    // Modal
    public bool $modalOpen = false;
    public ?int $editingId = null;

    // Form
    public ?int $tool_id = null;
    public ?int $warehouse_id = null;
    public ?int $level_f = null;
    public string $name = '';
    public string $role_title = '';
    public string $email = '';
    public ?string $phone = '';
    public ?string $description = '';

    // Catálogos
    public array $tools = [];
    public array $warehouses = [];

    // IDs de almacenes permitidos según el rol
    public array $allowedWarehouseIds = [];

    // Permisos simples
    public bool $canManage = false;

    // Si debe bloquearse el selector/filtro de almacén (operador/key_user)
    public bool $lockWarehouse = false;

    protected $queryString = [
        'toolId'      => ['except' => ''],
        'warehouseId' => ['except' => ''],
        'level'       => ['except' => ''],
        'q'           => ['except' => ''],
    ];

    public function mount(): void
    {
        $this->tools = Tool::orderBy('name')->get(['id','name'])->toArray();

        $u = Auth::user();

        $this->canManage = $u
            && method_exists($u, 'hasRole')
            && ($u->hasRole('key_user') || $u->hasRole('root') || $u->hasRole('proyectos') || $u->hasRole('proyectos_ti'));

        // ---------- Catálogo de almacenes / restricción por rol ----------
        if ($u && method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['operador','key_user'])) {
            // operador/key_user → solo su almacén (bloqueado)
            $this->lockWarehouse = true;
            $wid = (int) ($u->warehouse_id ?? 0);

            if ($wid > 0) {
                $this->warehouseId = (string) $wid; // filtro superior
                $this->warehouses = Warehouse::whereKey($wid)->get(['id','name'])->toArray();
                $this->allowedWarehouseIds = [$wid];
            } else {
                $this->warehouseId = '';
                $this->warehouses  = [];
                $this->allowedWarehouseIds = [];
            }

        } elseif ($u && method_exists($u, 'hasRole') && $u->hasRole('consultor_externo')) {
            // consultor_externo → almacenes asociados a su empresa
            if ($u->company) {
                $rows = $u->company->warehouses()->orderBy('warehouses.name')->get(['warehouses.id','warehouses.name']);
                $this->warehouses = $rows->map(fn($w) => ['id' => (int)$w->id, 'name' => $w->name])->all();
                $this->allowedWarehouseIds = array_map('intval', array_column($this->warehouses, 'id'));
            } else {
                $this->warehouses = [];
                $this->allowedWarehouseIds = [];
            }

        } else {
            // roles con vista global → todos los almacenes
            $rows = Warehouse::orderBy('name')->get(['id','name']);
            $this->warehouses = $rows->map(fn($w) => ['id' => (int)$w->id, 'name' => $w->name])->all();
            $this->allowedWarehouseIds = array_map('intval', array_column($this->warehouses, 'id'));
        }
    }

    public function updating($prop): void
    {
        // operador/key_user: no permitir cambiar el filtro de almacén
        if ($prop === 'warehouseId' && $this->lockWarehouse) {
            $this->warehouseId = (string) (Auth::user()?->warehouse_id ?? '');
        }

        // Si consultor_externo intenta seleccionar un almacén no permitido, lo limpiamos
        if ($prop === 'warehouseId'
            && !$this->lockWarehouse
            && Auth::user()?->hasRole('consultor_externo')) {
            if ($this->warehouseId !== null && $this->warehouseId !== '' &&
                !in_array((int)$this->warehouseId, $this->allowedWarehouseIds, true)) {
                $this->warehouseId = '';
            }
        }

        if (in_array($prop, ['toolId','warehouseId','level','q'], true)) {
            $this->resetPage();
        }
    }

    public function rules(): array
    {
        return [
            'tool_id'       => ['required', Rule::exists('tools','id')],
            // warehouse_id solo dentro de los permitidos según rol
            'warehouse_id'  => ['required', 'integer', Rule::in($this->allowedWarehouseIds)],
            'level_f'       => ['required','integer','in:1,2,3,4'],
            'name'          => ['required','string','max:120'],
            'role_title'    => ['required','string','max:120'],
            'email'         => ['required','email','max:180'],
            'phone'         => ['nullable','string','max:40'],
            'description'   => ['nullable','string','max:2000'],
        ];
    }

    public function openCreate(): void
    {
        if (!$this->canManage) return;
        $this->resetForm();
        $this->modalOpen = true;
    }

    public function closeModal(): void
    {
        $this->modalOpen = false;
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        if (!$this->canManage) return;

        $c = SupportContact::findOrFail($id);

        // Seguridad: si el contacto pertenece a un almacén no permitido, negar edición
        if (!empty($this->allowedWarehouseIds) && !in_array((int)$c->warehouse_id, $this->allowedWarehouseIds, true)) {
            abort(403);
        }

        $this->editingId    = $c->id;
        $this->tool_id      = $c->tool_id;
        $this->level_f      = $c->level;
        $this->warehouse_id = $c->warehouse_id;
        $this->name         = $c->name;
        $this->role_title   = $c->role_title;
        $this->email        = $c->email;
        $this->phone        = $c->phone;
        $this->description  = $c->description;
        $this->modalOpen    = true;
    }

    public function save(): void
    {
        if (!$this->canManage) return;

        $data = $this->validate();

        // Refuerzo: warehouse_id debe pertenecer al set permitido
        if (!in_array((int)$this->warehouse_id, $this->allowedWarehouseIds, true)) {
            abort(403);
        }

        if ($this->editingId) {
            $c = SupportContact::findOrFail($this->editingId);

            // Refuerzo: edición solo si el contacto está en almacén permitido
            if (!in_array((int)$c->warehouse_id, $this->allowedWarehouseIds, true)) {
                abort(403);
            }
        } else {
            $c = new SupportContact();
            $c->created_by = Auth::id();
        }

        $c->fill([
            'tool_id'      => $this->tool_id,
            'level'        => $this->level_f,
            'name'         => $this->name,
            'warehouse_id' => $this->warehouse_id,
            'role_title'   => $this->role_title,
            'email'        => $this->email,
            'phone'        => $this->phone,
            'description'  => $this->description,
        ])->save();

        $this->modalOpen = false;
        $this->resetForm();
        $this->dispatch('support-contacts-updated');
    }

    public function delete(int $id): void
    {
        if (!$this->canManage) return;

        $c = SupportContact::findOrFail($id);

        // Refuerzo: solo borrar si el almacén del contacto es permitido
        if (!in_array((int)$c->warehouse_id, $this->allowedWarehouseIds, true)) {
            abort(403);
        }

        $c->delete();
        $this->dispatch('support-contacts-updated');
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingId','tool_id','warehouse_id','level_f',
            'name','role_title','email','phone','description'
        ]);
    }

    public function render()
    {
        $q = SupportContact::query()->with('tool','warehouse','creator');

        $u = Auth::user();
        $isOperatorOrKey = $u && method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['operador','key_user']);
        $isConsultor     = $u && method_exists($u, 'hasRole') && $u->hasRole('consultor_externo');

        // ---------- Restricción por rol ----------
        if ($isOperatorOrKey) {
            $wid = (int) ($u->warehouse_id ?? 0);
            if ($wid > 0) {
                $q->where('warehouse_id', $wid);
                $this->warehouseId = (string)$wid; // refleja en la UI
            } else {
                $q->whereRaw('1=0'); // sin almacén asignado → nada
            }
        } elseif ($isConsultor) {
            if (!empty($this->allowedWarehouseIds)) {
                $q->whereIn('warehouse_id', $this->allowedWarehouseIds);
            } else {
                $q->whereRaw('1=0'); // sin almacenes de empresa → nada
            }
        }
        // Resto de roles → sin restricción por rol

        // ---------- Filtros manuales ----------
        if ($this->toolId !== null && $this->toolId !== '') {
            $q->where('tool_id', (int)$this->toolId);
        }
        if ($this->warehouseId !== null && $this->warehouseId !== '') {
            $wid = (int)$this->warehouseId;
            // Solo aplicar el filtro si el almacén está permitido
            if (in_array($wid, $this->allowedWarehouseIds, true)) {
                $q->where('warehouse_id', $wid);
            }
        }
        if ($this->level !== null && $this->level !== '') {
            $q->where('level', (int)$this->level);
        }
        if ($this->q) {
            // suponiendo scopeSearch en SupportContact
            $q->search($this->q);
        }

        $q->orderByDesc('created_at');

        return view('livewire.support.contacts-index', [
            'rows'       => $q->paginate(12),
            'tools'      => $this->tools,
            'warehouses' => $this->warehouses,
        ]);
    }
}

<?php


namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesTable extends Component
{
    use WithPagination;

    // Tabla
    public string $search = '';
    public int $perPage = 10;
    public string $sortField = 'name';
    public string $sortDirection = 'asc';

    protected $queryString = [
        'search'        => ['except' => ''],
        'perPage'       => ['except' => 10],
        'sortField'     => ['except' => 'name'],
        'sortDirection' => ['except' => 'asc'],
        'page'          => ['except' => 1],
    ];

    // Crear/Renombrar
    public string $newRole = '';
    public ?int $editingRoleId = null;
    public string $editingRoleName = '';

    // Modal permisos
    public bool $permsOpen = false;
    public ?int $permsRoleId = null;
    public array $permsAvailable = [];
    public array $permsAssigned  = [];

    // ====== Hooks ======
    public function updatingSearch()   { $this->resetPage(); }
    public function updatingPerPage()  { $this->resetPage(); }

    // ====== Orden ======
    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    // ====== Consultas ======
    protected function baseQuery()
    {
        return Role::query()->where('guard_name', 'web');
    }

    public function getRowsProperty()
    {
        return $this->baseQuery()
            ->when($this->search, function ($q) {
                $s = '%'.mb_strtolower($this->search).'%';
                $q->whereRaw('LOWER(name) like ?', [$s]);
            })
            ->withCount('permissions')
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);
    }

    // ====== Crear ======
    public function createRole(): void
    {
         /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        $this->validate([
            'newRole' => ['required','string','max:64', Rule::unique('roles','name')->where('guard_name','web')],
        ]);

        Role::create([
            'name' => trim($this->newRole),
            'guard_name' => 'web',
        ]);

        $this->newRole = '';
        $this->dispatch('toast', type:'success', message:'Rol creado.');
        $this->resetPage();
    }

    // ====== Editar nombre ======
    public function startEdit(int $roleId): void
    {
         /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        $role = Role::findOrFail($roleId);
        if ($role->name === 'root') {
            $this->dispatch('toast', type:'error', message:'El rol root no se puede renombrar.');
            return;
        }

        $this->editingRoleId = $roleId;
        $this->editingRoleName = $role->name;
    }

    public function cancelEdit(): void
    {
        $this->editingRoleId = null;
        $this->editingRoleName = '';
    }

    public function saveEdit(): void
    {
         /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        $role = Role::findOrFail($this->editingRoleId);
        if ($role->name === 'root') {
            $this->dispatch('toast', type:'error', message:'El rol root no se puede renombrar.');
            return;
        }

        $this->validate([
            'editingRoleName' => [
                'required','string','max:64',
                Rule::unique('roles','name')
                    ->ignore($role->id)
                    ->where('guard_name','web'),
            ],
        ]);

        $role->name = trim($this->editingRoleName);
        $role->save();

        $this->dispatch('toast', type:'success', message:'Rol actualizado.');
        $this->cancelEdit();
    }

    // ====== Eliminar ======
    public function delete(int $roleId): void
    {
         /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        $role = Role::findOrFail($roleId);
        if ($role->name === 'root') {
            $this->dispatch('toast', type:'error', message:'El rol root no se puede eliminar.');
            return;
        }

        $role->delete();
        $this->dispatch('toast', type:'success', message:'Rol eliminado.');
        $this->resetPage();
    }

    // ====== Permisos (modal) ======
    public function openPerms(int $roleId): void
    {
         /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        $role = Role::findOrFail($roleId);
        $this->permsRoleId   = $roleId;
        $this->permsAvailable = Permission::where('guard_name','web')->orderBy('name')->pluck('name')->toArray();
        $this->permsAssigned  = $role->permissions()->pluck('name')->toArray();
        $this->permsOpen = true;
    }

    public function closePerms(): void
    {
        $this->permsOpen = false;
        $this->permsRoleId = null;
        $this->permsAvailable = $this->permsAssigned = [];
    }

    public function togglePermission(string $perm): void
    {
         /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);
        if (! in_array($perm, $this->permsAvailable, true)) return;

        $role = Role::findOrFail($this->permsRoleId);

        // Optimistic UI
        if (in_array($perm, $this->permsAssigned, true)) {
            $this->permsAssigned = array_values(array_diff($this->permsAssigned, [$perm]));
            $role->revokePermissionTo($perm);
        } else {
            $this->permsAssigned[] = $perm;
            $role->givePermissionTo($perm);
        }
    }

    // ====== Render ======
    public function render()
    {
        return view('livewire.admin.roles-table', [
            'rows' => $this->rows,
        ]);
    }
}
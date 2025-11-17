<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Carbon\Carbon;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use App\Models\Tool;


class UserOnboard extends Component
{
    use WithPagination;

    public string $search = '';
    public int $perPage = 10;
    public string $sortField = 'users.name';
    public string $sortDirection = 'asc';
    public string $warehouseId = '';
 
    protected $queryString = [
        'search' => ['except' => ''],
        'perPage' => ['except' => 10],
        'sortField' => ['except' => 'users.name'],
        'sortDirection' => ['except' => 'asc'],
        'page' => ['except' => 1],
        'warehouseId'   => ['except' => ''],
    ];

    // ---- Modal de roles ----
    public bool $rolesOpen = false;
    public ?int $rolesUserId = null;
    public array $rolesAvailable = [];
    public array $rolesAssigned  = [];
    public bool $toolsOpen = false;
    public ?int $toolsUserId = null;
    /** @var array<int, array{id:int,name:string,version:?string,is_active:bool}> */
    public array $toolsAvailable = [];
    /** @var int[] */
    public array $toolsAssigned = [];

    public function openRoles(int $userId): void
{
    
    /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root','key_user', 'proyectos', 'proyectos_ti']), 403);

    $this->rolesUserId   = $userId;
    $this->rolesAvailable = Role::orderBy('name')->pluck('name')->toArray();
    $this->rolesAssigned  = User::findOrFail($userId)->getRoleNames()->toArray();

    $this->rolesOpen = true;
}

public function closeRoles(): void
{
    $this->rolesOpen = false;
    $this->rolesUserId = null;
    $this->rolesAvailable = $this->rolesAssigned = [];
}


public function toggleUserRole(string $role): void
{
    /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root','key_user', 'proyectos', 'proyectos_ti']), 403);
    if (! in_array($role, $this->rolesAvailable, true)) return;

    // 1) Optimistic: toggle en memoria para que el pill cambie YA
    if (in_array($role, $this->rolesAssigned, true)) {
        $this->rolesAssigned = array_values(array_diff($this->rolesAssigned, [$role]));
    } else {
        $this->rolesAssigned[] = $role;
    }

    // 2) Persistir
    $user = User::findOrFail($this->rolesUserId);
    $user->hasRole($role) ? $user->removeRole($role) : $user->assignRole($role);

    // 3) Sincronizar con la “verdad” del servidor
    $this->rolesAssigned = $user->getRoleNames()->toArray();
}


    public function updatingSearch() { $this->resetPage(); }
    public function updatingPerPage() { $this->resetPage(); }
    public function updatingWarehouseId(){ $this->resetPage(); }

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

    public function toggleActive(int $userId): void
    {
        /** @var User|null $me */
    $me = Auth::user();

    // Solo root o proyectos.interno
    abort_unless($me && $me->hasAnyRole(['root', 'key_user', 'proyectos', 'proyectos_ti']), 403);


        $user = User::findOrFail($userId);
        $user->is_active = ! $user->is_active;
        $user->save();

        $this->dispatch('toast', type: 'success', message: 'Estado actualizado.');
    }

    public function delete(int $userId): void
    {
        /** @var User|null $me */
    $me = Auth::user();

    // Solo root puede eliminar
    abort_unless($me && $me->hasRole('root'), 403);

   
    if ($userId === (int) Auth::id()) {
        $this->dispatch('toast', type: 'error', message: 'No puedes eliminar tu propio usuario.');
        return;
    }

        User::whereKey($userId)->delete();

        $this->dispatch('toast', type: 'success', message: 'Usuario eliminado.');
        $this->resetPage();
    }

    protected function baseQuery()
    {
        // subconsulta con última actividad en sessions
        $last = DB::table('sessions')
            ->selectRaw('user_id, MAX(last_activity) as last_activity')
            ->groupBy('user_id');

        return User::query()
            ->leftJoinSub($last, 'sess', fn($join) => $join->on('sess.user_id', '=', 'users.id'))
            ->with(['company:id,name', 'warehouse:id,name'])
            ->select('users.*', DB::raw('sess.last_activity'));
    }

    public function getUsersProperty()
    {
         $s = $this->search ? '%'.mb_strtolower($this->search).'%': null;

    return $this->baseQuery()
        ->when($s, function ($q) use ($s) {
            $q->where(function ($qq) use ($s) {
                $qq->whereRaw('LOWER(users.name) like ?', [$s])
                   ->orWhereRaw('LOWER(users.email) like ?', [$s]);
            });
        })
        ->when($this->warehouseId !== '', function ($q) {
            $q->where('users.warehouse_id', (int) $this->warehouseId);
        })
        ->orderBy($this->sortField, $this->sortDirection)
        ->paginate($this->perPage);
    }

     public function getWarehousesProperty()
    {
        return Warehouse::query()
            ->orderBy('name')
            ->get(['id','name']);
    }

    public function render()
    {
        return view('livewire.admin.user-onboard', [
            'rows' => $this->users,
            'warehouses'  => $this->warehouses,
        ]);
    }

    public function setUserWarehouse(int $userId, $value): void
    {
        /** @var \App\Models\User|null $me */
        $me = Auth::user();
        abort_unless($me && $me->hasAnyRole(['root','key_user', 'proyectos', 'proyectos_ti' ]), 403);
    
        $user = User::findOrFail($userId);
    
        // Normaliza valor
        $wid = (string)$value === '' ? null : (int)$value;
    
        // Valida existencia si viene alguno
        if (!is_null($wid) && !\App\Models\Warehouse::whereKey($wid)->exists()) {
            $this->dispatch('toast', type: 'error', message: 'Almacén no válido.');
            return;
        }
    
        $user->warehouse_id = $wid;
        $user->save();
    
        // Opcional: refrescar relación para que el nombre se actualice si cambias de select a texto
        $user->load('warehouse:id,name');
    
        $this->dispatch('toast', type: 'success', message: 'Almacén asignado.');
    }

    public function formatLastActivity($value): ?string
    {
        if (!$value) return null;
        return Carbon::createFromTimestamp($value)->diffForHumans(); // “hace 2 horas”
    }

    public function openTools(int $userId): void
{
    /** @var \App\Models\User|null $me */
    $me = \Illuminate\Support\Facades\Auth::user();
    abort_unless($me && $me->hasAnyRole(['root','key_user', 'proyectos', 'proyectos_ti']), 403);

    $this->toolsUserId   = $userId;

    // Sólo herramientas activas (ordena por nombre)
    $this->toolsAvailable = Tool::query()
        ->where('is_active', true)
        ->orderBy('name')
        ->get(['id','name','version','is_active'])
        ->map(fn($t) => [
            'id'        => $t->id,
            'name'      => $t->name,
            'version'   => $t->version,
            'is_active' => (bool)$t->is_active,
        ])->all();

    $this->toolsAssigned = User::findOrFail($userId)
        ->tools()
        ->pluck('tools.id')
        ->all();

    $this->toolsOpen = true;
}

public function closeTools(): void
{
    $this->toolsOpen = false;
    $this->toolsUserId = null;
    $this->toolsAvailable = [];
    $this->toolsAssigned  = [];
}

public function toggleUserTool(int $toolId): void
{
    /** @var \App\Models\User|null $me */
    $me = \Illuminate\Support\Facades\Auth::user();
    abort_unless($me && $me->hasAnyRole(['root','key_user', 'proyectos', 'proyectos_ti']), 403);

    // El tool debe existir en la lista disponible
    $exists = collect($this->toolsAvailable)->contains(fn($t) => $t['id'] === $toolId);
    if (! $exists || ! $this->toolsUserId) return;

    // Optimistic UI
    if (in_array($toolId, $this->toolsAssigned, true)) {
        $this->toolsAssigned = array_values(array_diff($this->toolsAssigned, [$toolId]));
    } else {
        $this->toolsAssigned[] = $toolId;
    }

    // Persistir
    $user = User::findOrFail($this->toolsUserId);
    if ($user->tools()->whereKey($toolId)->exists()) {
        $user->tools()->detach($toolId);
    } else {
        $user->tools()->attach($toolId);
    }

    // Re-sincroniza desde DB
    $this->toolsAssigned = $user->tools()->pluck('tools.id')->all();
}
}

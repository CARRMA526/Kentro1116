<?php 


namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class PermissionsTable extends Component
{
    use WithPagination;

    public string $search = '';
    public int $perPage = 10;
    public string $sortField = 'name';
    public string $sortDirection = 'asc';

    // modal create/edit
    public bool $modalOpen = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $guard_name = 'web'; // si usas un solo guard

    protected $queryString = [
        'search' => ['except' => ''],
        'perPage' => ['except' => 10],
        'sortField' => ['except' => 'name'],
        'sortDirection' => ['except' => 'asc'],
        'page' => ['except' => 1],
    ];

    // Reglas dinámicas (unique por guard + ignore al editar)
    protected function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'min:3', 'max:100',
                Rule::unique('permissions', 'name')
                    ->where('guard_name', $this->guard_name)
                    ->ignore($this->editingId),
            ],
        ];
    }

    public function updatingSearch() { $this->resetPage(); }
    public function updatingPerPage() { $this->resetPage(); }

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

    public function openCreate(): void
    {
          /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->guard_name = 'web';
        $this->modalOpen = true;
    }

    public function openEdit(int $id): void
    {
          /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        $p = Permission::findOrFail($id);
        $this->editingId = $p->id;
        $this->name = $p->name;
        $this->guard_name = $p->guard_name;
        $this->modalOpen = true;
    }

    public function save(): void
    {
         /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        $this->validate();

        if ($this->editingId) {
            Permission::whereKey($this->editingId)->update([
                'name' => $this->name,
                // normalmente no cambiamos guard_name; si quieres permitirlo, agrega aquí:
                // 'guard_name' => $this->guard_name,
            ]);
            $this->dispatch('toast', type: 'success', message: 'Permiso actualizado.');
        } else {
            Permission::create([
                'name' => $this->name,
                'guard_name' => $this->guard_name,
            ]);
            $this->dispatch('toast', type: 'success', message: 'Permiso creado.');
        }

        $this->modalOpen = false;
    }

    public function delete(int $id): void
    {
        // Solo root elimina (igual que en usuarios)
          /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        Permission::whereKey($id)->delete();
        $this->dispatch('toast', type: 'success', message: 'Permiso eliminado.');
        $this->resetPage(); // por si borraste el último de la página
    }

    public function getRowsProperty()
    {
        return Permission::query()
            ->when($this->search, function ($q) {
                $s = '%'.mb_strtolower($this->search).'%';
                $q->whereRaw('LOWER(name) like ?', [$s]);
            })
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);
    }

    public function render()
    {
        return view('livewire.admin.permissions-table', [
            'rows' => $this->rows,
        ]);
    }
}
<?php

namespace App\Livewire\Admin;

use App\Models\Company;
use App\Models\Tool;
use Livewire\Component;
use Livewire\WithPagination;

class CompaniesTable extends Component
{
    use WithPagination;

    public string $search = '';
    public int $perPage = 10;
    public string $sortField = 'companies.name';
    public string $sortDirection = 'asc';

    public bool $modalOpen = false;
    public ?int $editingId = null;

    // Form
    public string $name = '';
    public string $type = 'proveedor';
    public bool $is_central = false;
    public ?string $description = null;

    // Modal de herramientas por empresa
    public bool $toolsOpen = false;
    public ?int $toolsCompanyId = null;
    /** @var array<int, array{id:int,name:string,version:?string,is_active:bool}> */
    public array $toolsAvailable = [];
    /** @var int[] */
    public array $toolsAssigned = [];

    protected $queryString = [
        'search'        => ['except' => ''],
        'perPage'       => ['except' => 10],
        'sortField'     => ['except' => 'companies.name'],
        'sortDirection' => ['except' => 'asc'],
        'page'          => ['except' => 1],
    ];

    public function rules(): array
    {
        return [
            'name'        => ['required','string','max:255'],
            'type'        => ['required','in:CCU,proveedor'],
            'is_central'  => ['boolean'],
            'description' => ['nullable','string'],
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

    public function getRowsProperty()
    {
        return Company::query()
            ->withCount(['warehouses','users','tools'])
            ->when($this->search, fn($q) =>
                $q->where(function($qq){
                    $s = '%'.strtolower($this->search).'%';
                    $qq->whereRaw('LOWER(companies.name) like ?', [$s])
                       ->orWhereRaw('LOWER(companies.type) like ?', [$s]);
                })
            )
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);
    }

    public function openCreate(): void
    {
        $this->reset(['editingId','name','type','is_central','description']);
        $this->type = 'proveedor';
        $this->modalOpen = true;
    }

    public function openEdit(int $id): void
    {
        $c = Company::findOrFail($id);

        $this->editingId  = $c->id;
        $this->name       = $c->name;
        $this->type       = $c->type;
        $this->is_central = (bool)$c->is_central;
        $this->description= $c->description;

        $this->modalOpen = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        Company::updateOrCreate(['id' => $this->editingId], $data);

        $this->dispatch('toast', type: 'success', message: 'Empresa guardada.');
        $this->modalOpen = false;
        $this->reset(['editingId','name','type','is_central','description']);
    }

    public function delete(int $id): void
    {
        Company::whereKey($id)->delete();
        $this->dispatch('toast', type: 'success', message: 'Empresa eliminada.');
        $this->resetPage();
    }

    /* ===================== Herramientas por empresa ===================== */

    public function openTools(int $companyId): void
    {
        $me = auth()->user();
        abort_unless($me && $me->hasAnyRole(['root','proyectos.interno']), 403);

        $this->toolsCompanyId = $companyId;

        // Solo herramientas activas (ajusta si deseas mostrar todas)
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

        $this->toolsAssigned = Company::findOrFail($companyId)
            ->tools()
            ->pluck('tools.id')
            ->all();

        $this->toolsOpen = true;
    }

    public function closeTools(): void
    {
        $this->toolsOpen = false;
        $this->toolsCompanyId = null;
        $this->toolsAvailable = [];
        $this->toolsAssigned  = [];
    }

    public function toggleCompanyTool(int $toolId): void
    {
        $me = auth()->user();
        abort_unless($me && $me->hasAnyRole(['root','proyectos.interno']), 403);

        // valida existencia en la lista disponible y que haya empresa cargada
        $exists = collect($this->toolsAvailable)->contains(fn($t) => $t['id'] === $toolId);
        if (! $exists || ! $this->toolsCompanyId) return;

        // Optimistic UI
        if (in_array($toolId, $this->toolsAssigned, true)) {
            $this->toolsAssigned = array_values(array_diff($this->toolsAssigned, [$toolId]));
        } else {
            $this->toolsAssigned[] = $toolId;
        }

        $company = Company::findOrFail($this->toolsCompanyId);

        // Persistir
        if ($company->tools()->whereKey($toolId)->exists()) {
            $company->tools()->detach($toolId);
        } else {
            $company->tools()->attach($toolId);
        }

        // Re-sync
        $this->toolsAssigned = $company->tools()->pluck('tools.id')->all();
    }

    public function render()
    {
        return view('livewire.admin.companies-table', [
            'rows' => $this->rows,
        ]);
    }
}

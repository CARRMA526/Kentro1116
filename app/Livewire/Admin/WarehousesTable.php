<?php

namespace App\Livewire\Admin;

use App\Models\Company;
use App\Models\Warehouse;
use App\Models\Tool;
use Livewire\Component;
use Livewire\WithPagination;

class WarehousesTable extends Component
{
    use WithPagination;

    public string $search = '';
    public int $perPage = 10;
    public string $sortField = 'name';
    public string $sortDirection = 'asc';

    public bool $modalOpen = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $status = '';

    /** @var int[] */
    public array $selectedCompanyIds = [];

    /** @var array<array{id:int,name:string}> */
    public array $companies = [];

    // ---- Herramientas (N:M) ----
    /** @var array<array{id:int,name:string,version:?string}> */
    public array $tools = [];
    /** @var int[] */
    public array $selectedToolIds = [];

    protected $queryString = [
        'search'        => ['except' => ''],
        'perPage'       => ['except' => 10],
        'sortField'     => ['except' => 'name'],
        'sortDirection' => ['except' => 'asc'],
        'page'          => ['except' => 1],
    ];

    public function mount(): void
    {
        $this->companies = Company::orderBy('name')->get(['id','name'])->toArray();

        // Solo herramientas activas; cambia si quieres ver todas
        $this->tools = Tool::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id','name','version'])
            ->map(fn($t) => ['id'=>$t->id,'name'=>$t->name,'version'=>$t->version])
            ->all();
    }

    public function rules(): array
    {
        return [
            'name'                 => ['required','string','max:100'],
            'status'               => ['required','string','in:Habilitacion,Pruebas,Produccion'],
            'selectedCompanyIds'   => ['array'],
            'selectedCompanyIds.*' => ['integer','exists:companies,id'],
            // Herramientas
            'selectedToolIds'      => ['array'],
            'selectedToolIds.*'    => ['integer','exists:tools,id'],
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
        return Warehouse::query()
            ->with([
                'companies:id,name',
                'tools:id,name,version',
            ])
            ->withCount('users')
            ->when($this->search, fn($q) =>
                $q->where('name', 'like', '%'.$this->search.'%')
            )
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'name', 'status', 'selectedCompanyIds', 'selectedToolIds']);
        $this->status = 'Habilitacion';
        $this->modalOpen = true;
    }

    public function openEdit(int $id): void
    {
        $w = Warehouse::with(['companies:id','tools:id'])->findOrFail($id);

        $this->editingId          = $w->id;
        $this->name               = $w->name;
        $this->selectedCompanyIds = $w->companies->pluck('id')->all();
        $this->selectedToolIds    = $w->tools->pluck('id')->all();
        $this->status             = $w->status;
        $this->modalOpen = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        $warehouse = Warehouse::updateOrCreate(
            ['id' => $this->editingId],
            [
                'name'   => $data['name'],
                'status' => $data['status'],
            ]
        );

        // Sincronizar N:M
        $warehouse->companies()->sync($this->selectedCompanyIds ?? []);
        $warehouse->tools()->sync($this->selectedToolIds ?? []);

        $this->dispatch('toast', type: 'success', message: 'Almacén guardado.');
        $this->modalOpen = false;
        $this->reset(['editingId', 'name', 'status', 'selectedCompanyIds', 'selectedToolIds']);
    }

    public function delete(int $id): void
    {
        Warehouse::whereKey($id)->delete();
        $this->dispatch('toast', type: 'success', message: 'Almacén eliminado.');
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.admin.warehouses-table', [
            'rows' => $this->rows,
        ]);
    }
}


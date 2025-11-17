<?php

namespace App\Livewire\Admin;

use App\Models\IncidentResponsible;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class IncidentResponsiblesTable extends Component
{
    use WithPagination;

    public string $search = '';
    public int $perPage = 10;
    public string $sortField = 'name';
    public string $sortDirection = 'asc';

    public bool $modalOpen = false;
    public ?int $editingId = null;
    public string $name = '';
    public ?string $description = null;

    protected $queryString = [
        'search'        => ['except' => ''],
        'perPage'       => ['except' => 10],
        'sortField'     => ['except' => 'name'],
        'sortDirection' => ['except' => 'asc'],
        'page'          => ['except' => 1],
    ];

    public function rules(): array
    {
        $id = is_numeric($this->editingId) ? (int)$this->editingId : null;
        $nameRule = Rule::unique('incident_responsibles', 'name');
        if (!empty($id)) {
            $nameRule = $nameRule->ignore($id);
        }

        return [
            'name'        => ['required','string','max:100', $nameRule],
            'description' => ['nullable','string','max:255'],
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
        return IncidentResponsible::query()
            ->when($this->search, fn($q) =>
                $q->where('name', 'like', '%'.$this->search.'%')
            )
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'name', 'description']);
        $this->modalOpen = true;
    }

    public function openEdit(int $id): void
    {
        $row = IncidentResponsible::findOrFail($id);
        $this->editingId   = $row->id;
        $this->name        = $row->name;
        $this->description = $row->description;
        $this->modalOpen   = true;
    }

    public function save(): void
    {
        $this->editingId = is_numeric($this->editingId) ? (int)$this->editingId : null;

        $data = $this->validate();

        if ($this->editingId) {
            $row = IncidentResponsible::findOrFail($this->editingId);
            $row->update($data);
        } else {
            $row = IncidentResponsible::create($data);
        }

        $this->dispatch('toast', type: 'success', message: 'Responsable guardado.');
        $this->modalOpen = false;
        $this->reset(['editingId', 'name', 'description']);
    }

    public function delete(int $id): void
    {
        IncidentResponsible::whereKey($id)->delete();
        $this->dispatch('toast', type: 'success', message: 'Responsable eliminado.');
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.admin.incident-responsibles-table', [
            'rows' => $this->rows,
        ]);
    }
}
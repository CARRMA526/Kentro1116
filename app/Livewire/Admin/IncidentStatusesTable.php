<?php

namespace App\Livewire\Admin;

use App\Models\IncidentStatus;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class IncidentStatusesTable extends Component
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

      $id = $this->editingId ?: null;

    $nameRule = Rule::unique('incident_statuses', 'name');
    if (!empty($id)) {
        $nameRule = $nameRule->ignore($id); // ignora el actual sólo en edición
    }

    return [
        'name'        => ['required','string','max:100', $nameRule],
        'description' => ['nullable','string','max:255'],
    ];
    }

    public function updatingSearch() { $this->resetPage(); }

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
        return IncidentStatus::query()
            ->when($this->search, fn($q) =>
                $q->where('name', 'like', '%'.$this->search.'%')
            )
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);
    }

    public function openCreate(): void
    {
        /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);
    
          $this->reset(['editingId', 'name', 'description']);
    $this->modalOpen = true;
    }

    public function openEdit(int $id): void
    {

        /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        $status = IncidentStatus::findOrFail($id);
        $this->editingId   = $status->id;
        $this->name        = $status->name;
        $this->description = $status->description;
        $this->modalOpen   = true;
    }

    public function save(): void
    {
      /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);
    if (!$this->editingId) {
        $this->editingId = null;
    }

    $data = $this->validate();

    if ($this->editingId) {
        // Editar
        $status = IncidentStatus::findOrFail($this->editingId);
        $status->update($data);
    } else {
        // Crear
        $status = IncidentStatus::create($data);
    }

    $this->dispatch('toast', type: 'success', message: 'Estado guardado.');
    $this->modalOpen = false;
    $this->reset(['editingId', 'name', 'description']);
    }

    public function delete(int $id): void
    {

    /** @var \App\Models\User|null $me */
    $me = Auth::user();
    abort_unless($me && $me->hasAnyRole(['root', 'proyectos.interno']), 403);

        IncidentStatus::whereKey($id)->delete();
        $this->dispatch('toast', type: 'success', message: 'Estado eliminado.');
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.admin.incident-statuses-table', [
            'rows' => $this->rows,
        ]);
    }
}

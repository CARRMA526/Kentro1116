<?php

namespace App\Livewire\Projects;

use Livewire\Component;
use App\Models\project\Project;
use App\Models\User;

class CalendarIndex extends Component
{
    // Filtros
    public ?int $project_id   = null;
    public ?int $assignee_id  = null;
    public ?string $status    = null;
    public ?string $type      = null; // manual|task|milestone

    // Opciones para selects
    public array $projects   = [];
    public array $assignees  = [];
    public array $statuses   = ['Pendiente','En Progreso','En pruebas','Retrasada','Completada','Cancelada'];
    public array $types      = ['manual' => 'Manual', 'task' => 'Tarea', 'milestone' => 'Hito'];

    public function mount(?int $project_id = null): void
    {
        $this->project_id = $project_id;

        $this->projects  = Project::query()
            ->select('id','name')->orderBy('name')->get()
            ->map(fn($p) => ['id'=>$p->id,'name'=>$p->name])->toArray();

        $this->assignees = User::query()
            ->select('id','name')->orderBy('name')->get()
            ->map(fn($u) => ['id'=>$u->id,'name'=>$u->name])->toArray();
    }

    // Cada vez que cambie un filtro, pedir refetch al calendario
    public function updated($name, $value): void
    {
        $this->dispatch('calendar-refetch');
    }

    public function render()
    {
        return view('livewire.projects.calendar-index');
    }
}

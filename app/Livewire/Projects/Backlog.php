<?php
namespace App\Livewire\Projects;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\project\Project;
use App\Models\project\ProjectTask;
use App\Models\project\ProjectMilestone;
use App\Models\User;
use Illuminate\Validation\Rule;

class Backlog extends Component
{
    use WithPagination;

    // Filtros
    public ?int $project_id   = null;
    public ?int $assignee_id  = null;
    public ?string $status    = null; // filtro adicional (opcional)
    public ?string $priority  = null;
    public ?string $type      = null;
    public string $search     = '';

    // Selects
    public array $projects  = [];
    public array $assignees = [];
    public array $priorities = ['Baja','Media','Alta','Crítica'];
    public array $types = ['task' => 'Tarea','bug'=>'Bug','doc'=>'Doc','manual'=>'Manual','milestone'=>'Hito'];

    // Columnas Kanban (orden)
    public array $columns = ['Pendiente','En Progreso','En pruebas','Retrasada','Cancelada','Completada'];

    // Modal
    public bool $modalOpen = false;
    public ?int $edit_id = null;

    // Campos form
    public ?int $form_project_id = null;
    public ?int $milestone_id = null;
    public string $title = '';
    public ?string $description = null;
    public string $form_status = 'Pendiente';
    public string $form_priority = 'Media';
    public ?string $start_date = null;
    public ?int $duration_days = null;
    public ?string $due_date = null;
    public int $progress_pct = 0;
    public ?int $sequence = null;
    public ?int $predecessor_id = null;
    public bool $ready_for_calendar = false;

    protected array $columnCache = [];

    protected $queryString = [
        'project_id'  => ['except' => null],
        'assignee_id' => ['except' => null],
        'status'      => ['except' => null],
        'priority'    => ['except' => null],
        'type'        => ['except' => null],
        'search'      => ['except' => ''],
    ];

    public function mount(?int $project = null): void
    {
        // Soporta /projects/{project}/backlog
        $this->project_id = $project ?? $this->project_id;

        $this->projects = Project::query()
            ->select('id','name')->orderBy('name')->get()
            ->map(fn($p)=>['id'=>$p->id,'name'=>$p->name])->toArray();

        $this->assignees = User::query()
            ->select('id','name')->orderBy('name')->get()
            ->map(fn($u)=>['id'=>$u->id,'name'=>$u->name])->toArray();
    }

    /* ================== Listados por columna (Kanban) ================== */

    protected function baseQuery()
    {
        return ProjectTask::query()
            ->with(['assignees:id,name','project:id,name'])
            ->project($this->project_id)
            ->assignee($this->assignee_id)
            ->status($this->status)
            ->priority($this->priority)
            ->type($this->type)
            ->search($this->search)
            ->orderBy('sort')
            ->orderBy('id');
    }

    /* ================== Acciones rápidas ================== */

    public function openCreate(): void
    {
        // creation deshabilitada en esta pantalla
        return;
    }

    public function refreshBoard(): void
    {
        $this->columnCache = [];
        $this->resetPage();
    }

    public function openEdit(int $id): void
    {
        $task = ProjectTask::findOrFail($id);
        $this->edit_id = $task->id;
        $this->form_project_id = $task->project_id;
        $this->milestone_id = $task->milestone_id;
        $this->title = $task->title;
        $this->description = $task->description;
        $this->form_status = $task->status;
        $this->form_priority = $task->priority;
        $this->start_date = optional($task->start_date)?->format('Y-m-d');
        $this->duration_days = $task->duration_days;
        $this->due_date = optional($task->due_date)?->format('Y-m-d');
        $this->progress_pct = (int) $task->progress_pct;
        $this->sequence = $task->sequence;
        $this->predecessor_id = $task->predecessor_id;
        $this->ready_for_calendar = (bool) $task->ready_for_calendar;

        $this->modalOpen = true;
    }

    public function save(): void
    {
        $data = $this->validate($this->rules());

        if (!$this->edit_id) {
            return;
        }

        $payload = $this->taskPayload($data);
        if ($payload['status'] === 'Completada') {
            $payload['progress_pct'] = 100;
        } elseif ($payload['progress_pct'] >= 100) {
            $payload['progress_pct'] = 99;
        }

        $task = ProjectTask::findOrFail($this->edit_id);
        $task->fill($payload);
        if ($payload['status'] === 'Completada') {
            $task->completed_at = $task->completed_at ?? now();
        } else {
            $task->completed_at = null;
        }
        $task->save();

        $this->modalOpen = false;
        $this->resetForm();

        // Emitimos para listeners si es necesario
        $this->dispatch('taskSaved', id: $task->id);
    }

    public function delete(int $id): void
    {
        ProjectTask::whereKey($id)->delete();
        $this->dispatch('taskDeleted', id: $id);
    }

    // Mueve a la columna anterior respetando % salvo en Completada/Cancelada
    public function movePrev(int $id): void
    {
        $task = ProjectTask::findOrFail($id);
        $idx = array_search($task->status, $this->columns, true);
        if ($idx !== false && $idx > 0) {
            $newStatus = $this->columns[$idx - 1];
            $task->status = $newStatus;

            // Reglas: Completada => 100%, Cancelada => 0%, else conservar
            if ($newStatus === 'Completada') {
                $task->progress_pct = 100;
                $task->completed_at = $task->completed_at ?? now();
            } elseif ($newStatus === 'Cancelada') {
                $task->progress_pct = 0;
                $task->completed_at = null;
            } else {
                if ($task->progress_pct >= 100) {
                    $task->progress_pct = 99;
                }
                $task->completed_at = null;
            }

            $task->save();

            // Emitir para asegurar reactividad externa si hace falta
            $this->dispatch('taskMoved', id: $task->id, status: $newStatus);
        }
    }

    // Mueve a la columna siguiente respetando % salvo en Completada/Cancelada
    public function moveNext(int $id): void
    {
        $task = ProjectTask::findOrFail($id);
        $idx = array_search($task->status, $this->columns, true);
        if ($idx !== false && $idx < count($this->columns) - 1) {
            $newStatus = $this->columns[$idx + 1];
            $task->status = $newStatus;

            if ($newStatus === 'Completada') {
                $task->progress_pct = 100;
                $task->completed_at = $task->completed_at ?? now();
            } elseif ($newStatus === 'Cancelada') {
                $task->progress_pct = 0;
                $task->completed_at = null;
            } else {
                if ($task->progress_pct >= 100) {
                    $task->progress_pct = 99;
                }
                $task->completed_at = null;
            }

            $task->save();

            $this->dispatch('taskMoved', id: $task->id, status: $newStatus);
        }
    }

    public function bumpSortUp(int $id): void
    {
        $task = ProjectTask::findOrFail($id);
        $task->sort = max(0, (int)$task->sort - 1);
        $task->save();
        $this->dispatch('taskReordered', id: $id);
    }

    public function bumpSortDown(int $id): void
    {
        $task = ProjectTask::findOrFail($id);
        $task->sort = (int)$task->sort + 1;
        $task->save();
        $this->dispatch('taskReordered', id: $id);
    }

    protected function rules(): array
    {
        return [
            'form_project_id'   => ['required','exists:projects,id'],
            'milestone_id'      => ['nullable','exists:project_milestones,id'],
            'title'             => ['required','string','min:3','max:255'],
            'description'       => ['nullable','string'],
            'form_status'       => ['required', Rule::in(['Pendiente','En Progreso','En pruebas','Retrasada','Cancelada','Completada'])],
            'form_priority'     => ['required', Rule::in(['Baja','Media','Alta','Crítica'])],
            'start_date'        => ['nullable','date'],
            'duration_days'     => ['nullable','integer','min:0','max:3650'],
            'due_date'          => ['nullable','date','after_or_equal:start_date'],
            'progress_pct'      => ['required','integer','min:0','max:100'],
            'sequence'          => ['nullable','integer','min:0','max:100000'],
            'predecessor_id'    => ['nullable','exists:project_tasks,id'],
            'ready_for_calendar'=> ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'form_status'   => 'estado',
            'form_priority' => 'prioridad',
        ];
    }

    protected function taskPayload(array $data): array
    {
        return [
            'project_id'         => $data['form_project_id'],
            'milestone_id'       => $data['milestone_id'] ?? null,
            'title'              => $data['title'],
            'description'        => $data['description'] ?? null,
            'status'             => $data['form_status'],
            'priority'           => $data['form_priority'],
            'start_date'         => $data['start_date'] ?? null,
            'duration_days'      => $data['duration_days'] ?? null,
            'due_date'           => $data['due_date'] ?? null,
            'progress_pct'       => $data['progress_pct'],
            'sequence'           => $data['sequence'] ?? null,
            'predecessor_id'     => $data['predecessor_id'] ?? null,
            'ready_for_calendar' => (bool) ($data['ready_for_calendar'] ?? false),
        ];
    }

    protected function resetForm(): void
    {
        $this->reset([
            'edit_id','form_project_id','milestone_id','title','description','form_status','form_priority',
            'start_date','duration_days','due_date','progress_pct',
            'sequence','predecessor_id','ready_for_calendar'
        ]);
        $this->form_status = 'Pendiente';
        $this->form_priority = 'Media';
        $this->progress_pct = 0;
    }

    public function updated($field): void
    {
        if (in_array($field, ['project_id','assignee_id','status','priority','type','search'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        // Limpiamos caché antes de recalcular columnas y totales
        $this->columnCache = [];

        $totals = ProjectTask::query()
            ->project($this->project_id)
            ->assignee($this->assignee_id)
            ->status($this->status)
            ->priority($this->priority)
            ->type($this->type)
            ->search($this->search)
            ->selectRaw("status, COUNT(*) as total")
            ->groupBy('status')
            ->pluck('total','status')
            ->all();

        return view('livewire.projects.backlog', [
            'columns' => $this->columns,
            'totals'  => $totals,
        ]);
    }

    public function getColumnItems(string $status)
    {
        if (empty($this->columnCache)) {
            $limit = max(200, count($this->columns) * 200);
            $this->columnCache = $this->baseQuery()
                ->limit($limit)
                ->get()
                ->groupBy('status')
                ->map(fn ($items) => $items->values())
                ->all();
        }

        return $this->columnCache[$status] ?? collect();
    }

    /* Mapas visuales (badges) */
    public function badgeForPriority(string $p): string
    {
        return match ($p) {
            'Crítica' => 'bg-red-600 text-white',
            'Alta'    => 'bg-rose-500 text-white',
            'Media'   => 'bg-amber-500 text-white',
            default   => 'bg-slate-300 text-slate-800',
        };
    }

    public function ringForStatus(string $s): string
    {
        return match ($s) {
            'Pendiente'    => 'ring-slate-300',
            'En Progreso'  => 'ring-sky-400',
            'En pruebas'   => 'ring-indigo-400',
            'Retrasada'    => 'ring-amber-500',
            'Cancelada'    => 'ring-rose-500',
            'Completada'   => 'ring-emerald-500',
            default        => 'ring-slate-300',
        };
    }
}

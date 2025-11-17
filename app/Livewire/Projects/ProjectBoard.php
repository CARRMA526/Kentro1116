<?php
// app/Livewire/Projects/ProjectBoard.php

namespace App\Livewire\Projects;

use App\Models\User;
use App\Models\project\Project;
use App\Models\project\ProjectMilestone;
use App\Models\project\ProjectTask;
use App\Services\TaskDependencyChecker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Js;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ProjectBoard extends Component
{
    public int $projectId;
    public Project $project;
    public bool $canManage = false;

    // Etapa
    public bool $stageModal = false;
    public ?int $editingStageId = null;
    public ?string $stage_title = null;
    public ?string $stage_description = null;
    public ?string $stage_start_date = null;
    public ?string $stage_due_date = null;
    public ?int $stage_weight_pct = 0;

    // Tarea
    public bool $taskModal = false;
    public bool $taskEditModal = false;
    public ?int $editingTaskId = null;
    public ?int $task_milestone_id = null;
    public ?string $task_title = null;
    public ?string $task_description = null;
    public ?string $task_start_date = null;
    public ?string $task_due_date = null;
    public ?int $task_duration_days = null;
    public array $task_assignee_ids = [];
    public array $task_predecessor_ids = [];
    public ?int $task_progress_pct = 0;
    public ?string $task_status = 'Pendiente';
    public ?string $task_priority = 'Media';
    public ?string $task_type = 'task';

    // catálogos
    public array $statusOptions = [];
    public array $priorityOptions = [];
    public array $typeOptions = [];
    public $users;
    public $predecessorOptions;

    // fallback payloads para el frontend si no se puede emitir evento directo
    public array $pendingClientEvents = [];

    public function mount(int $projectId): void
    {
        $this->projectId = (int) $projectId;
        $this->project   = Project::query()->with(['owner:id,name'])->findOrFail($this->projectId);

        $u = Auth::user();
        $this->canManage = ($u && method_exists($u,'hasRole') && $u->hasRole('root'))
                        || ($u && $u->id === (int) $this->project->owner_id);

        $this->statusOptions   = ProjectTask::STATUSES;
        $this->priorityOptions = ProjectTask::PRIORITIES;
        $this->typeOptions     = ProjectTask::TYPES;

        $this->users = User::query()->select('id','name')->orderBy('name')->get()->toArray();
    }

    /* ===== helper de emisión cliente (browser) ===== */
    /**
     * Emitir evento al cliente de forma robusta.
     * Intenta usar Livewire emit (garantiza entrega después de update DOM),
     * luego otros mecanismos como dispatch/dispatchBrowserEvent y, como fallback, almacenar.
     */
    protected function sendClientEvent(string $name, array $payload = []): void
    {
        try {
            // Si la instancia de Livewire tiene emit (Livewire standard), úsalo primero.
            if (method_exists($this, 'emit')) {
                // emit garantiza que los listeners registrados con Livewire.on(...) los reciban
                // después de que Livewire haya procesado la respuesta y actualizado el DOM.
                $this->emit($name, $payload);
                return;
            }

            // Si estamos en Livewire v3 con js() helper, disparar directamente al browser
            if (method_exists($this, 'js')) {
                $eventName = Js::from($name);
                $eventPayload = Js::from($payload);
                $this->js("window.dispatchEvent(new CustomEvent({$eventName}, { detail: {$eventPayload} }))");
                return;
            }

            // dispatch (Livewire v3) si existe
            if (method_exists($this, 'dispatch')) {
                $this->dispatch($name, $payload);
                return;
            }

            // dispatchBrowserEvent (Livewire v2) como siguiente opción
            if (method_exists($this, 'dispatchBrowserEvent')) {
                $this->dispatchBrowserEvent($name, $payload);
                return;
            }

            // fallback: almacenar evento para imprimirlo en el render y que el cliente lo lea
            $this->pendingClientEvents[] = ['name' => $name, 'payload' => $payload];
        } catch (\Throwable $e) {
            // en caso de error, almacenar para reintentar desde el cliente
            $this->pendingClientEvents[] = ['name' => $name, 'payload' => $payload];
        }
    }

    /* ===== reglas ===== */
    private function stageRules(): array
    {
        return [
            'stage_title' => [
                'required','string','max:255',
                Rule::unique('project_milestones','title')
                    ->where(fn($q)=>$q->where('project_id',$this->projectId))
                    ->ignore($this->editingStageId),
            ],
            'stage_description' => ['nullable','string'],
            'stage_start_date'  => ['nullable','date'],
            'stage_due_date'    => ['nullable','date','after_or_equal:stage_start_date'],
            'stage_weight_pct'  => ['required','integer','min:0','max:100'],
        ];
    }

    private function taskRules(): array
    {
        return [
            'task_milestone_id'   => ['required','integer',
                Rule::exists('project_milestones','id')->where('project_id',$this->projectId)
            ],
            'task_title'          => ['required','string','max:255'],
            'task_description'    => ['nullable','string'],
            'task_start_date'     => ['nullable','date'],
            'task_due_date'       => ['nullable','date','after_or_equal:task_start_date'],
            'task_duration_days'  => ['nullable','integer','min:0','max:365'],
            'task_assignee_ids'   => ['nullable','array'],
            'task_assignee_ids.*' => ['integer','exists:users,id'],
            'task_predecessor_ids' => ['nullable','array'],
            'task_predecessor_ids.*' => ['integer', Rule::exists('project_tasks','id')->where('project_id',$this->projectId)],
            'task_progress_pct'   => ['nullable','integer','min:0','max:100'],
            'task_status'         => ['required', Rule::in(ProjectTask::STATUSES)],
            'task_priority'       => ['required', Rule::in(ProjectTask::PRIORITIES)],
            'task_type'           => ['required', Rule::in(ProjectTask::TYPES)],
        ];
    }

    public function messages(): array
    {
        return [
            'stage_title.required' => 'El título es obligatorio.',
            'stage_title.unique'   => 'Ya existe una etapa con ese título.',
            'stage_due_date.after_or_equal' => 'Vence debe ser >= Inicio.',
            'stage_weight_pct.required' => 'El peso es obligatorio.',

            'task_milestone_id.required' => 'Selecciona una etapa.',
            'task_title.required'        => 'El nombre de la tarea es obligatorio.',
            'task_due_date.after_or_equal'=> 'Vence debe ser >= Inicio.',
            'task_status.in'   => 'Estado inválido.',
            'task_priority.in' => 'Prioridad inválida.',
            'task_type.in'     => 'Tipo inválido.',
        ];
    }

    /* ===== navegación ===== */
    public function back()
    {
        if (RouteFacade::has('projects.index')) return redirect()->route('projects.index');
        return redirect()->to(url()->previous() ?: '/');
    }

    /* ===== etapas ===== */
    public function openStageModal(?int $stageId = null): void
    {
        $this->resetValidation();
        $this->resetStageForm();

        if ($stageId) {
            $m = ProjectMilestone::query()
                ->where('project_id',$this->projectId)
                ->findOrFail($stageId);

            $this->editingStageId    = $m->id;
            $this->stage_title       = $m->title;
            $this->stage_description = $m->description;
            $this->stage_start_date  = $m->start_date?->format('Y-m-d');
            $this->stage_due_date    = $m->due_date?->format('Y-m-d');
            $this->stage_weight_pct  = (int)($m->weight_pct ?? 0);
        }

        $this->stageModal = true;
    }

    public function saveStage(): void
    {
        abort_unless($this->canManage, 403);

        $this->validate($this->stageRules(), $this->messages());

        $payload = [
            'project_id'  => $this->projectId,
            'title'       => trim((string)$this->stage_title),
            'description' => $this->stage_description ? trim($this->stage_description) : null,
            'start_date'  => $this->stage_start_date ?: null,
            'due_date'    => $this->stage_due_date ?: null,
            'weight_pct'  => (int) $this->stage_weight_pct,
        ];

        if ($this->editingStageId) {
            ProjectMilestone::query()
                ->where('project_id',$this->projectId)
                ->whereKey($this->editingStageId)
                ->update($payload);
        } else {
            ProjectMilestone::create($payload);
        }

        $this->stageModal = false;
        $this->dispatch('$refresh');
    }

    public function deleteStage(int $stageId): void
    {
        abort_unless($this->canManage, 403);

        DB::transaction(function () use ($stageId) {
            $m = ProjectMilestone::query()
                ->where('project_id',$this->projectId)
                ->findOrFail($stageId);

            // Obtener todas las tareas de la etapa
            $tasks = ProjectTask::query()->where('milestone_id', $m->id)->get();

            foreach ($tasks as $task) {
                // Detach responsables (si existe la relación)
                try {
                    if (method_exists($task, 'assignees')) {
                        $task->assignees()->detach();
                    } else {
                        DB::table('project_task_assignees')->where('project_task_id', $task->id)->delete();
                    }
                } catch (\Throwable $e) {
                    // continuar pero registrar/log si es necesario
                }

                // Eliminar registros de predecesoras donde la tarea aparece como dependiente o como predecesora
                DB::table('project_task_predecessors')
                    ->where('project_task_id', $task->id)
                    ->orWhere('predecessor_task_id', $task->id)
                    ->delete();

                // Borrar la tarea permanentemente si usa SoftDeletes; si no, usar delete()
                if (in_array('Illuminate\\Database\\Eloquent\\SoftDeletes', class_uses_recursive(get_class($task)))) {
                    $task->forceDelete();
                } else {
                    $task->delete();
                }
            }

            // Finalmente borrar la etapa
            $m->delete();
        });

        $this->dispatch('$refresh');
    }

    private function resetStageForm(): void
    {
        $this->editingStageId = null;
        $this->stage_title = null;
        $this->stage_description = null;
        $this->stage_start_date = null;
        $this->stage_due_date = null;
        $this->stage_weight_pct = 0;
    }

    /* ===== tareas ===== */

    public function openTaskModal(int $milestoneId, ?int $taskId = null): void
    {
        abort_unless($this->canManage, 403);

        $this->resetValidation();
        $this->resetTaskForm();

        $this->task_milestone_id = $milestoneId;

        $this->predecessorOptions = ProjectTask::query()
            ->where('project_id', $this->projectId)
            ->when($taskId, fn($q) => $q->where('id', '!=', $taskId))
            ->orderBy('title')
            ->get(['id','title']);

        $eventName = 'project-modal-data';

        if ($taskId) {
            $this->editingTaskId = $taskId;

            $t = ProjectTask::query()
                ->with(['assignees:id,name','predecessors:id'])
                ->where('project_id',$this->projectId)
                ->findOrFail($taskId);

            $this->task_title           = $t->title;
            $this->task_description     = $t->description;
            $this->task_start_date      = $t->start_date?->format('Y-m-d');
            $this->task_due_date        = $t->due_date?->format('Y-m-d');
            $this->task_duration_days   = $t->duration_days;
            $this->task_assignee_ids    = $t->assignees->pluck('id')->map(fn($i)=>(int)$i)->toArray();
            $this->task_predecessor_ids = $t->predecessors->pluck('id')->map(fn($i)=>(int)$i)->toArray();
            $this->task_progress_pct    = (int)($t->progress_pct ?? 0);
            $this->task_status          = $t->status ?: 'Pendiente';
            $this->task_priority        = $t->priority ?: 'Media';
            $this->task_type            = $t->type ?: 'task';

            $this->taskEditModal = true;
            $eventName = 'project-edit-modal-data';
        } else {
            $this->taskModal = true;
        }

        $assigneeIds = collect($this->task_assignee_ids ?? [])->map(fn($id)=>(int)$id)->filter(fn($id)=>$id>0)->values()->all();
        $predecessorIds = collect($this->task_predecessor_ids ?? [])->map(fn($id)=>(int)$id)->filter(fn($id)=>$id>0)->values()->all();

        $predecessorOptionsPayload = $this->predecessorOptions
            ->map(fn($r) => ['id' => $r->id, 'label' => $r->title])
            ->values()
            ->all();

        // Usar emit para que los listeners Livewire.on(...) lo reciban cuando el DOM ya esté actualizado.
        $this->sendClientEvent($eventName, [
            'userOptions' => $this->users, // [{id, name}]
            'predecessorOptions' => $predecessorOptionsPayload,
            'selectedAssigneeIds' => $assigneeIds,
            'selectedPredecessorIds' => $predecessorIds,
        ]);
    }

    public function saveTask(): void
    {
        abort_unless($this->canManage, 403);

        $this->validate($this->taskRules(), $this->messages());

        // Verificar que los predecessors no incluyan self y que no creen ciclos
        $due = $this->task_due_date;
        if (!$due && $this->task_start_date && $this->task_duration_days !== null) {
            $due = \Illuminate\Support\Carbon::parse($this->task_start_date)
                    ->addDays((int)$this->task_duration_days)
                    ->format('Y-m-d');
        }

        $preds = $this->task_predecessor_ids ?? [];
        $base = [
            'project_id'        => $this->projectId,
            'milestone_id'      => $this->task_milestone_id,
            'title'             => trim((string)$this->task_title),
            'description'       => $this->task_description ? trim($this->task_description) : null,
            'status'            => $this->task_status ?: 'Pendiente',
            'priority'          => $this->task_priority ?: 'Media',
            'type'              => $this->task_type ?: 'task',
            'reporter_id'       => Auth::id(),
            'start_date'        => $this->task_start_date ?: null,
            'duration_days'     => $this->task_duration_days,
            'due_date'          => $due ?: null,
            'progress_pct'      => (int) ($this->task_progress_pct ?? 0),
            'ready_for_calendar'=> true,
        ];

        if ($this->editingTaskId) {
            $task = ProjectTask::query()
                ->where('project_id',$this->projectId)
                ->whereKey($this->editingTaskId)
                ->firstOrFail();

            $task->update($base);

            if (TaskDependencyChecker::wouldCreateCycle($task->id, $preds)) {
                $this->addError('task_predecessor_ids', 'La selección de predecesoras genera un ciclo. Corrige la selección.');
                return;
            }

            $task->syncAssignees($this->task_assignee_ids ?? []);
            $task->syncPredecessors($preds);

            $this->sendClientEvent('project-task-updated', [
                'id' => $task->id,
                'title' => $task->title,
                'milestone_id' => $task->milestone_id,
            ]);
        } else {
            $base['sequence'] = (int) ProjectTask::query()
                ->where('milestone_id',$this->task_milestone_id)
                ->max('sequence') + 1;

            $task = ProjectTask::create($base);

            if (TaskDependencyChecker::wouldCreateCycle($task->id, $preds)) {
                $task->delete();
                $this->addError('task_predecessor_ids', 'La selección de predecesoras genera un ciclo. Corrige la selección.');
                return;
            }

            $task->syncAssignees($this->task_assignee_ids ?? []);
            $task->syncPredecessors($preds);

            $this->sendClientEvent('project-task-created', [
                'id' => $task->id,
                'title' => $task->title,
                'milestone_id' => $task->milestone_id,
            ]);
        }

        $this->resetTaskForm();
        $this->dispatch('$refresh');
    }

    public function deleteTask(int $taskId): void
    {
        abort_unless($this->canManage, 403);

        ProjectTask::query()
            ->where('project_id',$this->projectId)
            ->whereKey($taskId)
            ->delete();

        $this->dispatch('$refresh');
    }

    private function resetTaskForm(): void
    {
        $this->editingTaskId = null;
        $this->taskModal = false;
        $this->taskEditModal = false;
        $this->task_milestone_id = null;
        $this->task_title = null;
        $this->task_description = null;
        $this->task_start_date = null;
        $this->task_due_date = null;
        $this->task_duration_days = null;
        $this->task_assignee_ids = [];
        $this->task_predecessor_ids = [];
        $this->task_progress_pct = 0;
        $this->task_status = 'Pendiente';
        $this->task_priority = 'Media';
        $this->task_type = 'task';
        $this->predecessorOptions = collect();
    }

    /* ===== render ===== */

    public function render()
    {
        // Si hay pendingClientEvents (fallback), los pasamos al cliente en el render y luego limpiamos
        $pending = $this->pendingClientEvents;
        $this->pendingClientEvents = [];

        $stages = ProjectMilestone::query()
            ->where('project_id', $this->projectId)
            ->with(['tasks' => function ($q) {
                $q->select('id','project_id','milestone_id','title','status','priority',
                           'start_date','due_date','progress_pct','sequence')
                  ->with(['assignees:id,name','predecessors:id'])
                  ->orderBy('sequence')->orderBy('id');
            }])
            ->orderBy('start_date')->orderBy('id')
            ->get(['id','project_id','title','description','start_date','due_date','weight_pct']);

        return view('livewire.projects.project-board', [
            'stages' => $stages,
            'pendingClientEvents' => $pending,
        ]);
    }
}
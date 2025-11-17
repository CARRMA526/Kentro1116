<?php

namespace App\Livewire\Projects;

use App\Models\project\Project;
use App\Models\project\ProjectTask;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class TasksBoard extends Component
{
    public string $search = '';
    public ?string $date_from = null;
    public ?string $date_to = null;
    public ?int $project_id = null;

    /** @var array<int,string> */
    public array $myProjectOptions = [];

    /**
     * Mapeo de columnas -> estados
     *
     * - todo   : Pendiente
     * - doing  : En progreso (varios estados operativos)
     * - done   : Completada
     */
    private array $map = [
        'todo'  => ['Pendiente'],
        'doing' => ['En Progreso', 'En pruebas', 'Retrasada', 'Cancelada'],
        'done'  => ['Completada'],
    ];

    public function mount(): void
    {
        $user = Auth::user();

        $this->date_from = now()->subDays(7)->toDateString();
        $this->date_to   = now()->addDays(7)->toDateString();

        if ($user) {
            $this->myProjectOptions = Project::query()
                ->visibleTo($user)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        }
    }

    public function render()
    {
        $query = $this->baseQuery();

        if ($this->project_id) {
            $query->where('project_id', $this->project_id);
        }

        if (filled($this->search)) {
            $search = mb_strtolower($this->search);
            $query->where(function (Builder $q) use ($search) {
                $q->whereRaw('LOWER(title) like ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(description) like ?', ["%{$search}%"]);
            });
        }

        $query = $this->applyDateFilter($query, $this->date_from, $this->date_to);

        $tasks = $query
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $columns = [
            'todo'  => $tasks->filter(fn ($t) => $this->statusBelongsToColumn($t->status, 'todo'))->values(),
            'doing' => $tasks->filter(fn ($t) => $this->statusBelongsToColumn($t->status, 'doing'))->values(),
            'done'  => $tasks->filter(fn ($t) => $this->statusBelongsToColumn($t->status, 'done'))->values(),
        ];

        return view('livewire.projects.tasks-board', [
            'columns' => $columns,
        ]);
    }

    /**
     * Botón "Aplicar" de los filtros con wire:model.defer.
     */
    public function applyFilters(): void
    {
        $this->dispatch('$refresh');
    }

    /**
     * Botón "Limpiar" filtros.
     */
    public function resetFilters(): void
    {
        $this->reset('search', 'project_id');
        $this->date_from = now()->subDays(7)->toDateString();
        $this->date_to   = now()->addDays(7)->toDateString();

        $this->dispatch('$refresh');
    }

    /**
     * Mover una tarea a una columna (drag & drop).
     */
    public function moveTo(string $column, int $taskId): void
    {
        if (! array_key_exists($column, $this->map)) {
            return;
        }

        /** @var ProjectTask $task */
        $task = $this->baseQuery()->findOrFail($taskId);

        $newStatus = $this->map[$column][0];

        $updates = [
            'status' => $newStatus,
            'sort'   => $this->nextSortForColumn($column),
        ];

        if ($column === 'done') {
            $updates['progress_pct'] = 100;
        } elseif ($column === 'todo') {
            $updates['progress_pct'] = 0;
        }

        $shouldUpdate =
            $task->status !== $newStatus ||
            (array_key_exists('progress_pct', $updates) && (int) $task->progress_pct !== (int) ($updates['progress_pct'] ?? $task->progress_pct));

        if ($shouldUpdate) {
            $task->update($updates);
        }

        $this->dispatch('$refresh');
    }

    public function updateStatus(int $taskId, string $status): void
    {
        $allowed = ['En Progreso', 'En pruebas', 'Retrasada', 'Cancelada'];
        if (! in_array($status, $allowed, true)) {
            return;
        }

        /** @var ProjectTask $task */
        $task = $this->baseQuery()->findOrFail($taskId);

        if ($task->status !== $status) {
            $task->update(['status' => $status]);
        }

        $this->dispatch('$refresh');
    }

    public function updateProgress(int $taskId, int $pct): void
    {
        $pct = max(0, min(100, $pct));

        /** @var ProjectTask $task */
        $task = $this->baseQuery()->findOrFail($taskId);

        if ((int) $task->progress_pct !== $pct) {
            $task->update(['progress_pct' => $pct]);
        }

        $this->dispatch('$refresh');
    }

    /**
     * Agrega una línea a la descripción con la firma del usuario.
     */
    public function addDescriptionNote(int $taskId, string $note): void
    {
        $note = trim($note);
        if ($note === '') {
            return;
        }

        /** @var ProjectTask $task */
        $task = $this->baseQuery()->findOrFail($taskId);

        $prefix = Auth::user()->name ?? 'Usuario';
        $stamp  = now()->format('Y-m-d H:i');
        $line   = "{$prefix} ({$stamp}): {$note}";

        $desc = trim((string) ($task->description ?? ''));
        $desc = $desc === '' ? $line : ($desc . "\n" . $line);

        $task->update(['description' => $desc]);

        $this->dispatch('$refresh');
        $this->dispatch('notify', title: 'Descripción actualizada');
    }

    /**
     * Builder base con todos los filtros de visibilidad y eager loading necesarios.
     */
    private function baseQuery(): Builder
    {
        $query = ProjectTask::query()
            ->with(['project:id,name', 'assignees:id,name']);

        return $this->applyUserVisibility($query);
    }

    /**
     * Limita el query a las tareas donde el usuario autenticado aparece como responsable
     * y a proyectos donde realmente tiene visibilidad.
     */
    private function applyUserVisibility(Builder $query): Builder
    {
        $user   = Auth::user();
        $userId = $user?->id;

        if (! $userId) {
            return $query->whereRaw('1 = 0');
        }

        $query->whereHas('assignees', fn (Builder $q) => $q->where('users.id', $userId));

        if (! ($user && method_exists($user, 'hasRole') && $user->hasRole('root'))) {
            $query->whereHas('project', function (Builder $q) use ($userId) {
                $q->where(function (Builder $inner) use ($userId) {
                    $inner->where('owner_id', $userId)
                        ->orWhere('project_lead_id', $userId)
                        ->orWhereHas('members', fn (Builder $member) => $member->where('user_id', $userId));
                });
            });
        }

        return $query;
    }

    private function applyDateFilter(Builder $query, ?string $from, ?string $to): Builder
    {
        $from = $this->normalizeDate($from);
        $to   = $this->normalizeDate($to);

        if ($from && $to) {
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            $query->whereBetween('created_at', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ]);
        } elseif ($from) {
            $query->where('created_at', '>=', Carbon::parse($from)->startOfDay());
        } elseif ($to) {
            $query->where('created_at', '<=', Carbon::parse($to)->endOfDay());
        }

        return $query;
    }

    private function normalizeDate(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function statusBelongsToColumn(?string $status, string $column): bool
    {
        return $status !== null && in_array($status, $this->map[$column] ?? [], true);
    }

    private function nextSortForColumn(string $column): int
    {
        $statuses = $this->map[$column] ?? [];
        if (empty($statuses)) {
            return 1;
        }

        $max = (clone $this->baseQuery())
            ->whereIn('status', $statuses)
            ->max('sort');

        return ((int) $max) + 1;
    }
}

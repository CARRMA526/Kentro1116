<?php

namespace App\Livewire\Projects;

use App\Models\project\Task;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class MyTasksBoard extends Component
{
    /** ------- Filtros ------- */
    public string $search = '';
    public ?string $date_from = null;
    public ?string $date_to = null;

    /** ------- Modal / Form ------- */
    public bool $modalOpen = false;
    public ?int $editingId = null;

    public string $title = '';
    public ?string $description = null;
    public ?string $date = null;      // Y-m-d
    public ?string $due_date = null;  // Y-m-d | null
    public string $status = 'todo';   // todo | doing | done

    /** columnas -> estados reales (kanban) */
    private array $map = [
        'todo'  => ['todo'],
        'doing' => ['doing'],
        'done'  => ['done'],
    ];

    /** ------- Ciclo ------- */
    public function mount(): void
    {
        $this->date_from = Task::defaultFrom();
        $this->date_to   = Task::defaultTo();

        $this->resetForm();
    }

    public function render()
    {
        $query = $this->baseQuery()
            ->search($this->search);

        $query = $this->applyDateFilter($query, $this->date_from, $this->date_to);

        $tasks = $query
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $columns = [
            'todo'  => $tasks->filter(fn ($t) => $this->statusBelongsToColumn($t->status, 'todo'))->values(),
            'doing' => $tasks->filter(fn ($t) => $this->statusBelongsToColumn($t->status, 'doing'))->values(),
            'done'  => $tasks->filter(fn ($t) => $this->statusBelongsToColumn($t->status, 'done'))->values(),
        ];

        return view('livewire.projects.my-tasks-board', [
            'columns' => $columns,
        ]);
    }

    /** ------- Validación ------- */
    protected function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'date'        => ['required', 'date'],
            'due_date'    => ['nullable', 'date', 'after_or_equal:date'],
            'status'      => ['required', Rule::in(['todo', 'doing', 'done'])],
        ];
    }

    protected function messages(): array
    {
        return [
            'title.required'           => 'El título es obligatorio.',
            'date.required'            => 'La fecha es obligatoria.',
            'due_date.after_or_equal'  => 'La fecha de vencimiento debe ser igual o posterior a la fecha.',
        ];
    }

    /** ------- Filtros (con wire:model.defer) ------- */
    public function applyFilters(): void
    {
        // El click sincroniza los valores diferidos; sólo forzamos un refresh
        $this->dispatch('$refresh');
    }

    public function resetFilters(): void
    {
        $this->reset('search');
        $this->date_from = Task::defaultFrom();
        $this->date_to   = Task::defaultTo();

        $this->dispatch('$refresh');
    }

    /** ------- Drag & Drop ------- */
    public function moveTo(string $column, int $taskId): void
    {
        if (! array_key_exists($column, $this->map)) {
            return;
        }

        /** @var Task $task */
        $task = $this->baseQuery()
            ->findOrFail($taskId);

        $currentColumn = $this->statusKeyFromValue($task->status);

        if ($currentColumn === $column) {
            return;
        }

        $task->update([
            'status'   => $this->statusPrimaryValueForKey($column),
            'position' => $this->nextPositionForColumn($column),
        ]);

        $this->dispatch('$refresh');
    }

    /** ------- Nota rápida en descripción ------- */
    public function addDescriptionNote(int $taskId, string $note): void
    {
        $note = trim($note);
        if ($note === '') return;

        /** @var Task $task */
        $task = $this->baseQuery()
            ->findOrFail($taskId);

        $prefix = Auth::user()->name ?? 'Usuario';
        $stamp  = now()->format('Y-m-d H:i');
        $line   = "{$prefix} ({$stamp}): {$note}";

        $desc = trim((string) ($task->description ?? ''));
        $desc = $desc === '' ? $line : ($desc . "\n" . $line);

        $task->update(['description' => $desc]);

        $this->dispatch('$refresh');
        $this->dispatch('notify', title: 'Descripción actualizada');
    }

    /** ------- Modal: abrir/editar/guardar/eliminar ------- */
    public function openCreate(): void
    {
        $this->resetForm();
        $this->modalOpen = true;
    }

    public function openEdit(int $id): void
    {
        /** @var Task $task */
        $task = $this->baseQuery()
            ->findOrFail($id);

        $this->editingId   = $task->id;
        $this->title       = $task->title;
        $this->description = $task->description;
        $this->date        = optional($task->date)->format('Y-m-d');
        $this->due_date    = optional($task->due_date)->format('Y-m-d');
        $this->status      = $this->statusKeyFromValue($task->status);
        $this->modalOpen   = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        // Normaliza fechas (por si vienen vacías o con formato inesperado)
        $data['date'] = $this->date
            ? Carbon::parse($this->date)->toDateString()
            : now()->toDateString();

        $data['due_date'] = $this->due_date
            ? Carbon::parse($this->due_date)->toDateString()
            : null;

        $statusKey   = $data['status'];
        $statusValue = $this->resolveStatusValueForKey($statusKey);

        if ($this->editingId) {
            /** @var Task $task */
            $task = $this->baseQuery()
                ->findOrFail($this->editingId);

            $payload = [
                'title'       => $data['title'],
                'description' => $data['description'] ?? null,
                'date'        => $data['date'],
                'due_date'    => $data['due_date'],
                'status'      => $statusValue,
            ];

            if ($task->status !== $statusValue) {
                $payload['position'] = $this->nextPositionForColumn($statusKey);
            }

            $task->update($payload);
        } else {
            $position = $this->nextPositionForColumn($statusKey);

            Task::create([
                'title'       => $data['title'],
                'description' => $data['description'] ?? null,
                'date'        => $data['date'],
                'due_date'    => $data['due_date'],
                'status'      => $statusValue,
                'position'    => $position,
            ]);
        }

        // Cerrar modal y refrescar
        $this->modalOpen = false;
        $this->resetForm();
        $this->dispatch('$refresh');
        $this->dispatch('notify', title: 'Tarea guardada');
    }

    public function delete(int $id): void
    {
        $task = $this->baseQuery()
            ->findOrFail($id);

        $task->delete();

        // Si estábamos editando esa misma, cerramos y limpiamos
        if ($this->editingId === $id) {
            $this->modalOpen = false;
            $this->resetForm();
        }

        $this->dispatch('$refresh');
        $this->dispatch('notify', title: 'Tarea eliminada');
    }

    /** ------- Util ------- */
    private function resetForm(): void
    {
        $this->editingId   = null;
        $this->title       = '';
        $this->description = null;
        $this->date        = now()->toDateString();
        $this->due_date    = null;
        $this->status      = 'todo';
        // NO tocar $this->modalOpen aquí
    }

    /**
     * Devuelve un builder de tareas personales del usuario autenticado.
     */
    private function baseQuery(): Builder
    {
        if (! Auth::check()) {
            return Task::query()->whereRaw('1 = 0');
        }

        return Task::query();
    }

    private function applyDateFilter(Builder $query, ?string $from, ?string $to): Builder
    {
        $from = $this->normalizeDate($from);
        $to   = $this->normalizeDate($to);

        if ($from && $to) {
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }

            $query->whereBetween('date', [$from, $to]);
        } elseif ($from) {
            $query->whereDate('date', '>=', $from);
        } elseif ($to) {
            $query->whereDate('date', '<=', $to);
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

    private function statusKeyFromValue(?string $status): string
    {
        foreach ($this->map as $key => $values) {
            if ($status !== null && in_array($status, $values, true)) {
                return $key;
            }
        }

        return 'todo';
    }

    private function statusPrimaryValueForKey(string $key): string
    {
        return $this->map[$key][0] ?? 'todo';
    }

    private function resolveStatusValueForKey(string $key): string
    {
        return $this->statusPrimaryValueForKey($key);
    }

    private function nextPositionForColumn(string $column): int
    {
        $statuses = $this->map[$column] ?? [];

        if (empty($statuses)) {
            return 1;
        }

        $max = $this->baseQuery()
            ->whereIn('status', $statuses)
            ->max('position');

        return ((int) $max) + 1;
    }
}

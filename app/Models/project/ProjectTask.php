<?php

namespace App\Models\project;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ProjectTask extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUSES = ['Pendiente','En Progreso','En pruebas','Retrasada','Cancelada','Completada'];
    public const PRIORITIES = ['Baja','Media','Alta','Crítica'];
    public const TYPES = ['task','bug','doc','manual','milestone'];

    protected $fillable = [
        'project_id',
        'milestone_id',
        'title',
        'slug',
        'description',
        'status',
        'priority',
        'type',
        //'assignee_id',   // legacy - ahora usamos pivote
        'reporter_id',
        'start_date',
        'duration_days',
        'due_date',
        'planned_at',
        'completed_at',
        'progress_pct',
        'weight',
        'sort',
        'sequence',
        //'predecessor_id', // legacy - ahora usamos pivote
        'ready_for_calendar',
        'tags',
        'meta',
    ];

    protected $casts = [
        'start_date'         => 'date',
        'due_date'           => 'date',
        'planned_at'         => 'datetime',
        'completed_at'       => 'datetime',
        'progress_pct'       => 'integer',
        'duration_days'      => 'integer',
        'weight'             => 'integer',
        'sort'               => 'integer',
        'sequence'           => 'integer',
        'ready_for_calendar' => 'boolean',
        'tags'               => 'array',
        'meta'               => 'array',
    ];

    /* ================= Relaciones ================= */

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ProjectMilestone::class, 'milestone_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * Relación many-to-many con usuarios que son responsables de esta tarea.
     */
    public function assignees()
    {
        return $this->belongsToMany(User::class, 'project_task_assignees', 'project_task_id', 'user_id')
                    ->withTimestamps();
    }

    /**
     * Relación "predecesoras": tareas de las que esta tarea depende.
     */
    public function predecessors()
    {
        return $this->belongsToMany(
            self::class,
            'project_task_predecessors',
            'project_task_id',
            'predecessor_task_id'
        )->withPivot('type')->withTimestamps();
    }

    /**
     * Relación "sucesoras": tareas que dependen de esta.
     */
    public function successors()
    {
        return $this->belongsToMany(
            self::class,
            'project_task_predecessors',
            'predecessor_task_id',
            'project_task_id'
        )->withPivot('type')->withTimestamps();
    }

    /**
     * Compatibilidad: obtener primer responsable (si alguno existe).
     * Mantengo accesor getPrimaryAssigneeAttribute para que las vistas que usan $t->assignee sigan funcionando.
     */
    public function getPrimaryAssigneeAttribute()
    {
        if ($this->relationLoaded('assignees')) {
            return $this->getRelation('assignees')->first();
        }

        return $this->assignees()->limit(1)->first();
    }

    /**
     * Alias legacy para $task->assignee (retorna el primer responsable).
     */
    public function getAssigneeAttribute()
    {
        return $this->primary_assignee;
    }

    /* ================= Scopes de filtrado ================= */

    public function scopeProject(Builder $q, ?int $projectId): Builder
    {
        return $projectId ? $q->where('project_id', $projectId) : $q;
    }

    public function scopeMilestone(Builder $q, ?int $milestoneId): Builder
    {
        return $milestoneId ? $q->where('milestone_id', $milestoneId) : $q;
    }

    public function scopeAssignee(Builder $q, ?int $userId): Builder
    {
        if (!$userId) return $q;
        return $q->whereHas('assignees', fn($qq) => $qq->where('users.id', $userId));
    }

    public function scopeStatus(Builder $q, ?string $status): Builder
    {
        return $status ? $q->where('status', $status) : $q;
    }

    public function scopePriority(Builder $q, ?string $priority): Builder
    {
        return $priority ? $q->where('priority', $priority) : $q;
    }

    public function scopeType(Builder $q, ?string $type): Builder
    {
        return $type ? $q->where('type', $type) : $q;
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        if (!$term) return $q;
        $t = mb_strtolower($term, 'UTF-8');
        return $q->where(function ($w) use ($t) {
            $w->whereRaw('LOWER(title) LIKE ?', ["%{$t}%"])
              ->orWhereRaw('LOWER(description) LIKE ?', ["%{$t}%"]);
        });
    }

    /* ================= Accessors / Helpers ================= */

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date
            && $this->status !== 'Completada'
            && now()->startOfDay()->gt($this->due_date);
    }

    /**
     * Sincronizar responsables (acepta array de ids).
     * Filtra nulos y strings vacíos.
     */
    public function syncAssignees(array $userIds): void
    {
        $ids = array_values(array_filter($userIds, fn($id) => $id !== null && $id !== '' && is_numeric($id)));
        $this->assignees()->sync($ids);
    }

    /**
     * Sincronizar predecesoras (acepta array de task ids).
     * Evita self-reference y normaliza valores.
     */
    public function syncPredecessors(array $taskIds): void
    {
        $ids = array_values(array_unique(array_filter($taskIds, fn($id) => $id && is_numeric($id) && (int)$id !== (int)$this->id)));
        $this->predecessors()->sync($ids);
    }

    /* ================= Eventos de modelo ================= */

    protected static function booted(): void
    {
        static::saving(function (self $task) {
            // slug automático si viene vacío
            if (empty($task->slug) && !empty($task->title)) {
                $base = Str::slug($task->title);
                $task->slug = $base . '-' . substr(Str::uuid()->toString(), 0, 8);
            }

            // Normalizar status/priority/type a valores esperados
            if (!empty($task->status)) {
                $task->status = trim($task->status);
            }
            if (!empty($task->priority)) {
                $task->priority = trim($task->priority);
            }
            if (!empty($task->type)) {
                $task->type = trim($task->type);
            }

            // Si marcamos 100%, sellar completed_at si no existe
            if ($task->progress_pct === 100 && empty($task->completed_at)) {
                $task->completed_at = now();
                $task->status = 'Completada';
            }
        });
    }
}

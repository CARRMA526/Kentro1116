<?php

namespace App\Models\project;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectTaskAssignee extends Model
{
    protected $table = 'project_task_assignees';

    protected $fillable = [
        'project_task_id',
        'user_id',
    ];

    /**
     * Tarea relacionada
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(ProjectTask::class, 'project_task_id');
    }

    /**
     * Usuario asignado
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public $timestamps = true;
}
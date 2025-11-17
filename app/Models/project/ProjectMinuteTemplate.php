<?php

namespace App\Models\project;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMinuteTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'project_minute_templates';

    protected $fillable = [
        'project_id','name','type','content','conclusions',
        'default_participants','default_agreements',
        'is_public','tags','meta'
    ];

    protected $casts = [
        'default_participants' => 'array', // [{name, role, email}]
        'default_agreements'   => 'array', // [{description, due_days_offset, responsible_role}]
        'is_public'            => 'boolean',
        'tags'                 => 'array',
        'meta'                 => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}

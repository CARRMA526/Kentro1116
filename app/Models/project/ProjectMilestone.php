<?php

namespace App\Models\project;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectMilestone extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id','title','description','start_date', 'due_date','status','weight_pct',
    ];

    protected $casts = [
        'due_date'   => 'date',
        'start_date' => 'date',
        'weight_pct' => 'integer',
    ];

    // Estados según tu migración
    public const STATUSES = ['Pendiente','En Progreso','En pruebas','Retrasada','Completado','Cancelado'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks()
    {
        return $this->hasMany(ProjectTask::class, 'milestone_id')
                    ->orderBy('sequence')->orderBy('id');
    }

    // Helpers útiles
    public function scopeDone($q) { return $q->where('status','Completado'); }
    public function getIsDoneAttribute(): bool { return $this->status === 'Completado'; }
}

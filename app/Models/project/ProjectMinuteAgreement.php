<?php

namespace App\Models\project;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMinuteAgreement extends Model
{
    use HasFactory;

    public const STATUS = ['Pendiente','En curso','Completado','Cancelado'];

    protected $fillable = [
        'project_minute_id','description','responsible_id','due_date','status','evidence'
    ];

    protected $casts = [
        'due_date' => 'date',
        'evidence' => 'array',
    ];

    public function minute(): BelongsTo
    {
        return $this->belongsTo(ProjectMinute::class, 'project_minute_id');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }
}

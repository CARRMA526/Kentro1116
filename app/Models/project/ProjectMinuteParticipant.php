<?php

namespace App\Models\project;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMinuteParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_minute_id','user_id','name','email','role','attendance','signature_path'
    ];

    protected $casts = [
        'attendance' => 'boolean',
    ];

    public function minute(): BelongsTo
    {
        return $this->belongsTo(ProjectMinute::class, 'project_minute_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

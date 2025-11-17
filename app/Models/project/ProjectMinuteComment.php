<?php

namespace App\Models\project;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMinuteComment extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_minute_id','user_id','body'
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

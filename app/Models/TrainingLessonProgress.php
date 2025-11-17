<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingLessonProgress extends Model
{
    protected $table = 'training_lesson_progresses';


    protected $fillable = [
        'training_id','training_lesson_id','user_id',
        'seconds_watched','duration_seconds','last_position_seconds',
        'first_viewed_at','last_viewed_at','completed_at'
    ];

    protected $casts = [
        'first_viewed_at' => 'datetime',
        'last_viewed_at'  => 'datetime',
        'completed_at'    => 'datetime',
    ];

    public function lesson(): BelongsTo { return $this->belongsTo(TrainingLesson::class,'training_lesson_id'); }
    public function training(): BelongsTo { return $this->belongsTo(Training::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}

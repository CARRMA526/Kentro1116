<?php

namespace App\Models\project;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MethodologyOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'question_id','key','label','order','score','next_question_id'
    ];

    public function question()
    {
        return $this->belongsTo(MethodologyQuestion::class, 'question_id');
    }

    public function nextQuestion()
    {
        return $this->belongsTo(MethodologyQuestion::class, 'next_question_id');
    }
}

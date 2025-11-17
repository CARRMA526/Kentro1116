<?php

namespace App\Models\project;

use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MethodologyAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id','question_id','created_by','option_id','option_key',
        'answer_text','answer_number','answer_bool'
    ];

    protected $casts = [
        'answer_bool'   => 'boolean',
        'answer_number' => 'decimal:2',
    ];

    public function project()  { return $this->belongsTo(Project::class); }
    public function question() { return $this->belongsTo(MethodologyQuestion::class); }
    public function option()   { return $this->belongsTo(MethodologyOption::class, 'option_id'); }
    public function author()   { return $this->belongsTo(User::class, 'created_by'); }
}

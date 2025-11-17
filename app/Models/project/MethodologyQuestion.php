<?php

namespace App\Models\project;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MethodologyQuestion extends Model
{
    use HasFactory;

    protected $fillable = ['code','section_code','section_name','text','type','help','order','is_active','logic'];


     protected $casts = [
        'is_active' => 'boolean',
        'logic'     => 'array',
    ];

    public const TYPES = ['boolean','single_4','single_6','text','number'];

     public function options()
    {
        return $this->hasMany(MethodologyOption::class, 'question_id')->orderBy('order')->orderBy('id');
    }
    
    public function answers()  { return $this->hasMany(MethodologyAnswer::class, 'question_id'); }
}

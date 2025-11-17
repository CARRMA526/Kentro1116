<?php

namespace App\Models\project;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProjectType extends Model
{
    use HasFactory;

    protected $fillable = ['key','name','description'];

    public function projects()
    {
        return $this->hasMany(Project::class, 'project_type_id');
    }
}

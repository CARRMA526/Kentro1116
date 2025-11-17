<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncidentStatus extends Model
{
    use HasFactory;

    protected $fillable = ['name','description'];

    // Relación futura: un estado puede tener muchos incidentes
    // public function incidents()
    // {
    //     return $this->hasMany(Incident::class);
    // }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncidentFlow extends Model
{
    use HasFactory;

    protected $fillable = ['name','description'];

    // Futuro: pasos del flujo, relación con estados, etc.
    // public function steps(){ return $this->hasMany(IncidentFlowStep::class); }
}
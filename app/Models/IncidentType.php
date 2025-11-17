<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncidentType extends Model
{
    use HasFactory;

    protected $fillable = ['name','description'];

    // Relación futura: incidents()
    // public function incidents(){ return $this->hasMany(Incident::class); }
}
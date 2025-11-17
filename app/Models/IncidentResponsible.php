<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncidentResponsible extends Model
{
    use HasFactory;

    protected $fillable = ['name','description'];

    // Futuro: incidents()
    // public function incidents(){ return $this->hasMany(Incident::class, 'responsible_id'); }
}
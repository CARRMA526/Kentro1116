<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tool extends Model
{
    /** @use HasFactory<\Database\Factories\ToolFactory> */
    use HasFactory;

    protected $fillable = [ 'name', 'description', 'is_active', 'version' ];

    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_tool')->withTimestamps();
    }

    public function warehouses()
    {
        return $this->belongsToMany(Warehouse::class, 'warehouse_tool')->withTimestamps();
    }

    // Si limitas por usuario
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_tool')->withTimestamps();
    }
}

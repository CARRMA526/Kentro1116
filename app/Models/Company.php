<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    /** @use HasFactory<\Database\Factories\CompanyFactory> */
    use HasFactory;

    protected $fillable = ['name', 'type', 'is_central', 'description'];

    // Usuarios que pertenecen a la empresa
    public function users()
    {
        return $this->hasMany(User::class);
    }

    // Almacenes “propietarios” (si usas owner_company_id en warehouses)
    public function ownedWarehouses()
    {
        return $this->hasMany(Warehouse::class, 'owner_company_id');
    }

    // Almacenes asignados a la empresa (M:M)
    public function warehouses()
    {
        return $this->belongsToMany(Warehouse::class, 'company_warehouse')
                    ->withTimestamps();
    }

    // Herramientas asignadas a la empresa (M:M)
    public function tools()
    {
        return $this->belongsToMany(Tool::class, 'company_tool')
                    ->withTimestamps();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarehouseAccess extends Model
{
    protected $fillable = [
        'name','warehouse_id','environment','url','description','created_by','updated_by'
    ];

    public const ENVIRONMENTS = ['Produccion', 'TEST', 'Desarrollo'];

    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function creator()   { return $this->belongsTo(User::class, 'created_by'); }
    public function updater()   { return $this->belongsTo(User::class, 'updated_by'); }
}

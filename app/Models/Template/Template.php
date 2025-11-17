<?php

namespace App\Models\Template;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    use HasFactory;

    protected $table = 'templates';

    protected $fillable = [
        'code',
        'warehouse_id',
        'name',
        'description',
        'status',
        'version',
        'created_by',
        'modified_by',
        'completeness_percentage',
        'notes',
    ];

    protected $casts = [
        'version' => 'integer',
        'completeness_percentage' => 'float',
        'notes' => 'array',
    ];

    /* =======================
     | Relaciones
     |=======================*/
    public function warehouse()
    {
        // Ajusta el namespace si tu modelo Warehouse está en otra ruta
        return $this->belongsTo(\App\Models\Warehouse::class);
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function modifier()
    {
        return $this->belongsTo(\App\Models\User::class, 'modified_by');
    }

    // Se agregará más adelante:
    // public function modules() { return $this->hasMany(TemplateModule::class); }
    // public function activities() { return $this->morphMany(ActivityLog::class, 'subject'); }

    /* =======================
     | Scopes útiles para dashboard
     |=======================*/
    public function scopeActive($q)      { return $q->where('status', 'active'); }
    public function scopeDraft($q)       { return $q->where('status', 'draft'); }
    public function scopeArchived($q)    { return $q->where('status', 'archived'); }
    public function scopeForWarehouse($q, int $warehouseId)
    {
        return $q->where('warehouse_id', $warehouseId);
    }

    /* =======================
     | Accesor auxiliar
     |=======================*/
    public function getCompletenessPctAttribute(): float
    {
        return (float) ($this->completeness_percentage ?? 0);
    }
}
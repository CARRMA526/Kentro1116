<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportContact extends Model
{
    protected $fillable = [
        'tool_id','level','name','role_title','email','phone','description','created_by','warehouse_id',
    ];

    // Relaciones
    public function tool()    { return $this->belongsTo(Tool::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }

    // Scopes útiles (opcional)
    public function scopeSearch($q, ?string $term)
    {
        if (!$term) return $q;
        $term = trim($term);
        return $q->where(function($qq) use ($term) {
            $qq->where('name', 'ilike', "%{$term}%")
               ->orWhere('role_title', 'ilike', "%{$term}%")
               ->orWhere('email', 'ilike', "%{$term}%")
               ->orWhere('phone', 'ilike', "%{$term}%")
               ->orWhere('description', 'ilike', "%{$term}%");
        });
    }
}

<?php

namespace App\Models\Template;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLogTemplate extends Model
{
    use HasFactory;

    protected $table = 'activity_logs_template';

    protected $fillable = [
        'actor_id',
        'template_id',
        'module_id',
        'accion',
        'details',
    ];

    protected $casts = [
        'details' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relaciones
    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function template()
    {
        return $this->belongsTo(Template::class, 'template_id');
    }

    public function module()
    {
        return $this->belongsTo(TemplateModule::class, 'module_id');
    }

    // Scopes
    public function scopeForTemplate($q, int $templateId)
    {
        return $q->where('template_id', $templateId);
    }

    public function scopeForModule($q, int $moduleId)
    {
        return $q->where('module_id', $moduleId);
    }

    public function scopeWithAction($q, string $accion)
    {
        return $q->where('accion', $accion);
    }

    public function scopeBetween($q, ?string $from, ?string $to)
    {
        if ($from) $q->where('created_at', '>=', $from);
        if ($to)   $q->where('created_at', '<=', $to);
        return $q;
    }

    public function scopeRecent($q)
    {
        return $q->orderByDesc('created_at');
    }
}

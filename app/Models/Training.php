<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Training extends Model
{
    protected $fillable = [
        'title', 'description', 'cover_url', 'visible_roles', 'created_by','slug',
    ];

    protected $casts = [
        'visible_roles' => 'array',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lessons()
{
    return $this->hasMany(TrainingLesson::class)->orderBy('position');
}

public function comments() { return $this->hasMany(\App\Models\TrainingComment::class); }
public function progresses() { return $this->hasMany(\App\Models\TrainingLessonProgress::class); }


    // Scope opcional usado por el index
    public function scopeVisibleTo($q, ?User $user)
    {
        // Si no hay restricción guardada, mostrar
        $q->where(function ($w) use ($user) {
            $w->whereNull('visible_roles')
              ->orWhereJsonLength('visible_roles', 0);

            if ($user) {
                $userRoles = $user->getRoleNames()->all();
                if (!empty($userRoles)) {
                    $w->orWhere(function ($ww) use ($userRoles) {
                        $ww->whereNotNull('visible_roles')
                           ->whereRaw("JSON_OVERLAPS(visible_roles, ?)", [json_encode(array_values($userRoles))]);
                    });
                }
                // opcional: siempre ver lo que yo creé
                $w->orWhere('created_by', $user->id);
            }
        });
    }

     protected static function booted()
    {
        static::creating(function (Training $t) {
            // Si viene vacío, lo generamos
            if (empty($t->slug)) {
                $base = Str::slug(Str::limit($t->title ?? 'curso', 80, ''));
                if ($base === '') {
                    $base = 'curso';
                }

                $slug = $base;
                $i = 1;

                // Garantizar unicidad
                while (static::where('slug', $slug)->exists()) {
                    $i++;
                    $slug = $base.'-'.$i;
                }

                $t->slug = $slug;
            }
        });
    }
}

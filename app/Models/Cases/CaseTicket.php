<?php


namespace App\Models\Cases;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class CaseTicket extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'case_tickets';

    protected $fillable = [
        'code',
        'title',
        'description',
        'external_ticket',
        'warehouse_id',
        'tool_id',
        'priority',
        'status_id',
        'eta',
        'creator_id',
    ];

    protected $casts = [
        'eta' => 'date',
    ];

    // Relaciones
    public function warehouse(): BelongsTo { return $this->belongsTo(\App\Models\Warehouse::class); }
    public function tool(): BelongsTo      { return $this->belongsTo(\App\Models\Tool::class); }
    public function status(): BelongsTo    { return $this->belongsTo(\App\Models\IncidentStatus::class); }
    public function creator(): BelongsTo   { return $this->belongsTo(User::class, 'creator_id'); }
    public function interactions(): HasMany{ return $this->hasMany(CaseInteraction::class, 'case_ticket_id'); }

    // Scopes
    public function scopePriority($q, ?string $p){ return $p ? $q->where('priority',$p) : $q; }
    public function scopeSearch($q, ?string $t){
        if(!$t) return $q;
        $t = mb_strtolower($t,'UTF-8');
        return $q->where(fn($w)=>$w
            ->whereRaw('LOWER(code) LIKE ?',["%{$t}%"])
            ->orWhereRaw('LOWER(title) LIKE ?',["%{$t}%"])
            ->orWhereRaw('LOWER(description) LIKE ?',["%{$t}%"]));
    }

    // Generación automática del código si no viene
    protected static function booted(): void
    {
        static::creating(function(self $m){
            if(empty($m->code)){
                $prefix = 'CASE-'.now()->format('Ym');
                $seq = (int) DB::table('case_tickets')
                    ->where('code','LIKE',"$prefix-%")->count() + 1;
                $m->code = sprintf('%s-%04d', $prefix, $seq);
            }
        });
    }
}

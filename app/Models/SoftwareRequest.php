<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SoftwareRequest extends Model
{
    use HasFactory;

    public const STATUSES = ['nuevo','en_progreso','resuelto','rechazado'];

    protected $fillable = [
        'user_id',
        'body',
        'status',
        'handled_by',
        'handled_at',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
    ];

    // Autor
    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Quien atiende
    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
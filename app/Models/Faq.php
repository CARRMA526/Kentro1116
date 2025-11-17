<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use HasFactory;

    protected $fillable = [
        'question','answer','warehouse_id','incident_flow_id',    
        'question_images','answer_images','is_active','comments',
        'created_by','updated_by', 'document_path',
    ];

    protected $casts = [
        'question_images' => 'array',   
        'answer_images'   => 'array',
        'comments'   => 'array',
        'is_active'       => 'boolean',
    ];

    public function warehouse(){ return $this->belongsTo(Warehouse::class); }
    public function author(){ return $this->belongsTo(User::class, 'created_by'); }
    public function editor(){ return $this->belongsTo(User::class, 'updated_by'); }
    public function process()
    {
        return $this->belongsTo(\App\Models\IncidentFlow::class, 'incident_flow_id');
    }
    
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Test extends Model
{
    // La tabla es singular en tu migración
    protected $table = 'test';

    protected $fillable = [
        'title','description','warehouse_id','tool_id',
        'incident_type_id','incident_priority_id','test_status_id',
        'incident_flow_id','responsible_id','opened_by','closed_by',
        'closed_at','opened_at','files','comments','closed_reason','eta','golive'
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'eta'       => 'datetime',
        'files'     => 'array',
        'comments'  => 'array',
        'golive'    => 'boolean',
    ];

    // Relaciones
    public function testStatus()  { return $this->belongsTo(TestStatus::class, 'test_status_id'); }
    // Alias opcional "status" para reutilizar partes de UI si hiciera falta
    public function status()      { return $this->belongsTo(TestStatus::class, 'test_status_id'); }

    public function priority()    { return $this->belongsTo(IncidentPriority::class, 'incident_priority_id'); }
    public function type()        { return $this->belongsTo(IncidentType::class, 'incident_type_id'); }
    public function flow()        { return $this->belongsTo(IncidentFlow::class, 'incident_flow_id'); }
    public function responsible() { return $this->belongsTo(IncidentResponsible::class, 'responsible_id'); }
    public function tool()        { return $this->belongsTo(Tool::class); }
    public function warehouse()   { return $this->belongsTo(Warehouse::class); }
    public function opener()      { return $this->belongsTo(User::class, 'opened_by'); }
    public function closer()      { return $this->belongsTo(User::class, 'closed_by'); }
}
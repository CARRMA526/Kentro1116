<?php

namespace App\Models\project;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentNode extends Model
{
    use SoftDeletes;

    protected $table = 'document_nodes';

    protected $fillable = [
        'project_id','parent_id','type','name','path',
        'mime','size','checksum','owner_id','created_by','updated_by',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    // ---------------- Relationships
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(DocumentNode::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(DocumentNode::class, 'parent_id');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class, 'node_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ---------------- Helpers
    public function isFolder(): bool
    {
        return $this->type === 'folder';
    }

    public function isFile(): bool
    {
        return $this->type === 'file';
    }

    public function logs() { return $this->hasMany(DocumentActivityLog::class, 'document_node_id'); }


    /**
     * Ruta física completa dentro del disk 'projects'
     * Ej: "project-12/docs/actas/minuta.pdf"
     */
    public function diskPath(): string
    {
        $prefix = 'project-' . $this->project_id;
        return trim($prefix . '/' . ltrim($this->path, '/'), '/');
    }

    // ---------------- Scopes
    public function scopeProject($q, int $projectId)
    {
        return $q->where('project_id', $projectId);
    }

    public function scopeInFolder($q, ?int $parentId)
    {
        return $q->where('parent_id', $parentId);
    }

    public function scopeFolders($q)
    {
        return $q->where('type', 'folder');
    }

    public function scopeFiles($q)
    {
        return $q->where('type', 'file');
    }
}

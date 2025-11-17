<?php

namespace App\Models\project;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DocumentActivityLog extends Model
{
    protected $fillable = [
        'project_id','user_id','document_node_id',
        'action','path','old_path','meta','ip','user_agent',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    // ---- Constantes de acción
    public const FILE_UPLOADED   = 'file_uploaded';
    public const FILE_DOWNLOADED = 'file_downloaded';
    public const FILE_DELETED    = 'file_deleted';
    public const FOLDER_CREATED  = 'folder_created';
    public const FOLDER_DELETED  = 'folder_deleted';
    public const RENAMED         = 'renamed';
    public const MOVED           = 'moved';
    public const RESTORED        = 'restored';

    // ---- Relaciones
    public function project() { return $this->belongsTo(Project::class); }
    public function user()    { return $this->belongsTo(User::class); }
    public function node()    { return $this->belongsTo(DocumentNode::class, 'document_node_id'); }

    // ---- Helpers
    public static function record(
        Project $project,
        ?User $user,
        string $action,
        string $path,
        array $meta = [],
        ?DocumentNode $node = null,
        ?string $oldPath = null
    ): self {
        return static::create([
            'project_id'       => $project->id,
            'user_id'          => $user?->id,
            'document_node_id' => $node?->id,
            'action'           => $action,
            'path'             => $path,
            'old_path'         => $oldPath,
            'meta'             => $meta ?: null,
            'ip'               => request()->ip(),
            'user_agent'       => request()->userAgent(),
        ]);
    }

    public static function fullPathFor(Project $project, ?string $relativePath): string
    {
        // Prefijo legible con el slug del proyecto
        $prefix = $project->slug ?: ('project-'.$project->id);
        return $relativePath ? "{$prefix}/{$relativePath}" : $prefix;
    }
}

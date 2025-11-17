<?php

namespace App\Livewire\Projects;

use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

use App\Models\project\Project;
use App\Models\project\DocumentNode;
use App\Models\project\DocumentActivityLog;
use Throwable;

class DocumentsIndex extends Component
{
    public Project $project;

    use WithFileUploads;
    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile[] */
    public array $uploads = [];

    // Carpeta actual vía query string: /projects/{slug}/docs?node=123
    #[Url(history: true)]
    public ?int $node = null;

    public array $breadcrumbs = [];

    // Renombrar
    public ?int $renameId = null;
    public string $renameName = '';

    // Eliminar
    public ?int $confirmDeleteId = null;
    public ?string $confirmDeleteName = null;

    // Crear carpeta
    public string $newFolderName = '';

    public function mount(Project $project): void
    {
        $this->project = $project;
        $this->sanitizeNode();
        $this->buildBreadcrumbs();
    }

    public function updatedNode(): void
    {
        $this->sanitizeNode();
        $this->buildBreadcrumbs();
    }

    public function render()
    {
        $items = DocumentNode::query()
            ->with('creator:id,name') // para "subido por ..."
            ->where('project_id', $this->project->id)
            ->where('parent_id', $this->node) // null = raíz
            ->orderByRaw("case when type = 'folder' then 0 else 1 end")
            ->orderBy('name')
            ->get();

        return view('livewire.projects.documents-index', compact('items'));
    }

    // ================== Acciones ==================

    public function confirmUpload(): void
    {
        $this->validate([
            'uploads.*' => 'file|max:102400', // 100MB por archivo (ajusta)
        ]);

        $parent     = $this->currentFolder();
        $parentPath = $parent?->path ? $parent->path : '';
        $diskPrefix = 'project-'.$this->project->id.'/';

        foreach ($this->uploads as $file) {
            $original = $file->getClientOriginalName();
            $safeName = $this->uniqueNameInFolder($original, 'file');
            $relPath  = trim(($parentPath ? $parentPath.'/' : '').$safeName, '/');

            $createdNode = null;

            DB::transaction(function () use ($file, $diskPrefix, $relPath, $safeName, &$createdNode) {
                // 1) FS
                Storage::disk('projects')->put($diskPrefix.$relPath, file_get_contents($file->getRealPath()));
                // 2) BD
                $createdNode = DocumentNode::create([
                    'project_id' => $this->project->id,
                    'parent_id'  => $this->node,
                    'type'       => 'file',
                    'name'       => $safeName,
                    'path'       => $relPath,
                    'mime'       => $file->getMimeType(),
                    'size'       => $file->getSize(),
                    'checksum'   => hash_file('sha256', $file->getRealPath()),
                    'owner_id'   => Auth::id(),
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);
            });

            // 3) LOG
            $logPath = DocumentActivityLog::fullPathFor($this->project, $relPath);
            DocumentActivityLog::record(
                $this->project,
                auth()->user(),
                DocumentActivityLog::FILE_UPLOADED,
                $logPath,
                [
                    'name' => $safeName,
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType(),
                ],
                $createdNode
            );
        }

        $this->reset('uploads');
        $this->dispatch('toast', type:'success', message:'Archivo(s) subido(s).');
    }

    public function createFolder(): void
    {
        $this->validate([
            'newFolderName' => ['required','string','max:255','not_in:.,..'],
        ]);

        $name = $this->uniqueNameInFolder(trim($this->newFolderName), 'folder');

        $parent     = $this->currentFolder();
        $parentPath = $parent?->path ? $parent->path : '';
        $relPath    = trim(($parentPath ? $parentPath.'/' : '') . $name, '/');
        $diskPrefix = 'project-'.$this->project->id.'/';

        DB::transaction(function () use ($diskPrefix, $relPath, $name) {
            // FS
            Storage::disk('projects')->makeDirectory($diskPrefix.$relPath);
            // BD
            DocumentNode::create([
                'project_id' => $this->project->id,
                'parent_id'  => $this->node,
                'type'       => 'folder',
                'name'       => $name,
                'path'       => $relPath,
                'owner_id'   => Auth::id(),
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
        });

        // LOG
        $logPath = DocumentActivityLog::fullPathFor($this->project, $relPath);
        DocumentActivityLog::record(
            $this->project,
            auth()->user(),
            DocumentActivityLog::FOLDER_CREATED,
            $logPath,
            ['name' => $name],
            null
        );

        $this->newFolderName = '';
        $this->buildBreadcrumbs();
        $this->dispatch('toast', type:'success', message:'Carpeta creada.');
    }

    // --- RENOMBRAR ---
    protected function findNode(int $id): DocumentNode
    {
        return DocumentNode::where('project_id', $this->project->id)
            ->where('id', $id)
            ->firstOrFail();
    }

    public function startRename(int $id): void
    {
        $n = $this->findNode($id);
        $this->renameId = $n->id;
        $this->renameName = $n->name;
    }

    public function confirmRename(): void
    {
        if (!$this->renameId) return;

        $node = $this->findNode($this->renameId);

        $this->validate([
            'renameName' => ['required','string','max:255','not_in:.,..'],
        ]);

        // Sólo permitimos renombrar carpetas vacías en esta etapa
        if ($node->type === 'folder') {
            $hasChildren = DocumentNode::where('project_id', $this->project->id)
                ->where('parent_id', $node->id)
                ->exists();
            if ($hasChildren) {
                $this->dispatch('toast', type:'warning', message:'La carpeta no está vacía.');
                return;
            }
        }

        $newName = $this->uniqueNameInFolder($this->renameName, $node->type, $node->id);

        // paths
        $oldRelPath = $node->path; // antes del update
        $parentPath = optional($node->parent)->path ?: '';
        $newRelPath = trim(($parentPath ? $parentPath.'/' : '').$newName, '/');
        $oldDisk = 'project-'.$this->project->id.'/'.$oldRelPath;
        $newDisk = 'project-'.$this->project->id.'/'.$newRelPath;

        DB::transaction(function () use ($node, $oldDisk, $newDisk, $newName, $newRelPath) {
            if ($node->type === 'file') {
                Storage::disk('projects')->move($oldDisk, $newDisk);
            } else {
                Storage::disk('projects')->makeDirectory($newDisk);
                Storage::disk('projects')->deleteDirectory($oldDisk);
            }
            $node->update([
                'name' => $newName,
                'path' => $newRelPath,
                'updated_by' => Auth::id(),
            ]);
        });

        // LOG
        $oldFull = DocumentActivityLog::fullPathFor($this->project, $oldRelPath);
        $newFull = DocumentActivityLog::fullPathFor($this->project, $newRelPath);
        DocumentActivityLog::record(
            $this->project,
            auth()->user(),
            DocumentActivityLog::RENAMED,
            $newFull,
            ['old_name' => $node->getOriginal('name') ?: basename($oldRelPath), 'new_name' => $newName],
            $node,
            $oldFull
        );

        $this->renameId = null;
        $this->renameName = '';
        $this->dispatch('toast', type:'success', message:'Nombre actualizado.');
    }

    // --- ELIMINAR ---
    public function askDelete(int $id): void
    {
        $n = $this->findNode($id);
        $this->confirmDeleteId = $n->id;
        $this->confirmDeleteName = $n->name;
    }

    public function deleteConfirmed(): void
{
    if (!$this->confirmDeleteId) return;

    try {
        DB::transaction(function () {
            // Reobtiene y bloquea
            $node = DocumentNode::where('project_id', $this->project->id)
                ->where('id', $this->confirmDeleteId)
                ->lockForUpdate()
                ->firstOrFail();

            // Bloqueo por hijos en BD (misma seguridad de siempre)
            if ($node->type === 'folder' &&
                DocumentNode::where('project_id', $this->project->id)
                    ->where('parent_id', $node->id)
                    ->exists()) {
                throw new \RuntimeException('La carpeta no está vacía (tiene elementos registrados).');
            }

            $diskPath = 'project-'.$this->project->id.'/'.$node->path;

            // Si es carpeta, verifica también el FS (archivos ocultos, restos, etc.)
            if ($node->type === 'folder' && !$this->folderFsIsEmpty($diskPath)) {
                throw new \RuntimeException('La carpeta no está vacía en el sistema de archivos (puede contener archivos ocultos).');
            }

            // Guardar datos para el log antes de borrar
            $fullPathForLog = DocumentActivityLog::fullPathFor($this->project, $node->path);
            $logMeta = ['name' => $node->name, 'type' => $node->type];
            $action = $node->type === 'file'
                ? DocumentActivityLog::FILE_DELETED
                : DocumentActivityLog::FOLDER_DELETED;

            // Guardamos el parent antes de eliminar (por si era la carpeta actual)
            $currentFolderId = $this->node;
            $deletedId       = $node->id;
            $parentId        = $node->parent_id;

            // FS
            if ($node->type === 'file') {
                Storage::disk('projects')->delete($diskPath);
            } else {
                // A esta altura está vacía; ahora sí la borramos
                Storage::disk('projects')->deleteDirectory($diskPath);
            }

            // BD
            $node->delete();

            // LOG
            DocumentActivityLog::record(
                $this->project,
                auth()->user(),
                $action,
                $fullPathForLog,
                $logMeta,
                null
            );

            // Si acabas de borrar la carpeta en la que estás parado, sube al padre
            if ($currentFolderId === $deletedId) {
                $this->node = $parentId ?: null;
                $this->buildBreadcrumbs();
            }
        });

        $this->confirmDeleteId = null;
        $this->confirmDeleteName = null;
        $this->dispatch('toast', type:'success', message:'Eliminado.');

    } catch (\Throwable $e) {
        $this->dispatch('toast', type:'warning', message:$e->getMessage() ?: 'No se pudo eliminar.');
    }
}


    // ================== Helpers ==================

    protected function sanitizeNode(): void
    {
        if ($this->node) {
            $exists = DocumentNode::where('project_id', $this->project->id)
                ->where('id', $this->node)
                ->exists();
            if (!$exists) $this->node = null;
        }
    }

    protected function currentFolder(): ?DocumentNode
    {
        return $this->node
            ? DocumentNode::where('project_id', $this->project->id)->find($this->node)
            : null;
    }

    protected function buildBreadcrumbs(): void
    {
        $this->breadcrumbs = [];
        if (!$this->node) return;

        $stack  = [];
        $cursor = $this->currentFolder();
        while ($cursor) {
            $stack[] = ['id' => $cursor->id, 'name' => $cursor->name];
            $cursor  = $cursor->parent; // requiere relación parent() en el modelo
        }
        $this->breadcrumbs = array_reverse($stack);
    }

    protected function uniqueNameInFolder(string $baseName, string $type, ?int $ignoreId = null): string
    {
        $name = trim($baseName);

        if ($type === 'file') {
            $ext  = pathinfo($name, PATHINFO_EXTENSION);
            $pure = $ext ? pathinfo($name, PATHINFO_FILENAME) : $name;
            $ext  = $ext ? '.'.$ext : '';
            $candidate = $pure; $i = 1;
            while ($this->existsName($candidate.$ext, $ignoreId)) {
                $i++; $candidate = $pure." ($i)";
            }
            return $candidate.$ext;
        }

        // folder
        $candidate = $name; $i = 1;
        while ($this->existsName($candidate, $ignoreId)) {
            $i++; $candidate = $name." ($i)";
        }
        return $candidate;
    }

    protected function folderFsIsEmpty(string $diskPath): bool
{
    // Lista recursiva de archivos y subdirectorios
    $files = Storage::disk('projects')->allFiles($diskPath);
    $dirs  = Storage::disk('projects')->allDirectories($diskPath);
    return count($files) === 0 && count($dirs) === 0;
}

    protected function existsName(string $name, ?int $ignoreId = null): bool
    {
        return DocumentNode::where('project_id', $this->project->id)
            ->where('parent_id', $this->node)
            ->where('name', $name)
            ->when($ignoreId, fn($q) => $q->where('id','!=',$ignoreId))
            ->exists();
    }

    // Tamaño legible
    public function humanSize(int $bytes): string
    {
        $u = ['B','KB','MB','GB','TB']; $i=0;
        while ($bytes >= 1024 && $i < count($u)-1) { $bytes/=1024; $i++; }
        return round($bytes,2).' '.$u[$i];
    }
}

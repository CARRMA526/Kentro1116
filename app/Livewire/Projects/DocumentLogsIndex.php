<?php

namespace App\Livewire\Projects;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\project\DocumentActivityLog;
use App\Models\project\Project;
use App\Models\User;

class DocumentLogsIndex extends Component
{
    use WithPagination;

    public ?int $project_id = null;
    public ?string $action = null;
    public ?int $user_id = null;
    public string $search = '';

    public function render()
    {
        $actions = [
            DocumentActivityLog::FILE_UPLOADED,
            DocumentActivityLog::FILE_DOWNLOADED,
            DocumentActivityLog::FILE_DELETED,
            DocumentActivityLog::FOLDER_CREATED,
            DocumentActivityLog::FOLDER_DELETED,
            DocumentActivityLog::RENAMED,
            DocumentActivityLog::MOVED,
            DocumentActivityLog::RESTORED,
        ];

        $logs = DocumentActivityLog::query()
            ->with(['user:id,name','project:id,name,slug'])
            ->when($this->project_id, fn($q)=>$q->where('project_id',$this->project_id))
            ->when($this->user_id, fn($q)=>$q->where('user_id',$this->user_id))
            ->when($this->action, fn($q)=>$q->where('action',$this->action))
            ->when($this->search !== '', function ($q) {
                $s = mb_strtolower($this->search,'UTF-8');
                $q->whereRaw('LOWER(path) like ?', ["%{$s}%"]);
            })
            ->orderByDesc('id')
            ->paginate(50);

        return view('livewire.projects.document-logs-index', [
            'logs'    => $logs,
            'actions' => $actions,
            'projects'=> Project::select('id','name')->orderBy('name')->get(),
            'users'   => User::select('id','name')->orderBy('name')->get(),
        ]);
    }
}

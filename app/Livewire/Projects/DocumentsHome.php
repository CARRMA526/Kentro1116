<?php

namespace App\Livewire\Projects;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use App\Models\project\Project;
use Illuminate\Support\Facades\Schema; 


class DocumentsHome extends Component
{
    use WithPagination;

    public string $search = '';

  

public function render()
{
    $user = Auth::user();

    $projects = Project::query()
    ->select('id','slug','name','code','status') // <-- agrega slug
    ->visibleTo($user)
    ->when($this->search !== '', function ($w) {
        $s = mb_strtolower($this->search, 'UTF-8');
        $w->whereRaw('LOWER(name) LIKE ?', ["%{$s}%"])
          ->orWhereRaw('LOWER(code) LIKE ?', ["%{$s}%"]);
    })
    ->orderBy('name')
    ->paginate(18);

    return view('livewire.projects.documents-home', compact('projects'));
}

    public function open(string $projectKey)
{
    $project = \App\Models\project\Project::query()
        ->select('id','slug')
        ->where('slug', $projectKey)
        ->firstOrFail();

    return redirect()->route('projects.docs', ['project' => $project->slug]);
}
}

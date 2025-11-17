<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\project\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectBoardController extends Controller
{
    /**
     * Mostrar el tablero del proyecto.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $projectId
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function show(Request $request, int $projectId)
    {
        // 1) Validar que venga un id (route requiere {projectId} así que siempre estará presente,
        //    pero comprobamos existencia en BD).
        $project = Project::find($projectId);

        if (! $project) {
            // Proyecto no encontrado -> redirigir al índice
            return redirect()->route('projects.index')
                ->with('error', 'Proyecto no encontrado.');
        }

        // 2) Validar permisos: usuario con rol 'root' o owner del proyecto
        $user = Auth::user();

        $isRoot = method_exists($user, 'hasRole') && $user->hasRole('root');
        $isOwner = $project->owner_id === $user->id;

        $authorized = $isRoot || $isOwner;

        // Renderizamos la misma vista, pero con un flag para mostrar o no Livewire
        return view('projects.board', [
            'project' => $project,
            'authorized' => $authorized,
        ]);
    }
}
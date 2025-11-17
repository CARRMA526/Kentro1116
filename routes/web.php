<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PlatformNotificationController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WarehouseController;
use App\Http\Controllers\Admin\IncidentStatusController;
use App\Http\Controllers\Admin\IncidentPriorityController;
use App\Http\Controllers\Admin\IncidentTypeController;
use App\Http\Controllers\Admin\IncidentResponsibleController;
use App\Http\Controllers\Admin\IncidentFlowController;
use App\Http\Controllers\Admin\ToolController;
use App\Http\Controllers\Admin\IncidentController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\TestStatusController;
use App\Livewire\Training\Index;
use App\Livewire\Training\Create;
use App\Livewire\Training\Edit as TrainingEdit;
use App\Livewire\Training\Player;
use App\Models\Training;
use App\Livewire\Projects\Index as ProjectsIndex;
use App\Livewire\Notifications\Rules;
use App\Livewire\Notifications\Templates;
use App\Livewire\Notifications\Outbox;
use App\Livewire\Projects\MyTasksBoard;
use App\Livewire\Kpi\ProjectsKpi;
use App\Livewire\Projects\TasksBoard;
use App\Livewire\Projects\ProjectsGantt;
use App\Livewire\Admin\UserOnboard;
use Illuminate\Http\Request;
use App\Livewire\Projects\CalendarIndex;
use App\Models\project\CalendarEvent;
use Illuminate\Support\Carbon;
use App\Livewire\Projects\Backlog;
use App\Livewire\Projects\Actas\MinutesIndex;
use App\Livewire\Projects\Actas\MinutesCreate;
use App\Livewire\Projects\Actas\MinutesShow;
use App\Livewire\Projects\Actas\MinutesEdit;
use App\Livewire\Root\Kpis;
use App\Livewire\Projects\DocumentsHome;
use App\Livewire\Projects\DocumentsIndex;
use App\Models\project\Project;
use App\Models\project\DocumentNode;
use Illuminate\Support\Facades\Storage;
use App\Livewire\Projects\DocumentLogsIndex;
use App\Livewire\Projects\ProjectBoard;
use App\Http\Controllers\Cases\InteractionController;
use App\Http\Controllers\Cases\InteractionFileController;

Route::bind('project', function ($value) {
    return Project::where('slug', $value)->firstOrFail();
});


Route::get('/', function () {
    return view('welcome');
})->name('welcome');

// pagina inicial solo valida sistema de seguridad ys sesiones 
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
});


// Paginas para el rol mas bajo =  operador 
// Por ende los demas roles tienen acceso
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    'role:proyectos_ti|proyectos|consultor_externo|operador|key_user|root',
])->group(function () {
    // Ruta de inicio
    
    Route::post('/notifications', [PlatformNotificationController::class,'store'])
        ->name('notifications.store')->middleware(['auth', 'verified', 'role:root']);
    Route::delete('/notifications/{notification}', [PlatformNotificationController::class,'destroy'])
        ->name('notifications.destroy')->middleware(['auth', 'verified', 'role:root']);

    //  ruta de registro de incidentes
    Route::resource('incidents', IncidentController::class)->only(['index','store','update','destroy']);
    // ruta de registro de pruebas
    Route::view('/tests', 'admin.tests.index')->name('admin.tests.index');
    // kpi incidentes
    Route::view('/kpi/incidentes', 'admin.kpis.incidents')->name('kpi.incidents');
    // kpi pruebas
    Route::view('/kpi-pruebas', 'kpi.tests.index')->name('kpi.tests.index');
    // preguntas frecuentes
    Route::view('/faqs', 'admin.faqs.index')->name('faqs.index');
    // solicitudes nuevas al software
    Route::view('/software-requests', 'admin.software-requests.index')->name('software-requests.index');
    // chat 
    Route::get('/chat', function () { return view('admin.chat.index'); })->name('chat.index');
    // contactos para soporte 
    Route::view('/contactos-soporte', 'support.contacts.index')->name('support.contacts.index');
    // cursos
    Route::get('/trainings', Index::class)->name('trainings.index');
    Route::get('/trainings/create', Create::class)->name('trainings.create');
    Route::get('/trainings/{training}/edit', TrainingEdit::class)->name('trainings.edit');
    // vista de reproductor
    Route::get('/trainings/{training:slug}', Player::class)->name('trainings.play');

    // dar de alta usuarios 
    Route::get('/users/onboard', UserOnboard::class)->name('users.onboard');

    Route::view('/accesos-almacenes', 'admin.warehouse-accesses.index')->name('warehouse-accesses.index');
  
    
}); 

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    'role:root|proyectos|proyectos_ti', // acceso solo root
])->group(function () {

    

    Route::get('/notificaciones/reglas', Rules::class)->name('notifications.rules');
    Route::get('/notificaciones/plantillas', Templates::class)->name('notifications.templates');
    Route::get('/notificaciones/outbox', Outbox::class)->name('notifications.outbox');

    // Maestros explicitos para el root
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::put('users/{user}/roles', [UserController::class, 'updateRoles'])->name('users.updateRoles');
    Route::resource('roles', RoleController::class)->only(['index','store','update','destroy']);
    Route::resource('permissions', PermissionController::class)->only(['index','store','update','destroy']);
    Route::resource('companies', CompanyController::class)->only(['index','store','update','destroy']);
    Route::resource('warehouses', WarehouseController::class)->only(['index','store','update','destroy']);
    Route::resource('inc-states', IncidentStatusController::class)->only(['index','store','update','destroy']);
    Route::resource('test-statuses', TestStatusController::class)->only(['index','store','update','destroy']);
    Route::resource('inc-priorities', IncidentPriorityController::class)->only(['index','store','update','destroy']);
    Route::resource('inc-types', IncidentTypeController::class)->only(['index','store','update','destroy']);
    Route::resource('inc-assignees', IncidentResponsibleController::class)->only(['index','store','update','destroy']);
    Route::resource('inc-flows', IncidentFlowController::class)->only(['index','store','update','destroy']);
    Route::resource('tools', ToolController::class)->only(['index','store','update','destroy']);

    // Rutas de proyectos 
    Route::prefix('projects')->name('projects.')->group(function () {

        //Terminadas 
        //Route::get('/tasks',       Board::class)->name('tasks');
        // construcción
        Route::get('/', ProjectsIndex::class)->name('index');
        Route::get('/tasks', MyTasksBoard::class)->name('projects.tasks');
        Route::get('/tasks-board', TasksBoard::class)->name('project-tasks');
        Route::get('/kpi/proyectos', ProjectsKpi::class)->name('kpi.projects');
        Route::get('/gantt', ProjectsGantt::class)->name('projects.gantt');
        // a futuro

        // calendario
        Route::get('/calendar', CalendarIndex::class)->name('calendar');

// Feed de eventos para FullCalendar
Route::get('/calendar/events', function (Request $r) {
    try {
        $start = Carbon::parse($r->query('start')); // ej: 2025-10-13T00:00:00Z
        $end   = Carbon::parse($r->query('end'));

        $events = CalendarEvent::query()
            ->inRange($start, $end)
            ->forProject($r->integer('project_id'))
            ->forAssignee($r->integer('assignee_id'))
            ->withStatus($r->input('status'))
            ->ofType($r->input('type'))
            ->get()
            ->map(function (CalendarEvent $e) {
                return [
                    'id'      => $e->id,
                    'title'   => $e->title,
                    'start'   => optional($e->start_at)->toIso8601String(),
                    'end'     => optional($e->end_at)->toIso8601String(),
                    'allDay'  => (bool)$e->all_day,
                    'color'   => $e->color,
                    'extendedProps' => [
                        'status'       => $e->status,
                        'priority'     => $e->priority,
                        'project_id'   => $e->project_id,
                        'assignee_id'  => $e->assignee_id,
                        'source'       => $e->source,
                        'task_id'      => $e->task_id,
                        'milestone_id' => $e->milestone_id,
                    ],
                ];
            });

        return response()->json($events);
    } catch (\Throwable $e) {
      
        return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
    }
})->name('calendar.events');

// Actualizar fechas al arrastrar/redimensionar
Route::put('/calendar/events/{event}', function (Request $r, CalendarEvent $event) {
    $data = $r->validate([
        'start_at' => ['required','date'],
        'end_at'   => ['nullable','date'],
    ]);
    $event->update($data);
    return response()->noContent();
})->name('calendar.events.update');
        
        // Backlog global (todos los proyectos, con filtro por select)
Route::get('/backlog', Backlog::class)->name('backlog.index');

// Backlog por proyecto específico (opcional)
Route::get('/{project}/backlog', Backlog::class)->whereNumber('project')->name('backlog');


Route::prefix('actas')->name('actas.')->group(function () {
        // Estáticas primero
        Route::get('/', MinutesIndex::class)->name('index');            // projects.actas.index
        Route::get('/crear', MinutesCreate::class)->name('create');     // projects.actas.create

        // Con parámetro numérico
        Route::get('/{minute}', MinutesShow::class)->whereNumber('minute')->name('show');         // projects.actas.show
        Route::get('/{minute}/editar', MinutesEdit::class)->whereNumber('minute')->name('edit');  // projects.actas.edit
    });


  Route::get('/docs', DocumentsHome::class)->name('docs.index');
  Route::get('/{project:slug}/docs', DocumentsIndex::class)->name('docs');

  Route::get('/{project:slug}/docs/download/{node}', function (Project $project, DocumentNode $node) {
    // Garantiza que el archivo pertenezca al proyecto
    abort_unless($node->project_id === $project->id && $node->type === 'file', 404);

    $diskPath = 'project-'.$project->id.'/'.$node->path;
    return Storage::disk('projects')->download($diskPath, $node->name);
})->name('docs.download');

  Route::get('/projects/documents/logs', DocumentLogsIndex::class)->name('document.logs');  

    }); 
 Route::get('/root/kpis', Kpis::class)->name('root.kpis');
    
Route::get('/projects/{projectId}/board', ProjectBoard::class)
        ->name('projects.board');


        // soporte 

    Route::prefix('cases')->name('cases.')->group(function () {
    // listado + panel lateral
    Route::get('/', fn () => view('cases.index'))->name('index');

    // detalle de un caso por código (muestra sidebar + historial)
    Route::get('{code}', fn (string $code) => view('cases.show', compact('code')))
        ->where('code', '[A-Za-z0-9\-]+')
        ->name('show');

 

});

    Route::prefix('templates')->name('templates.')->group(function () {
        Route::get('/', fn () => view('templates.index'))->name('index');        // Template
        Route::get('/modules', fn () => view('templates.modules'))->name('modules'); // Módulos
        Route::get('/diff', fn () => view('templates.diff'))->name('diff');         // Diferencias
        Route::get('/audit', fn () => view('templates.audit'))->name('audit');     // Auditoría
    });

});


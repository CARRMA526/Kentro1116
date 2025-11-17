<?php

namespace App\Livewire\Projects;

use App\Models\project\Project;
use App\Models\project\ProjectType;
use App\Models\project\ProjectMember;
use App\Models\project\MethodologyQuestion;
use App\Models\project\MethodologyAnswer;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class Index extends Component
{
    use WithPagination;

    public ?array $toast = null;

    // -------- Listado
    public string $search = '';
    public int $perPage = 12;
    public ?string $filter_status = null;
    public ?string $filter_priority = null;
    public ?int $filter_type_id = null;

    // -------- Modal y tabs
    public bool $modalOpen = false;
    public bool $viewOpen  = false;
    public string $tab = 'proyecto'; // proyecto | equipo | metodologia

    // -------- Form Proyecto (crear/editar)
    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    public ?int $project_type_id = null;
    public ?int $project_lead_id = null;
    public string $priority = 'Baja';
    public ?string $starts_at = null;
    public ?string $ends_at   = null;
    public int $complexity_pct = 0;
    public string $team_experience = 'Ninguna';
    public string $uncertainty_level   = 'Ninguna';
    public string $complexity_level    = 'Ninguna';
    public string $regulatory_pressure = 'Ninguna';
    public string $integration_pressure= 'Ninguna';

    // -------- Equipo
    public array $teamRows = []; // [{user_id:int|null, role:string}]
    public array $memberRoles = [
        'Observador','Director de Proyecto','Key User','Redes','Product Owner','Patrocinador','Gerente de Logística',
        'Analista de Negocio','Analista de Procesos Logísticos','Arquitecto de Software','Lider de proyectos',
        'Operación logística','Lider de proyectos externo','Consultor','Especialista en Integraciones',
        'Consultor externo','Lider TI','Infraestructura','Cyberseguridad','Impresoras','Responsable de Calidad'
    ];

    // -------- Metodología
    public array $questions = [];     // para pintar (todas, con options/logic)
    public array $answers   = [];     // [question_id => mixed]
    public array $visibleQuestionIds = [];   // ids visibles en orden (ruta activa)
    public ?int $methodologyStartId = null;  // id de la primera pregunta

    // -------- Catálogos
    public array $types = [];
    public array $users = [];
    public string $status = '';

    // Filtros / enums
    public array $statusOptions   = ['Creado','Planificado','En Progreso','En Pausa','Cerrado','Cancelado'];
    public array $priorityOptions = ['Baja','Media','Alta','Crítica'];
    public array $levelOptions    = ['Ninguna','Baja','Media','Alta','Crítica'];
    public array $experienceOptions = ['Ninguna','Baja','Media','Alta','Experto'];

    protected $queryString = [
        'search'         => ['except' => ''],
        'perPage'        => ['except' => 12],
        'filter_status'  => ['except' => null],
        'filter_priority'=> ['except' => null],
        'filter_type_id' => ['except' => null],
        'page'           => ['except' => 1],
    ];

    public function mount(): void
    {
        $this->types = ProjectType::orderBy('name')->get(['id','name'])->toArray();
        $this->users = User::orderBy('name')->get(['id','name'])->toArray();
    }

    // -------- Validación Proyecto
    public function rules(): array
    {
        return [
            'name'                => ['required','string','max:190'],
            'description'         => ['nullable','string'],
            'project_type_id'     => ['nullable','exists:project_types,id'],
            'project_lead_id'     => ['nullable','exists:users,id'],
            'priority'            => ['required', Rule::in($this->priorityOptions)],
            'starts_at'           => ['nullable','date'],
            'ends_at'             => ['nullable','date','after_or_equal:starts_at'],
            'complexity_pct'      => ['required','integer','min:0','max:100'],
            'team_experience'     => ['required', Rule::in($this->experienceOptions)],
            'uncertainty_level'   => ['required', Rule::in($this->levelOptions)],
            'complexity_level'    => ['required', Rule::in($this->levelOptions)],
            'regulatory_pressure' => ['required', Rule::in($this->levelOptions)],
            'integration_pressure'=> ['required', Rule::in($this->levelOptions)],
            'status' => $this->editingId ? ['required', Rule::in($this->editableStatusOptions)] : ['nullable'],
        ];
    }

    public function updatingSearch(){ $this->resetPage(); }
    public function updatingPerPage(){ $this->resetPage(); }
    public function updatedFilterStatus(){ $this->resetPage(); }
    public function updatedFilterPriority(){ $this->resetPage(); }
    public function updatedFilterTypeId(){ $this->resetPage(); }

    public function getRowsProperty()
    {
        $rows = Project::query()
            ->active()
            ->cardList()
            ->when($this->filter_status,   fn($q,$v)=>$q->where('status',$v))
            ->when($this->filter_priority, fn($q,$v)=>$q->where('priority',$v))
            ->when($this->filter_type_id,  fn($q,$v)=>$q->where('project_type_id',$v))
            ->search($this->search)
            ->latest('created_at')
            ->paginate($this->perPage);

        $rows->getCollection()->transform(function (Project $p) {
            $v = $p->progress_pct ?? $p->tasks_avg_progress_pct;

            if ($v === null) {
                $p->progress_pct = 0;
                return $p;
            }

            $v = (float) $v;
            if ($v <= 1.0) {
                $v = $v * 100.0;
            }

            $p->progress_pct = (int) max(0, min(100, round($v)));

            return $p;
        });

        return $rows;
    }

    // -------- Abrir modal (nuevo/editar)
    public function openCreate(): void
    {
        $this->resetForm();
        $this->status = 'Creado';
        $this->loadMethodology();
        $this->modalOpen = true;
        $this->tab = 'proyecto';
    }

    public function getEditableStatusOptionsProperty(): array
    {
        // opciones disponibles SOLO en edición
        return ['Planificado','En Progreso','En Pausa','Cerrado','Cancelado'];
    }

    public function openEdit(int $id): void
    {
        $p = Project::with(['members'])->findOrFail($id);

        $isRoot = auth()->user()?->hasRole('root'); // adapta según tu auth
        if (in_array($p->status, ['Cerrado','Cancelado'], true) && !$isRoot) {
            $this->pushToast('warning', 'El proyecto está '.$p->status.' y no se puede editar.');
            return;
        }

        $this->editingId          = $p->id;
        $this->name               = $p->name;
        $this->description        = (string) ($p->description ?? '');
        $this->status             = in_array($p->status, $this->editableStatusOptions, true) ? $p->status : 'Planificado';
        $this->project_type_id    = $p->project_type_id;
        $this->project_lead_id    = $p->project_lead_id;
        $this->priority           = $p->priority ?? 'Baja';
        $this->starts_at          = optional($p->starts_at)->format('Y-m-d');
        $this->ends_at            = optional($p->ends_at)->format('Y-m-d');
        $this->complexity_pct     = (int) $p->complexity_pct;
        $this->team_experience    = $p->team_experience ?: 'Ninguna';
        $this->uncertainty_level  = $p->uncertainty_level ?: 'Ninguna';
        $this->complexity_level   = $p->complexity_level  ?: 'Ninguna';
        $this->regulatory_pressure= $p->regulatory_pressure ?: 'Ninguna';
        $this->integration_pressure= $p->integration_pressure ?: 'Ninguna';

        // Equipo actual
        $this->teamRows = $p->members->map(fn($m)=>[
            'user_id' => $m->user_id,
            'role'    => $m->role,
        ])->values()->all();

        // Metodología
        $this->loadMethodology($p->id);

        $this->modalOpen = true;
        $this->tab = 'proyecto';
    }

    // -------- Guardar Proyecto
    public function save(): void
    {
        $data = $this->validate();

        $leadId = $data['project_lead_id'] ?? Auth::id();

        if ($this->editingId) {
            // edición
            $data['status'] = $this->status ?: 'Planificado';
            $data['project_lead_id'] = $leadId; // por si lo cambian
            Project::findOrFail($this->editingId)->update($data);
            $project = Project::findOrFail($this->editingId);
        } else {
            // creación
            $data['status'] = 'Creado';
            $data['owner_id'] = Auth::id();
            $data['project_lead_id'] = $leadId;
            $project = Project::create($data);
            $this->editingId = $project->id;
        }

        $project->fill([
            'name'                 => $data['name'],
            'description'          => $data['description'] ?? null,
            'project_type_id'      => $data['project_type_id'] ?? null,
            'project_lead_id'      => $leadId,
            'status'               => $data['status'],
            'priority'             => $data['priority'],
            'starts_at'            => $data['starts_at'] ?? null,
            'ends_at'              => $data['ends_at'] ?? null,
            'complexity_pct'       => (int) $data['complexity_pct'],
            'team_experience'      => $data['team_experience'],
            'uncertainty_level'    => $data['uncertainty_level'],
            'complexity_level'     => $data['complexity_level'],
            'regulatory_pressure'  => $data['regulatory_pressure'],
            'integration_pressure' => $data['integration_pressure'],
        ])->save();

        ProjectMember::updateOrCreate(
            ['project_id'=>$project->id,'user_id'=>$project->owner_id],
            ['role'=>'Lider de proyectos']
        );
        ProjectMember::updateOrCreate(
            ['project_id'=>$project->id,'user_id'=>$project->project_lead_id],
            ['role'=>'Director de Proyecto']
        );

        $this->pushToast('success', 'Proyecto guardado.');
        $this->tab = 'equipo';
    }

    // -------- Equipo
    public function addTeamRow(): void
    {
        $this->teamRows[] = ['user_id'=>null, 'role'=>'Observador'];
    }

    public function removeTeamRow(int $i): void
    {
        unset($this->teamRows[$i]);
        $this->teamRows = array_values($this->teamRows);
    }

    public function saveTeam(): void
    {
        if (!$this->editingId) {
            $this->pushToast('warning', 'Guarda el proyecto primero.');
            return;
        }

        $this->resetValidation();
        $hasErrors = false;
        $idsByRow  = [];

        // Validación por fila
        foreach ($this->teamRows as $i => $row) {
            $uid = (int)($row['user_id'] ?? 0);
            if ($uid <= 0) {
                $this->addError("teamRows.$i.user_id", 'Selecciona un usuario de la lista.');
                $hasErrors = true;
            } else {
                $idsByRow[$i] = $uid;
            }
        }

        if (!empty($idsByRow)) {
            $existing = User::whereIn('id', array_values($idsByRow))->pluck('id')->all();
            $existingSet = array_flip($existing);
            foreach ($idsByRow as $i => $uid) {
                if (!isset($existingSet[$uid])) {
                    $this->addError("teamRows.$i.user_id", 'El usuario seleccionado no existe.');
                    $hasErrors = true;
                }
            }
        }

        $counts = array_count_values(array_values($idsByRow));
        $duplicatedIds = array_keys(array_filter($counts, fn($c) => $c > 1));
        if (!empty($duplicatedIds)) {
            foreach ($idsByRow as $i => $uid) {
                if (in_array($uid, $duplicatedIds, true)) {
                    $this->addError("teamRows.$i.user_id", 'Usuario duplicado en el equipo.');
                    $hasErrors = true;
                }
            }
        }

        if ($hasErrors) {
            $this->addError('teamRows', 'Corrige los campos marcados en el equipo.');
            $this->pushToast('error', 'Corrige los campos marcados en el equipo.');
            $this->tab = 'equipo';
            return;
        }

        // Guardar / sincronizar
        foreach ($this->teamRows as $row) {
            $uid = (int)($row['user_id'] ?? 0);
            if ($uid <= 0) continue;
            ProjectMember::updateOrCreate(
                ['project_id' => $this->editingId, 'user_id' => $uid],
                ['role' => $row['role'] ?: 'Observador']
            );
        }

        $keepIds = array_values($idsByRow);
        $project = Project::find($this->editingId);
        ProjectMember::where('project_id', $this->editingId)
            ->whereNotIn('user_id', array_merge($keepIds, [$project->owner_id, $project->project_lead_id]))
            ->delete();

        $this->pushToast('success', 'Equipo actualizado.');
        // Avanzamos a metodología directamente, la gestión de etapas/tareas fue separada
        $this->tab = 'metodologia';
    }

    protected function pushToast(string $type, string $message): void
    {
        $this->toast = [
            'type'    => $type,
            'message' => $message,
            'time'    => now()->timestamp,
        ];
    }

    public function clearToast(): void
    {
        if ($this->toast !== null) {
            $this->toast = null;
        }
    }

    // ===================== Metodología: helpers de flujo dinámico =====================

    protected function qIndexById(): array
    {
        $idx = [];
        foreach ($this->questions as $q) $idx[$q['id']] = $q;
        return $idx;
    }

    protected function qIndexByCode(): array
    {
        $idx = [];
        foreach ($this->questions as $q) $idx[$q['code']] = $q;
        return $idx;
    }

    protected function selectedKey(int $qid): ?string
    {
        $val = $this->answers[$qid] ?? null;
        if (!$val) return null;
        foreach (($this->qIndexById()[$qid]['options'] ?? []) as $o) {
            if ((int)$o['id'] === (int)$val) return $o['key'] ?? null;
        }
        return null;
    }

    protected function getSelectedOpt(int $qid): ?array
    {
        $val = $this->answers[$qid] ?? null;
        if (!$val) return null;
        foreach (($this->qIndexById()[$qid]['options'] ?? []) as $o) {
            if ((int)$o['id'] === (int)$val) return $o;
        }
        return null;
    }

    protected function evaluateAskIf(?array $logic): bool
    {
        // Si no hay reglas, preguntar siempre
        if (!$logic || !is_array($logic) || empty($logic)) return true;

        $evalCond = function(array $cond): bool {
            $code = $cond['q'] ?? null;
            if (!$code) return false;
            $qid = $this->qIndexByCode()[$code]['id'] ?? null;
            if (!$qid) return false;

            $ansKey = $this->selectedKey($qid);
            if ($ansKey === null) return false;

            if (array_key_exists('in', $cond) && is_array($cond['in'])) {
                return in_array($ansKey, $cond['in'], true);
            }
            if (array_key_exists('not_in', $cond) && is_array($cond['not_in'])) {
                return !in_array($ansKey, $cond['not_in'], true);
            }
            if (array_key_exists('eq', $cond)) {
                return (string)$ansKey === (string)$cond['eq'];
            }
            if (array_key_exists('neq', $cond)) {
                return (string)$ansKey !== (string)$cond['neq'];
            }
            return false;
        };

        if (isset($logic['all']) && is_array($logic['all'])) {
            foreach ($logic['all'] as $c) if (!$evalCond($c)) return false;
            return true;
        }
        if (isset($logic['any']) && is_array($logic['any'])) {
            foreach ($logic['any'] as $c) if ($evalCond($c)) return true;
            return false;
        }

        return true; // fallback
    }

    protected function findStartQuestionId(): ?int
    {
        // 1) Preferimos IMP-01 si existe
        foreach ($this->questions as $q) {
            if (($q['code'] ?? null) === 'IMP-01') return $q['id'];
        }
        // 2) Si no, la primera por 'order' (ya vienen ordenadas en $this->questions)
        return $this->questions[0]['id'] ?? null;
    }

    /**
     * Recalcula la cadena visible siguiendo los next_question_id según las respuestas.
     * Además, elimina respuestas de preguntas que quedaron ocultas.
     */
    protected function recalcVisibility(): void
    {
        $this->methodologyStartId = $this->methodologyStartId ?: $this->findStartQuestionId();
        if (!$this->methodologyStartId) { $this->visibleQuestionIds = []; return; }

        $index = $this->qIndexById();
        $visible = [];
        $visited = [];
        $currentId = $this->methodologyStartId;
        $limit = 400; // guarda

        while ($currentId && $limit-- > 0) {
            if (isset($visited[$currentId])) break; // evita ciclos
            $visited[$currentId] = true;

            $q = $index[$currentId] ?? null;
            if (!$q) break;

            // ask_if (si no cumple, rompemos)
            if (!$this->evaluateAskIf($q['logic'] ?? null)) break;

            $visible[] = $currentId;

            // Si es de selección única, seguimos el next de la opción elegida
            if (in_array($q['type'], ['single_4','single_6'], true)) {
                $opt = $this->getSelectedOpt($currentId);
                if (!$opt) break; // detenemos hasta que conteste
                $next = $opt['next_question_id'] ?? null;
                $currentId = $next ?: null;
                continue;
            }

            // Boolean / text / number: terminan cadena (a menos que cambies la malla)
            break;
        }

        // Asignamos visibles
        $this->visibleQuestionIds = $visible;

        // Limpieza de respuestas que quedaron fuera de la ruta visible
        $keep = array_flip($this->visibleQuestionIds);
        foreach (array_keys($this->answers) as $qid) {
            if (!isset($keep[$qid])) unset($this->answers[$qid]);
        }
    }

    // Hook Livewire: se dispara en cualquier cambio de una respuesta
    public function updatedAnswers($value, $name): void
    {
        $this->recalcVisibility();
    }

    /** UX: reiniciar respuestas desde una pregunta (y todo lo posterior) */
    public function restartFrom(int $qid): void
    {
        $pos = array_search($qid, $this->visibleQuestionIds, true);
        if ($pos === false) return;
        for ($i = $pos; $i < count($this->visibleQuestionIds); $i++) {
            unset($this->answers[$this->visibleQuestionIds[$i]]);
        }
        $this->recalcVisibility();
    }

    // Getter computado: devuelve las preguntas visibles (objetos completos) en orden
    public function getVisibleQuestionsProperty(): array
    {
        $idx = $this->qIndexById();
        $out = [];
        foreach ($this->visibleQuestionIds as $id) {
            if (isset($idx[$id])) $out[] = $idx[$id];
        }
        return $out;
    }

    // Progreso simple para la UI (opcional)
    public function getMethodologyProgressProperty(): array
    {
        $answered = 0;
        foreach ($this->visibleQuestionIds as $id) {
            if (isset($this->answers[$id]) && $this->answers[$id] !== null && $this->answers[$id] !== '') {
                $answered++;
            } else {
                break; // cortamos en la primera sin respuesta
            }
        }
        return ['answered'=>$answered, 'total'=>count($this->visibleQuestionIds)];
    }

    // -------- Metodología: carga y guardado
    protected function loadMethodology(?int $projectId = null): void
    {
        $qs = MethodologyQuestion::with('options')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        $this->questions = $qs->map(function ($q) {
            return [
                'id'    => $q->id,
                'code'  => $q->code,
                'text'  => $q->text,
                'type'  => $q->type,
                'logic' => $q->logic ? json_decode($q->logic, true) : null, // opcional
                'options' => $q->options->map(fn($o) => [
                    'id'   => $o->id,
                    'key'  => $o->key,
                    'label'=> $o->label,
                    'next_question_id' => $o->next_question_id, // ruteo
                ])->toArray(),
            ];
        })->toArray();

        // Cargar respuestas existentes (si es edición)
        $this->answers = [];
        if ($projectId) {
            $existing = \App\Models\project\MethodologyAnswer::where('project_id',$projectId)->get()->keyBy('question_id');
            foreach ($qs as $q) {
                $a = $existing->get($q->id);
                if (!$a) continue;
                $this->answers[$q->id] = match($q->type) {
                    'boolean'                 => $a->answer_bool,
                    'text'                    => (string)$a->answer_text,
                    'number'                  => $a->answer_number,
                    'single_4','single_6'     => $a->option_id,
                    default                   => null,
                };
            }
        }

        // Punto de inicio y visibilidad inicial
        $this->methodologyStartId = $this->findStartQuestionId();
        $this->recalcVisibility();
    }

    public function saveMethodology(): void
    {
        if (empty($this->editingId) || !is_numeric($this->editingId)) {
            $this->pushToast('warning', 'Guarda el proyecto primero.');
            $this->tab = 'proyecto';
            return;
        }

        // Verifica que el proyecto exista
        $projectExists = Project::where('id', $this->editingId)->exists();
        if (!$projectExists) {
            $this->pushToast('error', 'El proyecto no existe.');
            $this->modalOpen = false;
            return;
        }

        $saved = 0;
        $uid   = Auth::id();
        $idx   = $this->qIndexById();

        try {
            DB::transaction(function () use (&$saved, $uid, $idx) {

                foreach ($this->visibleQuestionIds as $qid) {
                    // Guarda solo respondidas
                    if (!array_key_exists($qid, $this->answers) || $this->answers[$qid] === '' || $this->answers[$qid] === null) {
                        continue;
                    }

                    $q = $idx[$qid] ?? null;
                    if (!$q) continue;

                    $type = $q['type'];
                    $val  = $this->answers[$qid];

                    $payload = [
                        'project_id'     => $this->editingId,
                        'question_id'    => $qid,
                        'created_by'     => $uid,
                        'option_id'      => null,
                        'option_key'     => null,
                        'answer_text'    => null,
                        'answer_bool'    => null,
                        'answer_number'  => null,
                    ];

                    switch ($type) {
                        case 'boolean':
                            $bool = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                            if ($bool !== null) { $payload['answer_bool'] = $bool; }
                            break;

                        case 'text':
                            $payload['answer_text'] = is_string($val) ? trim($val) : (string)$val;
                            break;

                        case 'number':
                            if (is_string($val)) { $val = str_replace(',', '.', $val); }
                            $payload['answer_number'] = is_numeric($val) ? (float)$val : null;
                            break;

                        case 'single_4':
                        case 'single_6':
                            $optId  = $val ? (int)$val : null;
                            $optKey = null;
                            if ($optId) {
                                foreach (($q['options'] ?? []) as $o) {
                                    if ((int)$o['id'] === $optId) { $optKey = $o['key'] ?? null; break; }
                                }
                            }
                            $payload['option_id']  = $optId;
                            $payload['option_key'] = $optKey ? substr((string)$optKey, 0, 1) : null; // <- 🔒 long=1
                            break;
                    }

                    MethodologyAnswer::updateOrCreate(
                        ['project_id' => $this->editingId, 'question_id' => $qid],
                        $payload
                    );

                    $saved++;
                }

                // Borrado seguro (opcional)
                if (!empty($this->visibleQuestionIds)) {
                    MethodologyAnswer::where('project_id', $this->editingId)
                        ->whereNotIn('question_id', $this->visibleQuestionIds)
                        ->delete();
                }
            });

            $this->pushToast('success', "Metodología guardada ({$saved} respuestas).");
            $this->modalOpen = false;

        } catch (\Throwable $e) {
            Log::error('saveMethodology error', [
                'project_id' => $this->editingId,
                'msg' => $e->getMessage(),
            ]);
            $this->pushToast('error', 'No se pudo guardar las respuestas.');
        }
    }

    // -------- Ver (modal "Ver")
    public ?int $viewId = null;
    /** @var \App\Models\project\Project|null */
    public $viewing = null;
    public string $viewTab = 'proyecto';

    /**
     * Abre el modal “Ver”: carga TODO lo necesario en modo solo lectura.
     */
    public function openView(int $id): void
    {
        $this->viewing = \App\Models\project\Project::query()
            ->with([
                'owner:id,name',
                'projectLead:id,name',
                'type:id,name',
                'members' => fn($q) => $q->with('user:id,name'),
            ])
            ->findOrFail($id);

        $this->viewId   = $id;
        $this->viewTab  = 'proyecto';
        $this->viewOpen = true;
    }

    /** Cerrar + limpiar */
    public function closeView(): void
    {
        $this->reset(['viewId','viewing','viewTab','viewOpen']);
    }

    /**
     * Stats rápidas para el header del modal.
     * Usa progress_pct si viene desde cardList(); si no, calcula con tareas.
     */
    public function getViewStatsProperty(): array
    {
        if (!$this->viewing) {
            return ['progress'=>0,'members'=>0];
        }

        $progress = (int) ($this->viewing->progress_pct ?? 0);

        return [
            'progress' => max(0, min(100, $progress)),
            'members'  => $this->viewing->members?->count() ?? 0,
        ];
    }

    // -------- Eliminar (soft delete)
    public function delete(int $id): void
    {
        Project::whereKey($id)->delete();
        $this->pushToast('success', 'Proyecto eliminado.');
        $this->resetPage();
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingId','name','description','project_type_id','project_lead_id',
            'priority','starts_at','ends_at','complexity_pct','team_experience',
            'uncertainty_level','complexity_level','regulatory_pressure','integration_pressure',
            'teamRows',
            'questions','answers','visibleQuestionIds','methodologyStartId',
        ]);
        $this->priority = 'Baja';
        $this->complexity_pct = 0;
        $this->team_experience = 'Ninguna';
        $this->uncertainty_level = $this->complexity_level = $this->regulatory_pressure = $this->integration_pressure = 'Ninguna';
    }

    public function render()
    {
        // Mantén los proyectos paginados
        $rows = $this->rows;

        return view('livewire.projects.index', [
            'rows'        => $rows,
            'viewing'     => $this->viewing,
        ]);
    }
}

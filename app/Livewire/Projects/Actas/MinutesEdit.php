<?php

namespace App\Livewire\Projects\Actas;

use Livewire\Component;
use App\Models\User;
use App\Models\project\Project;
use App\Models\project\ProjectMinute;
use App\Models\project\ProjectMinuteTemplate;

class MinutesEdit extends Component
{
    public ProjectMinute $minute;

    // Campos base
    public ?int $project_id = null;
    public string $title = '';
    public ?string $minute_date = null;
    public ?string $location = null;
    public string $type = 'Reunión';
    public string $status = 'Borrador';

    public ?int $prepared_by = null;
    public ?int $reviewed_by = null;
    public ?int $approved_by = null;

    public ?string $content = null;
    public ?string $conclusions = null;

    // Plantillas (opcional al editar)
    public ?int $template_id = null;

    // Arrays dinámicos
    public array $participants = [];
    public array $agreements   = [];

    // Selects
    public array $projects = [];
    public array $users = [];
    public array $templates = [];
    public array $types = ['Reunión','Control','Inicio','Cierre','Cambio','Comité','Paso a soporte','Otro'];
    public array $statuses = ['Borrador','Pendiente aprobación','Aprobada','Archivada'];

    public function mount(ProjectMinute $minute): void
    {
        $this->minute = $minute->load(['participants','agreements']);

        $this->projects  = Project::select('id','name')->orderBy('name')->get()->toArray();
        $this->users     = User::select('id','name')->orderBy('name')->get()->toArray();
        $this->templates = ProjectMinuteTemplate::orderBy('name')->get(['id','name','type'])->toArray();

        // Fill base
        $this->project_id  = $minute->project_id;
        $this->title       = $minute->title;
        $this->minute_date = optional($minute->minute_date)?->format('Y-m-d');
        $this->location    = $minute->location;
        $this->type        = $minute->type;
        $this->status      = $minute->status;

        $this->prepared_by = $minute->prepared_by;
        $this->reviewed_by = $minute->reviewed_by;
        $this->approved_by = $minute->approved_by;

        $this->content     = $minute->content;
        $this->conclusions = $minute->conclusions;

        // Arrays
        $this->participants = $minute->participants->map(fn($p)=>[
            'user_id'   => $p->user_id,
            'name'      => $p->name,
            'email'     => $p->email,
            'role'      => $p->role,
            'attendance'=> (bool)$p->attendance,
        ])->values()->toArray();

        $this->agreements = $minute->agreements->map(fn($a)=>[
            'description'    => $a->description,
            'responsible_id' => $a->responsible_id,
            'due_date'       => optional($a->due_date)?->format('Y-m-d'),
            'status'         => $a->status,
        ])->values()->toArray();
    }

    public function rules(): array
    {
        return [
            'project_id'  => ['required','exists:projects,id'],
            'title'       => ['required','string','min:3','max:255'],
            'minute_date' => ['required','date'],
            'location'    => ['nullable','string','max:255'],
            'type'        => ['required','in:Reunión,Control,Inicio,Cierre,Cambio,Comité,Paso a soporte,Otro'],
            'status'      => ['required','in:Borrador,Pendiente aprobación,Aprobada,Archivada'],
            'prepared_by' => ['nullable','exists:users,id'],
            'reviewed_by' => ['nullable','exists:users,id'],
            'approved_by' => ['nullable','exists:users,id'],
            'content'     => ['nullable','string'],
            'conclusions' => ['nullable','string'],

            'template_id'       => ['nullable','exists:project_minute_templates,id'],

            'participants.*.user_id'   => ['nullable','exists:users,id'],
            'participants.*.name'      => ['nullable','string','max:255'],
            'participants.*.email'     => ['nullable','email','max:255'],
            'participants.*.role'      => ['nullable','string','max:255'],
            'participants.*.attendance'=> ['boolean'],

            'agreements.*.description'   => ['required','string','min:3'],
            'agreements.*.responsible_id'=> ['nullable','exists:users,id'],
            'agreements.*.due_date'      => ['nullable','date'],
            'agreements.*.status'        => ['required','in:Pendiente,En curso,Completado,Cancelado'],
        ];
    }

    /* ---------- Plantillas (opcional en edición) ---------- */
    public function applyTemplate(): void
    {
        if (!$this->template_id) return;
        $tpl = ProjectMinuteTemplate::find($this->template_id);
        if (!$tpl) return;

        $this->type        = $tpl->type;
        $this->content     = $tpl->content;
        $this->conclusions = $tpl->conclusions;

        $this->participants = [];
        foreach (($tpl->default_participants ?? []) as $p) {
            $this->participants[] = [
                'user_id' => null,
                'name'    => $p['name'] ?? null,
                'email'   => $p['email'] ?? null,
                'role'    => $p['role'] ?? null,
                'attendance' => true,
            ];
        }

        $this->agreements = [];
        foreach (($tpl->default_agreements ?? []) as $a) {
            $this->agreements[] = [
                'description'   => $a['description'] ?? '',
                'responsible_id'=> null,
                'due_date'      => now()->addDays((int)($a['due_days_offset'] ?? 0))->format('Y-m-d'),
                'status'        => 'Pendiente',
            ];
        }
    }

    /* ---------- Helpers UI ---------- */
    public function addParticipant(): void
    {
        $this->participants[] = ['user_id'=>null,'name'=>null,'email'=>null,'role'=>null,'attendance'=>true];
    }
    public function removeParticipant($i): void
    {
        unset($this->participants[$i]);
        $this->participants = array_values($this->participants);
    }

    public function addAgreement(): void
    {
        $this->agreements[] = ['description'=>'','responsible_id'=>null,'due_date'=>null,'status'=>'Pendiente'];
    }
    public function removeAgreement($i): void
    {
        unset($this->agreements[$i]);
        $this->agreements = array_values($this->agreements);
    }

    /* ---------- Guardar ---------- */
    public function save()
    {
        $data = $this->validate();

        $this->minute->fill([
            'project_id'  => $data['project_id'],
            'title'       => $data['title'],
            'minute_date' => $data['minute_date'],
            'location'    => $this->location,
            'type'        => $this->type,
            'status'      => $this->status,
            'prepared_by' => $this->prepared_by,
            'reviewed_by' => $this->reviewed_by,
            'approved_by' => $this->approved_by,
            'content'     => $this->content,
            'conclusions' => $this->conclusions,
        ])->save();

        // Sincronizar (MVP: borrar y recrear)
        $this->minute->participants()->delete();
        foreach ($this->participants as $p) {
            $this->minute->participants()->create([
                'user_id'   => $p['user_id'] ?? null,
                'name'      => $p['user_id'] ? null : ($p['name'] ?? null),
                'email'     => $p['user_id'] ? null : ($p['email'] ?? null),
                'role'      => $p['role'] ?? null,
                'attendance'=> (bool)($p['attendance'] ?? true),
            ]);
        }

        $this->minute->agreements()->delete();
        foreach ($this->agreements as $a) {
            $this->minute->agreements()->create([
                'description'    => $a['description'] ?? '',
                'responsible_id' => $a['responsible_id'] ?? null,
                'due_date'       => $a['due_date'] ?: null,
                'status'         => $a['status'] ?? 'Pendiente',
            ]);
        }

        return redirect()->route('projects.actas.show', $this->minute->id);
    }

    public function render()
    {
        return view('livewire.projects.actas.edit');
    }
}

<?php

namespace App\Livewire\Projects\Actas;

use Livewire\Component;
use App\Models\User;
use App\Models\project\Project;
use App\Models\project\ProjectMinute;
use App\Models\project\ProjectMinuteTemplate;

class MinutesCreate extends Component
{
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

    // Plantillas
    public ?int $template_id = null;
    public bool $save_as_template = false;
    public string $template_name = '';

    // Arrays dinámicos
    public array $participants = []; // [ ['user_id'=>?, 'name'=>..., 'email'=>..., 'role'=>..., 'attendance'=>true], ... ]
    public array $agreements   = []; // [ ['description'=>'','responsible_id'=>null,'due_date'=>null,'status'=>'Pendiente'], ... ]

    // Selects
    public array $projects = [];
    public array $users = [];
    public array $templates = [];
    public array $types = ['Reunión','Control','Inicio','Cierre','Cambio','Comité','Paso a soporte','Otro'];
    public array $statuses = ['Borrador','Pendiente aprobación','Aprobada','Archivada'];

    public function mount(): void
    {
        $this->projects  = Project::select('id','name')->orderBy('name')->get()->toArray();
        $this->users     = User::select('id','name')->orderBy('name')->get()->toArray();
        $this->templates = ProjectMinuteTemplate::orderBy('name')->get(['id','name','type'])->toArray();

        $this->minute_date = now()->format('Y-m-d');
        $this->participants = [];
        $this->agreements   = [];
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
            'save_as_template'  => ['boolean'],
            'template_name'     => ['required_if:save_as_template,true','nullable','string','max:255'],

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

    /* ----------- Plantillas ----------- */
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

    /* ----------- Helpers UI ----------- */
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

    /* ----------- Guardar ----------- */
    public function save()
    {
        $data = $this->validate();

        $minute = new ProjectMinute();
        $minute->fill([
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
        ]);

        if ($this->template_id) {
            $minute->from_template = true;
            $minute->template_id   = $this->template_id;
        }

        $minute->save();

        // Participantes
        foreach ($this->participants as $p) {
            $minute->participants()->create([
                'user_id'   => $p['user_id'] ?? null,
                'name'      => $p['user_id'] ? null : ($p['name'] ?? null),
                'email'     => $p['user_id'] ? null : ($p['email'] ?? null),
                'role'      => $p['role'] ?? null,
                'attendance'=> (bool)($p['attendance'] ?? true),
            ]);
        }

        // Acuerdos
        foreach ($this->agreements as $a) {
            $minute->agreements()->create([
                'description'    => $a['description'] ?? '',
                'responsible_id' => $a['responsible_id'] ?? null,
                'due_date'       => $a['due_date'] ?: null,
                'status'         => $a['status'] ?? 'Pendiente',
            ]);
        }

        // Guardar como plantilla (opcional)
        if ($this->save_as_template && $this->template_name) {
            ProjectMinuteTemplate::create([
                'project_id' => $this->project_id,
                'name'       => $this->template_name,
                'type'       => $this->type,
                'content'    => $this->content,
                'conclusions'=> $this->conclusions,
                'default_participants' => $this->participants,
                'default_agreements'   => $this->agreements,
                'is_public'  => true,
            ]);
        }

        return redirect()->route('projects.actas.show', $minute->id);
    }

    public function render()
    {
        return view('livewire.projects.actas.create');
    }
}

<?php

namespace App\Livewire\Projects\Actas;

use Livewire\Component;
use App\Models\project\ProjectMinute;
use App\Models\NotificationsMail\OutboxEmail;
use Illuminate\Support\Facades\View;
use App\Jobs\SendOutboxEmailJob;
use Illuminate\Support\Str;
use App\Events\DomainEventFired;

class MinutesShow extends Component
{
    public ProjectMinute $minute;

    public function mount(ProjectMinute $minute): void
    {
        $this->minute = $minute->load([
            'project:id,name',
            'preparedBy:id,name',
            'reviewedBy:id,name',
            'approvedBy:id,name',
            'participants.user:id,name',
            'agreements.responsible:id,name',
        ]);
    }

    public function render()
    {
        return view('livewire.projects.actas.show');
    }

    public function sendEmail()
{
    $user = auth()->user();
    if (!$user || !filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
        session()->flash('err', 'Tu usuario no tiene un email válido.');
        return;
    }

    // CC = emails de participantes (usuario interno o email externo), únicos, válidos
    $cc = collect($this->minute->participants)
        ->map(fn($p) => $p->user?->email ?: $p->email)
        ->filter(fn($e) => $e && filter_var($e, FILTER_VALIDATE_EMAIL))
        ->unique()
        ->reject(fn($e) => strtolower($e) === strtolower($user->email)) // evita duplicar el remitente
        ->values()
        ->all();

    $subject  = 'Acta: ' . $this->minute->title . ' — ' . optional($this->minute->minute_date)?->format('Y-m-d');

    // mismo HTML que el show (con pie “enviado por … fecha y hora exacta”)
    $bodyHtml = View::make('emails.projects.minute', [
        'minute' => $this->minute->loadMissing([
            'project:id,name',
            'preparedBy:id,name,email',
            'participants.user:id,name,email',
            'agreements.responsible:id,name',
        ]),
        'sender'  => $user,
        'sent_at' => now(),
    ])->render();

    // Crear outbox y encolar
    $out = OutboxEmail::create([
        'to_email'  => $user->email,   // SIEMPRE al creador (quien lo envía)
        'cc'        => $cc,            // participantes (internos/externos)
        'bcc'       => [],             // opcional
        'subject'   => $subject,
        'body_html' => $bodyHtml,
        'status'    => OutboxEmail::ST_QUEUED,
        'queued_at' => now(),
    ]);

    // enviar por cola estándar
    dispatch(new SendOutboxEmailJob($out->id))->onQueue('mail');

    session()->flash('ok', 'Correo encolado para envío.');
}

    public function deleteMinute()
{
    if (!auth()->user()?->hasRole('root')) {
        abort(403, 'No autorizado');
    }

    $this->minute->delete(); // Soft delete
    session()->flash('ok', 'Acta eliminada correctamente.');
    return redirect()->route('projects.actas.index');
}


}

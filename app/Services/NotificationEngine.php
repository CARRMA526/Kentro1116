<?php

namespace App\Services;

use App\Models\NotificationsMail\EventLog;
use App\Models\NotificationsMail\NotificationRule;
use App\Models\NotificationsMail\NotificationRuleRecipient;
use App\Models\NotificationsMail\OutboxEmail;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use App\Jobs\SendOutboxEmailJob;
use App\Models\User;

class NotificationEngine
{
    public function handle(EventLog $event): void
{
    $rules = NotificationRule::query()
        ->with(['template','recipients'])
        ->enabled()
        ->forEvent($event->event_type_id)
        ->get();

    foreach ($rules as $rule) {
        if (!$this->passes($event, $rule)) {
            continue;
        }

        // 1) Emails definidos en la regla
        $emails = $rule->recipients
            ->where('type', NotificationRuleRecipient::TYPE_EMAIL)
            ->pluck('email')
            ->filter()
            ->map(fn ($e) => trim(strtolower($e)))
            ->unique()
            ->values();

        if ($emails->isEmpty()) {
    $to = trim(strtolower($event->payload['to_email'] ?? ''));
    $cc = collect($event->payload['cc'] ?? [])
            ->filter()
            ->map(fn($e) => trim(strtolower($e)))
            ->unique()
            ->values();

    // Omitimos validaciones complejas para brevedad
    $emails = collect([$to])->filter();

    // Guardamos CC para usarlo al crear el outbox (ver más abajo)
    $ccFromPayload = $cc->all();
} else {
    $ccFromPayload = []; // la regla manda
}

        // 2) Resolver usuarios por email y respetar wants_notifications
        //    (si no hay usuario con ese email, NO se bloquea)
        $usersByEmail = User::whereIn('email', $emails)->get()->keyBy(fn ($u) => strtolower($u->email));

        $deliverableEmails = $emails->filter(function (string $email) use ($usersByEmail) {
            $user = $usersByEmail->get($email);
            return $user ? (bool) $user->wants_notifications : true;
        })->values();

        if ($deliverableEmails->isEmpty()) {
            continue;
        }

        // 3) Contexto para Blade
        $ctx = [
            'payload'  => $event->payload,
            'severity' => $event->severity,
        ];

        $subject = $rule->template?->subject
            ? Blade::render($rule->template->subject, $ctx)
            : ($event->payload['subject'] ?? 'Notificación');

        $body = $rule->template?->body_blade
    ? Blade::render($rule->template->body_blade, $ctx)
    : ($event->payload['body_html'] // <-- soporte body_html
        ?? $event->payload['html']
        ?? '<p>Sin cuerpo</p>');

        // 4) Crear outbox y encolar
        foreach ($deliverableEmails as $to) {
            if ($this->isThrottled($event, $rule, $to, $subject)) {
                continue;
            }

            $out = OutboxEmail::create([
                'event_type_id' => $event->event_type_id,
                'rule_id'       => $rule->id,
                'template_id'   => $rule->template_id,
                'event_log_id'  => $event->id,
                'to_email'      => $to,
                'cc'            => $ccFromPayload ?? [],  // <-- NUEVO
                'bcc'           => [],                    // si aplica
                'subject'       => $subject,
                'body_html'     => $body,
                'status'        => OutboxEmail::ST_QUEUED,
                'queued_at'     => now(),
                'dedupe_key'    => $this->dedupeKey($event, $rule, $to, $subject),
            ]);

            dispatch(new SendOutboxEmailJob($out->id))->onQueue('mail');
        }
    }
}

    protected function passes(EventLog $event, NotificationRule $rule): bool
    {
        $cond = $rule->conditions ?? [];
        // MVP: ejemplo por severidad
        if (!empty($cond['severity'] ?? [])) {
            if (!$event->severity || !in_array($event->severity, (array)$cond['severity'], true)) {
                return false;
            }
        }
        // TODO: agregar más condiciones (almacén, estado, etc.)
        // quiet hours (si define ambos from/to)
        if ($rule->quiet_hours && ($rule->quiet_hours['from'] ?? null) && ($rule->quiet_hours['to'] ?? null)) {
            $tz   = $rule->quiet_hours['tz'] ?? config('app.timezone');
            $now  = now($tz)->format('H:i');
            $from = $rule->quiet_hours['from'];
            $to   = $rule->quiet_hours['to'];
            if ($this->inRange($now, $from, $to)) {
                return false; // suprimimos en horario silencioso (MVP)
            }
        }
        return true;
    }

    protected function inRange(string $now, string $from, string $to): bool
    {
        // maneja rangos que cruzan medianoche (22:00–07:00)
        return $from <= $to ? ($now >= $from && $now <= $to) : ($now >= $from || $now <= $to);
    }

    protected function dedupeKey(EventLog $e, NotificationRule $r, string $to, string $subject): string
    {
        $norm = Str::of($subject)->lower()->replaceMatches('/inc\d+|#[0-9-]+/i', ''); // ejemplo: saca IDs
        return sha1(implode('|', [
            $e->event_type_id, $e->entity_type, $e->entity_id, $to, (string)$norm
        ]));
    }

    protected function isThrottled(EventLog $e, NotificationRule $r, string $to, string $subject): bool
    {
        $mins = (int)($r->throttle_minutes ?? 0);
        if ($mins <= 0) return false;

        $key = $this->dedupeKey($e, $r, $to, $subject);

        return OutboxEmail::where('dedupe_key', $key)
            ->where('created_at', '>=', now()->subMinutes($mins))
            ->exists();
    }
}
<?php

namespace App\Listeners;

use App\Events\DomainEventFired;
use App\Models\NotificationsMail\EventLog;
use App\Models\NotificationsMail\EventType;
use App\Services\NotificationEngine;

class ProcessDomainEvent
{
    public function __construct(private NotificationEngine $engine) {}

    public function handle(DomainEventFired $e): void
    {
        // 1) resolver EventType
        $et = EventType::where('key', $e->eventKey)->first();
        if (!$et) return;

        // 2) persistir event_log
        $log = EventLog::create([
            'event_type_id' => $et->id,
            'entity_type'   => $e->entityType,
            'entity_id'     => $e->entityId,
            'payload'       => $e->payload,
            'severity'      => $e->severity,
            'triggered_by'  => $e->triggeredBy,
        ]);

        // 3) motor: evalúa reglas y crea outbox_emails (status=queued)
        $this->engine->handle($log);
    }
}
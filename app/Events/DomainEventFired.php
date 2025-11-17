<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

class DomainEventFired
{
    use Dispatchable;

    public function __construct(
        public string $eventKey,          // ej: 'incident.created'
        public ?string $entityType = null,// ej: 'Incident'
        public ?int $entityId = null,     // ej: 123
        public array $payload = [],       // snapshot libre para plantillas
        public ?string $severity = null,  // 'Baja'|'Media'|'Alta'|'Crítica'
        public ?int $triggeredBy = null   // user_id
    ) {}
}
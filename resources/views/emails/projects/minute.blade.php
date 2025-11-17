@php
    // Si usas Purifier y lo quieres aplicar también en email:
    $bodyContent     = isset($minute->content) ? Purifier::clean($minute->content) : '';
    $bodyConclusions = isset($minute->conclusions) ? Purifier::clean($minute->conclusions) : '';
@endphp

<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $minute->title }}</title>
</head>
<body style="margin:0;padding:0;background:#f6f7fb;">
<div style="max-width:760px;margin:24px auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
    <div style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
        <div style="font-size:12px;color:#64748b">{{ $minute->project->name ?? '-' }}</div>
        <h1 style="margin:4px 0 2px;font-size:22px;line-height:28px;color:#0f172a">{{ $minute->title }}</h1>
        <div style="font-size:13px;color:#475569">
            {{ $minute->type }} · {{ $minute->minute_date?->format('Y-m-d') }} · {{ $minute->location ?? '—' }}
        </div>
    </div>

    <div style="padding:20px 24px;">
        <h3 style="margin:0 0 8px;font-size:16px;color:#0f172a">Contenido</h3>
        <div style="font-size:14px;line-height:1.5;color:#0f172a">
            {!! $bodyContent !!}
        </div>

        <h3 style="margin:20px 0 8px;font-size:16px;color:#0f172a">Conclusiones</h3>
        <div style="font-size:14px;line-height:1.5;color:#0f172a">
            {!! $bodyConclusions !!}
        </div>

        <h3 style="margin:20px 0 8px;font-size:16px;color:#0f172a">Participantes</h3>
        <ul style="margin:0 0 16px 18px;padding:0;font-size:14px;color:#334155">
            @forelse($minute->participants as $p)
                <li>
                    {{ $p->user?->name ?? $p->name ?? '(sin nombre)' }}
                    @if($p->role) — <span style="color:#64748b">{{ $p->role }}</span>@endif
                    @if(!$p->attendance) <span style="color:#dc2626;margin-left:6px">No asistió</span> @endif
                </li>
            @empty
                <li style="color:#94a3b8">No hay participantes.</li>
            @endforelse
        </ul>

        <h3 style="margin:20px 0 8px;font-size:16px;color:#0f172a">Acuerdos / Compromisos</h3>
        <div>
            @forelse($minute->agreements as $a)
                <div style="border:1px solid #e5e7eb;border-radius:8px;padding:10px 12px;margin-bottom:8px">
                    <div style="font-weight:600;color:#0f172a">{{ $a->description }}</div>
                    <div style="font-size:13px;color:#64748b">
                        Resp: {{ $a->responsible?->name ?? '—' }}
                        @if($a->due_date) · Vence: {{ $a->due_date->format('Y-m-d') }} @endif
                        · Estado: {{ $a->status }}
                    </div>
                </div>
            @empty
                <div style="color:#94a3b8">No hay compromisos registrados.</div>
            @endforelse
        </div>
    </div>

    <div style="padding:14px 24px;border-top:1px solid #e5e7eb;background:#f8fafc;font-size:12px;color:#64748b">
        enviado por {{ $sender->name }} · {{ $sent_at->format('Y-m-d H:i:s') }}
    </div>
</div>
</body>
</html>

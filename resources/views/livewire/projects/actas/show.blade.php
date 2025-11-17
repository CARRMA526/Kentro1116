<div class="space-y-4">

 @if (session('ok'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-3 py-2 rounded-lg">
            {{ session('ok') }}
        </div>
    @endif
    @if (session('err'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-3 py-2 rounded-lg">
            {{ session('err') }}
        </div>
    @endif

      <div class="mx-auto max-w-6xl px-4">
  <div class="flex items-center justify-between py-3">
    @if(auth()->user()?->hasRole('root'))
        <button
            x-data
            x-on:click="if (confirm('¿Eliminar esta acta? Esta acción se puede deshacer desde la papelera.')) { $wire.deleteMinute() }"
            class="px-3 py-2 rounded-lg border text-rose-700 hover:bg-rose-50">
            Eliminar
        </button>
    @endif
     <button
                x-data
                x-on:click="if (confirm('¿Enviar este acta por correo?')) { $wire.sendEmail() }"
                class="px-3 py-2 rounded-lg border text-slate-700 hover:bg-slate-50 text-white bg-green-600 hover:bg-green-700">
                Enviar por correo
            </button>
    <h2 class="text-2xl font-semibold tracking-tight text-slate-800">{{ $minute->project->name ?? '-' }}</h2>
    <h2 class="text-2xl font-semibold tracking-tight text-slate-800">{{ $minute->title }}</h2>
    <h2 class="text-2xl font-semibold tracking-tight text-slate-800">{{ $minute->type }} · {{ $minute->minute_date?->format('Y-m-d') }} · {{ $minute->location ?? '—' }}</h2>
    <a href="{{ route('projects.actas.index') }}"
       class="inline-flex items-center gap-2 rounded-lg px-3 py-2 font-medium transition
          bg-rose-600 text-white hover:bg-rose-700" >
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M12.707 15.707a1 1 0 01-1.414 0l-5-5a1 1 0 010-1.414l5-5a1 1 0 111.414 1.414L8.414 9H17a1 1 0 110 2H8.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd"/>
      </svg>
      Volver
    </a>
  </div>
</div>
  

    <div class="grid md:grid-cols-3 gap-4">
        <div class="md:col-span-2 bg-white rounded-2xl border p-4 space-y-3">
            <h3 class="font-semibold text-slate-700">Contenido</h3>
            <div class="prose max-w-none prose-headings:mb-2 prose-img:rounded-lg">
                {!! Purifier::clean($minute->content) !!}
            </div>

            <h3 class="font-semibold text-slate-700 mt-4">Conclusiones</h3>
            <div class="prose max-w-none prose-img:rounded-lg">
                {!! $minute->conclusions !!}
            </div>
        </div>

        <div class="bg-white rounded-2xl border p-4 space-y-3">
            <h3 class="font-semibold text-slate-700">Validaciones</h3>
            <div class="text-sm space-y-1">
                <div><span class="text-slate-500">Redacta:</span> {{ $minute->preparedBy->name ?? '—' }}</div>
                <div><span class="text-slate-500">Revisa:</span> {{ $minute->reviewedBy->name ?? '—' }}</div>
                <div><span class="text-slate-500">Aprueba:</span> {{ $minute->approvedBy->name ?? '—' }}</div>
            </div>

            <h3 class="font-semibold text-slate-700">Participantes</h3>
            <ul class="text-sm space-y-1">
                @forelse($minute->participants as $p)
                    <li>
                        {{ $p->user?->name ?? $p->name ?? '(sin nombre)' }}
                        @if($p->role) — <span class="text-slate-500">{{ $p->role }}</span>@endif
                        @if(!$p->attendance) <span class="ml-2 text-rose-600">No asistió</span> @endif
                    </li>
                @empty
                    <li class="text-slate-400">No hay participantes.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="bg-white rounded-2xl border p-4">
        <h3 class="font-semibold text-slate-700">Acuerdos / Compromisos</h3>
        <ul class="mt-2 space-y-2 text-sm">
            @forelse($minute->agreements as $a)
                <li class="border rounded-lg p-2">
                    <div class="font-medium">{{ $a->description }}</div>
                    <div class="text-slate-500">
                        Resp: {{ $a->responsible?->name ?? '—' }}
                        @if($a->due_date) · Vence: {{ $a->due_date->format('Y-m-d') }} @endif
                        · Estado: {{ $a->status }}
                    </div>
                </li>
            @empty
                <li class="text-slate-400">No hay compromisos registrados.</li>
            @endforelse
        </ul>
    </div>
</div>

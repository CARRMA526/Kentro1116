<div class="space-y-8">
    <!-- Encabezado y búsqueda -->
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
        <div class="space-y-2 md:space-y-0 md:flex md:items-end md:gap-4">
            <h1 class="text-3xl font-bold text-slate-900 leading-tight">📁 Documentos</h1>
            <p class="text-base text-slate-500">Elige un proyecto para ver sus carpetas y archivos.</p>
        </div>

        <div class="flex items-center gap-3">
            <input type="text" wire:model.live.debounce.400ms="search"
                   placeholder="Buscar proyecto…"
                   class="w-80 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all duration-200">
            @if($search !== '')
                <button wire:click="$set('search','')"
                        class="text-slate-400 hover:text-slate-600 text-xl leading-none transition">&times;</button>
            @endif
        </div>
    </div>

    <!-- Lista de proyectos -->
    @if($projects->count() === 0)
        <div class="text-slate-500 text-sm italic">No hay proyectos para mostrar.</div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
            @foreach($projects as $p)
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:shadow-lg transition-shadow duration-200">
                    <div class="font-semibold text-slate-800 truncate" title="{{ $p->name }}">{{ $p->name }}</div>
                    <div class="text-xs text-slate-500 mt-1">
                        {{ $p->code ?? '—' }} · {{ $p->status ?? 'Activo' }}
                    </div>
                    <div class="mt-4">
                 <a href="{{ route('projects.docs', ['project' => $p->slug]) }}"
   class="w-full inline-flex justify-center px-3 py-2 rounded-md bg-emerald-600 text-white text-sm hover:bg-emerald-700">
   Abrir documentos
</a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $projects->links() }}
        </div>
    @endif
</div>
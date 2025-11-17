@php
// Helpers de estilo para reutilizar en los botones de las cards
$btnGhost = 'inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm
             text-slate-700 hover:bg-slate-50 transition';
@endphp

<div x-data="{ viewMode: 'cards' }" class="space-y-4">
    {{-- Header + Filtros --}}
    <div class="bg-white/70 rounded-2xl border border-slate-200 p-3 md:p-4">
    <div class="flex flex-wrap gap-3 items-end">
        {{-- Buscar --}}
        <div class="flex-1 min-w-[220px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Buscar</label>
            <input type="text"  wire:model.live.debounce.300ms="search"
      wire:keydown.enter.prevent
                   class="w-full rounded-lg border border-slate-300/60 px-3 py-2 h-10"
                   placeholder="Título, contenido, conclusiones…">
        </div>

        {{-- Proyecto --}}
        <div class="min-w-[220px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Proyecto</label>
            <select wire:model.live="project_id" wire:key="project_id"
                    class="w-full rounded-lg border border-slate-300/60 px-3 py-2 h-10">
                <option value="">Todos</option>
                @foreach($projects as $p)
                    <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
                @endforeach
            </select>
        </div>

        {{-- Tipo --}}
        <div class="min-w-[160px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Tipo</label>
            <select wire:model.live="type" wire:key="type"
                    class="w-full rounded-lg border border-slate-300/60 px-3 py-2 h-10">
                <option value="">Todos</option>
                @foreach($types as $t)
                    <option value="{{ $t }}">{{ $t }}</option>
                @endforeach
            </select>
        </div>

        {{-- Estado --}}
        <div class="min-w-[180px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Estado</label>
            <select wire:model.live="status" wire:key="status"
                    class="w-full rounded-lg border border-slate-300/60 px-3 py-2 h-10">
                <option value="">Todos</option>
                @foreach($statuses as $s)
                    <option value="{{ $s }}">{{ $s }}</option>
                @endforeach
            </select>
        </div>

        {{-- Rango de fechas --}}
        <div>
            <label class="block text-xs font-semibold text-slate-400 mb-1">Desde</label>
            <input type="date" wire:model.live="date_from"
                   class="rounded-lg border border-slate-300/60 px-3 py-2 h-10">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-400 mb-1">Hasta</label>
            <input type="date" wire:model.live="date_to"
                   class="rounded-lg border border-slate-300/60 px-3 py-2 h-10">
        </div>

        {{-- Acciones derecha --}}
        <div class="ml-auto flex items-end gap-2">
            <button wire:click="clearFilters"
                    class="rounded-lg border border-slate-300 px-3 py-2 h-10 text-slate-700 hover:bg-slate-50">
                Limpiar
            </button>

            <div wire:loading.delay.class.remove="hidden"
                 class="hidden text-xs text-slate-500 flex items-center gap-2 px-2">
                <svg class="animate-spin h-4 w-4" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                Cargando…
            </div>

            <div class="inline-flex rounded-lg border border-slate-300/70 overflow-hidden">
                <button type="button" @click="viewMode='cards'"
                        :class="viewMode==='cards' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700'"
                        class="px-3 py-2 text-sm">Cards</button>
                <button type="button" @click="viewMode='table'"
                        :class="viewMode==='table' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700'"
                        class="px-3 py-2 text-sm">Tabla</button>
            </div>

            <a href="{{ route('projects.actas.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 text-white px-4 py-2 h-10 hover:bg-emerald-700">
               + Nueva acta
            </a>
        </div>
    </div>
</div>


    {{-- Cards --}}
<div x-show="viewMode==='cards'" x-cloak
     class="grid gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 items-stretch">
    @forelse($minutes as $m)
        <div class="group relative h-full flex flex-col rounded-2xl bg-white border border-slate-200 p-4 shadow-sm
                    hover:shadow-md hover:border-slate-300 transition-colors">
            {{-- Barra de estado --}}
            <div class="absolute inset-y-0 left-0 w-1 rounded-l-2xl"
                 @class([
                    'bg-emerald-400' => $m->status === 'Aprobada',
                    'bg-amber-400'   => $m->status === 'Pendiente aprobación',
                    'bg-slate-300'   => $m->status === 'Borrador',
                    'bg-slate-400'   => $m->status === 'Archivada',
                 ])></div>

            {{-- Header --}}
            <div class="flex items-start justify-between gap-3 pl-1.5">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-slate-500">
                            {{ $m->minute_date?->format('Y-m-d') }}
                        </span>
                        <span class="inline-flex items-center rounded-full border border-slate-200 bg-white px-2 py-0.5 text-slate-500">
                            {{ $m->project->name ?? '—' }}
                        </span>
                    </div>
                    <a href="{{ route('projects.actas.show', $m->id) }}"
                       class="block font-semibold text-slate-800 leading-tight hover:underline line-clamp-2">
                       {{ $m->title }}
                    </a>
                </div>
                <span class="text-[11px] px-2 py-0.5 rounded-full border whitespace-nowrap self-start"
                      @class([
                        'border-emerald-300 text-emerald-700 bg-emerald-50' => $m->status === 'Aprobada',
                        'border-amber-300 text-amber-700 bg-amber-50'       => $m->status === 'Pendiente aprobación',
                        'border-slate-300 text-slate-600 bg-slate-50'       => $m->status === 'Borrador',
                        'border-slate-400 text-slate-700 bg-slate-100'      => $m->status === 'Archivada',
                      ])>
                    {{ $m->status }}
                </span>
            </div>

            <div class="mt-2 text-xs text-slate-500 pl-1.5">
                Tipo: <span class="font-medium text-slate-700">{{ $m->type }}</span>
                @if($m->preparedBy)
                    · Preparó: {{ $m->preparedBy->name }}
                @endif
            </div>

            {{-- ZONA ELÁSTICA: ocupa el espacio disponible --}}
            <div class="flex-1">
                @if($m->content)
                    <div class="mt-3 pl-1.5 prose prose-sm max-w-none line-clamp-4
                                [&_p]:my-1 [&_ul]:my-1 [&_ol]:my-1 [&_li]:my-0.5 [&_h1]:my-1 [&_h2]:my-1 [&_h3]:my-1">
                        {!! Purifier::clean($m->content) !!}
                    </div>
                @else
                    {{-- Espaciador mínimo para que las cards sin contenido no colapsen --}}
                    <div class="mt-3 pl-1.5 min-h-[0.5rem]"></div>
                @endif
            </div>

            {{-- Acciones: SIEMPRE ABAJO gracias al flex-1 anterior --}}
            <div class="mt-4 pl-1.5 flex items-center justify-between">
                <div class="text-xs text-slate-400">#{{ $m->id }}</div>
                <div class="flex gap-2">
                    <a href="{{ route('projects.actas.show',$m->id) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm
                              text-slate-700 hover:bg-slate-50 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M10 3C5 3 1.73 7.11.46 9a1 1 0 0 0 0 1.1C1.73 12.9 5 17 10 17s8.27-4.1 9.54-6.9a1 1 0 0 0 0-1.1C18.27 7.11 15 3 10 3Zm0 12c-3.52 0-6.43-2.88-7.69-5 1.26-2.12 4.17-5 7.69-5s6.43 2.88 7.69 5c-1.26 2.12-4.17 5-7.69 5Zm0-8a3 3 0 1 0 .001 6.001A3 3 0 0 0 10 7Z"/></svg>
                        Ver
                    </a>
                    <a href="{{ route('projects.actas.edit',$m->id) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-sm
                              text-slate-700 hover:bg-slate-50 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M13.586 3.586a2 2 0 0 1 2.828 2.828l-8.5 8.5a2 2 0 0 1-.878.515l-3.18.795a.5.5 0 0 1-.606-.606l.795-3.18a2 2 0 0 1 .515-.878l8.5-8.5Zm1.414 1.414L14 4.414 15.586 6 17 4.586 15 2.586Z"/></svg>
                        Editar
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="md:col-span-2 xl:col-span-3 2xl:col-span-4">
            <div class="rounded-2xl bg-white border p-10 text-center text-slate-400">
                Sin actas
            </div>
        </div>
    @endforelse
</div>

    {{-- Tabla --}}
    <div x-show="viewMode==='table'" x-cloak class="bg-white rounded-2xl border p-3 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-slate-500">
                <tr>
                    <th class="p-2">Fecha</th>
                    <th class="p-2">Título</th>
                    <th class="p-2">Proyecto</th>
                    <th class="p-2">Tipo</th>
                    <th class="p-2">Estado</th>
                    <th class="p-2">Preparó</th>
                    <th class="p-2 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($minutes as $m)
                    <tr>
                        <td class="p-2 whitespace-nowrap">{{ $m->minute_date?->format('Y-m-d') }}</td>
                        <td class="p-2 font-medium">
                            <a href="{{ route('projects.actas.show',$m->id) }}" class="hover:underline">{{ $m->title }}</a>
                        </td>
                        <td class="p-2">{{ $m->project->name ?? '-' }}</td>
                        <td class="p-2">{{ $m->type }}</td>
                        <td class="p-2">{{ $m->status }}</td>
                        <td class="p-2">{{ $m->preparedBy->name ?? '-' }}</td>
                        <td class="p-2 text-right">
                            <a href="{{ route('projects.actas.show',$m->id) }}" class="px-2 py-1 text-sky-700 hover:underline">Ver</a>
                            <a href="{{ route('projects.actas.edit',$m->id) }}" class="px-2 py-1 text-emerald-700 hover:underline">Editar</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-6 text-center text-slate-400">Sin actas</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginación --}}
    <div>
        {{ $minutes->links() }}
    </div>
</div>

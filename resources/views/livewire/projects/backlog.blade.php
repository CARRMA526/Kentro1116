<div x-data class="space-y-4">

    {{-- Filtros / Encabezado --}}
    <div class="flex flex-wrap gap-3 items-end">
        <div class="min-w-[220px] flex-1">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Buscar</label>
            <input type="text" wire:model.debounce.400ms="search"
                   placeholder="Título o descripción..."
                   class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10 focus:outline-none focus:ring-2 focus:ring-emerald-400">
        </div>

        <div class="min-w-[200px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Proyecto</label>
            <select wire:model="project_id"
                    class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10">
                <option value="">Todos</option>
                @foreach($projects as $p)
                    <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
                @endforeach
            </select>
        </div>

        <div class="min-w-[200px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Responsable</label>
            <select wire:model="assignee_id"
                    class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10">
                <option value="">Todos</option>
                @foreach($assignees as $u)
                    <option value="{{ $u['id'] }}">{{ $u['name'] }}</option>
                @endforeach
            </select>
        </div>

        <div class="min-w-[160px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Estado</label>
            <select wire:model="status"
                    class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10">
                <option value="">Todos</option>
                @foreach($columns as $state)
                    <option value="{{ $state }}">{{ $state }}</option>
                @endforeach
            </select>
        </div>

        <div class="min-w-[160px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Prioridad</label>
            <select wire:model="priority"
                    class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10">
                <option value="">Todas</option>
                @foreach($priorities as $prio)
                    <option value="{{ $prio }}">{{ $prio }}</option>
                @endforeach
            </select>
        </div>

        <div class="min-w-[140px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">&nbsp;</label>
            <button type="button"
                    wire:click="refreshBoard"
                    class="w-full h-10 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700">
                Filtrar
            </button>
        </div>

    </div>

    {{-- Métricas rápidas --}}
    <div class="grid sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach($columns as $col)
            @php $n = $totals[$col] ?? 0; @endphp
            <div class="rounded-xl bg-white border border-slate-200/60 p-3">
                <div class="text-xs text-slate-400">{{ $col }}</div>
                <div class="text-2xl font-semibold">{{ $n }}</div>
            </div>
        @endforeach
    </div>

    {{-- Kanban --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6 gap-4">
        @foreach($columns as $col)
            <div class="rounded-2xl bg-slate-50 border border-slate-200/70 p-3">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-sm font-semibold text-slate-600">{{ $col }}</h3>
                    <span class="text-xs text-slate-400">{{ $totals[$col] ?? 0 }}</span>
                </div>

                <div class="space-y-3">
                    @php $items = $this->getColumnItems($col); @endphp

                    @forelse($items as $t)
                        <div wire:key="task-{{ $t->id }}" class="rounded-xl bg-white border ring-1 {{ $this->ringForStatus($t->status) }} border-slate-200 p-3 shadow-sm overflow-visible min-h-[96px]">
                            <div class="flex items-start justify-between">
                                <div class="font-medium text-slate-700 break-words">
                                    {{ $t->title }}
                                </div>
                                <div class="flex items-center gap-1">
                                    {{-- Prioridad --}}
                                    <span class="text-[10px] px-2 py-0.5 rounded-full {{ $this->badgeForPriority($t->priority) }}">
                                        {{ $t->priority }}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-1 text-xs text-slate-500">
                                @php $assignees = $t->assignees->pluck('name'); @endphp
                                @if($assignees->isNotEmpty())
                                    <span class="inline-flex items-center gap-1">
                                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-slate-200 text-[10px] font-semibold">
                                            {{ strtoupper(mb_substr($assignees->first(),0,1)) }}
                                        </span>
                                        {{ $assignees->first() }}
                                        @if($assignees->count() > 1)
                                            <span class="text-[10px] text-slate-500">+{{ $assignees->count() - 1 }}</span>
                                        @endif
                                    </span>
                                @endif
                                ·
                                <span class="ml-1">Proyecto: {{ $t->project->name ?? '-' }}</span>
                                @if($t->due_date)
                                    · <span @class([
                                        'text-rose-600 font-semibold' => $t->is_overdue,
                                    ])>Vence: {{ $t->due_date->format('Y-m-d') }}</span>
                                @endif
                            </div>

                            <div class="mt-2">
                                <div class="h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-2 bg-emerald-500" style="width: {{ (int)$t->progress_pct }}%"></div>
                                </div>
                                <div class="mt-1 text-[11px] text-slate-500">{{ (int)$t->progress_pct }}% progreso</div>
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1 flex-wrap">
                                    {{-- mover anterior / siguiente: uso SVGs pequeños para consistencia --}}
                                    <button wire:click="movePrev({{ $t->id }})"
                                            title="Mover a la columna anterior"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-slate-50">
                                        <!-- Icono flecha izquierda -->
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                                    </button>
                                    <button wire:click="moveNext({{ $t->id }})"
                                            title="Mover a la columna siguiente"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-slate-50">
                                        <!-- Icono flecha derecha -->
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                    </button>
                                </div>
                                <div class="flex items-center gap-1 flex-wrap">
                                    <button wire:click="bumpSortUp({{ $t->id }})"
                                            title="Subir orden"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-slate-50">Arriba</button>
                                    <button wire:click="bumpSortDown({{ $t->id }})"
                                            title="Bajar orden"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-slate-50">Abajo</button>
                                    <button wire:click="openEdit({{ $t->id }})"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-slate-50">Editar</button>
                                    
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-xs text-slate-400 italic">Sin tareas en esta columna</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    {{-- Modal Crear/Editar --}}
    <div x-data="{ open: @entangle('modalOpen') }" x-show="open" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/40" @click="open=false"></div>

        <div class="relative w-full max-w-3xl rounded-2xl bg-white shadow-xl border border-slate-200">
            <div class="flex items-center justify-between border-b px-5 py-3">
                <h3 class="font-semibold text-slate-700">
                    {{ $edit_id ? 'Editar tarea' : 'Nueva tarea' }}
                </h3>
                <button class="text-slate-500 hover:text-slate-700" @click="open=false">&times;</button>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Proyecto</label>
                    <select wire:model="form_project_id" class="w-full rounded-lg border border-slate-300/70 px-3 py-2 h-10">
                        <option value="">Seleccione...</option>
                        @foreach($projects as $p)
                            <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
                        @endforeach
                    </select>
                    @error('form_project_id') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Título</label>
                    <input type="text" wire:model.defer="title" class="w-full rounded-lg border border-slate-300/70 px-3 py-2 h-10">
                    @error('title') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Descripción</label>
                    <textarea wire:model.defer="description" rows="3" class="w-full rounded-lg border border-slate-300/70 px-3 py-2"></textarea>
                    @error('description') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Estado</label>
                    <select wire:model="form_status" class="w-full rounded-lg border border-slate-300/70 px-3 py-2 h-10">
                        @foreach($columns as $state)
                            <option value="{{ $state }}">{{ $state }}</option>
                        @endforeach
                    </select>
                    @error('form_status') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Prioridad</label>
                    <select wire:model="form_priority" class="w-full rounded-lg border border-slate-300/70 px-3 py-2 h-10">
                        @foreach($priorities as $prio)
                            <option value="{{ $prio }}">{{ $prio }}</option>
                        @endforeach
                    </select>
                    @error('form_priority') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Inicio</label>
                    <input type="date" wire:model="start_date" class="w-full rounded-lg border border-slate-300/70 px-3 py-2 h-10">
                    @error('start_date') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Duración (días)</label>
                    <input type="number" min="0" wire:model="duration_days" class="w-full rounded-lg border border-slate-300/70 px-3 py-2 h-10">
                    @error('duration_days') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Vencimiento</label>
                    <input type="date" wire:model="due_date" class="w-full rounded-lg border border-slate-300/70 px-3 py-2 h-10">
                    @error('due_date') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Progreso (%)</label>
                    <input type="number" min="0" max="100" wire:model="progress_pct" class="w-full rounded-lg border border-slate-300/70 px-3 py-2 h-10">
                    @error('progress_pct') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

         

                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" wire:model="ready_for_calendar" class="rounded">
                        Listo para calendario
                    </label>
                </div>
            </div>

            <div class="border-t px-5 py-3 flex items-center justify-end gap-2">
                <button type="button" @click="open=false" class="px-4 py-2 rounded-lg border border-slate-300">
                    Cancelar
                </button>
                <button type="button" wire:click="save"
                        class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700">
                    Guardar
                </button>
            </div>
        </div>
    </div>
</div>

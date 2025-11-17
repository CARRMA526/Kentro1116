<div x-data class="space-y-4">

    {{-- Filtros / Encabezado --}}
    <div class="flex flex-wrap gap-3 items-end">
        <div class="min-w-[220px] flex-1">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Buscar</label>
            <input type="text" wire:model.debounce.400ms="search"
                   placeholder="T├¡tulo o descripci├│n..."
                   class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10 focus:outline-none focus:ring-2 focus:ring-emerald-400">
        </div>

        <div class="min-w-[220px]">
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
            <label class="block text-xs font-semibold text-slate-400 mb-1">Prioridad</label>
            <select wire:model="priority"
                    class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10">
                <option value="">Todas</option>
                @foreach($priorities as $prio)
                    <option value="{{ $prio }}">{{ $prio }}</option>
                @endforeach
            </select>
        </div>

        <div class="min-w-[160px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Tipo</label>
            <select wire:model="type"
                    class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10">
                <option value="">Todos</option>
                @foreach($types as $tKey => $tName)
                    <option value="{{ $tKey }}">{{ $tName }}</option>
                @endforeach
            </select>
        </div>

        <div class="ml-auto">
            <button wire:click="openCreate"
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 text-white px-4 py-2 h-10 hover:bg-emerald-700">
                + Nueva tarea
            </button>
        </div>
    </div>

    {{-- M├®tricas r├ípidas --}}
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
                        <div class="rounded-xl bg-white border ring-1 {{ $this->ringForStatus($t->status) }} border-slate-200 p-3 shadow-sm">
                            <div class="flex items-start justify-between">
                                <div class="font-medium text-slate-700">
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
                                @if($t->assignee)
                                    <span class="inline-flex items-center gap-1">
                                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-slate-200 text-[10px] font-semibold">
                                            {{ strtoupper(mb_substr($t->assignee->name,0,1)) }}
                                        </span>
                                        {{ $t->assignee->name }}
                                    </span>
                                    ┬À
                                @endif
                                <span>Proyecto: {{ $t->project->name ?? '-' }}</span>
                                @if($t->due_date)
                                    ┬À <span @class([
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
                                <div class="flex items-center gap-1">
                                    <button wire:click="movePrev({{ $t->id }})"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-slate-50">ÔùÇ</button>
                                    <button wire:click="moveNext({{ $t->id }})"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-slate-50">ÔûÂ</button>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button wire:click="bumpSortUp({{ $t->id }})"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-slate-50">Ôåæ</button>
                                    <button wire:click="bumpSortDown({{ $t->id }})"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-slate-50">Ôåô</button>
                                    <button wire:click="openEdit({{ $t->id }})"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-slate-50">Editar</button>
                                    <button wire:click="delete({{ $t->id }})"
                                            onclick="return confirm('┬┐Eliminar tarea?')"
                                            class="text-xs px-2 py-1 rounded-md border hover:bg-rose-50 text-rose-600">Eliminar</button>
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
                <button class="text-slate-500 hover:text-slate-700" @click="open=false">Ô£ò</button>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Proyecto</label>
                    <select wire:model="project_id" class="w-full rounded-lg border px-3 py-2 h-10">
                        <option value="">Seleccione...</option>
                        @foreach($projects as $p)
                            <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
                        @endforeach
                    </select>
                    @error('project_id') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">T├¡tulo</label>
                    <input type="text" wire:model.defer="title" class="w-full rounded-lg border px-3 py-2 h-10">
                    @error('title') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Descripci├│n</label>
                    <textarea wire:model.defer="description" rows="3"
                              class="w-full rounded-lg border px-3 py-2"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Estado</label>
                    <select wire:model="form_status" class="w-full rounded-lg border px-3 py-2 h-10">
                        @foreach($columns as $c)
                            <option value="{{ $c }}">{{ $c }}</option>
                        @endforeach
                    </select>
                    @error('form_status') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Prioridad</label>
                    <select wire:model="form_priority" class="w-full rounded-lg border px-3 py-2 h-10">
                        @foreach($priorities as $pr)
                            <option value="{{ $pr }}">{{ $pr }}</option>
                        @endforeach
                    </select>
                    @error('form_priority') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Tipo</label>
                    <select wire:model="form_type" class="w-full rounded-lg border px-3 py-2 h-10">
                        @foreach($types as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                    @error('form_type') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Responsable</label>
                    <select wire:model="form_assignee_id" class="w-full rounded-lg border px-3 py-2 h-10">
                        <option value="">Sin asignar</option>
                        @foreach($assignees as $u)
                            <option value="{{ $u['id'] }}">{{ $u['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Inicio</label>
                    <input type="date" wire:model="start_date" class="w-full rounded-lg border px-3 py-2 h-10">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Duraci├│n (d├¡as)</label>
                    <input type="number" min="0" wire:model="duration_days" class="w-full rounded-lg border px-3 py-2 h-10">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Vencimiento</label>
                    <input type="date" wire:model="due_date" class="w-full rounded-lg border px-3 py-2 h-10">
                    @error('due_date') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Progreso (%)</label>
                    <input type="number" min="0" max="100" wire:model="progress_pct" class="w-full rounded-lg border px-3 py-2 h-10">
                    @error('progress_pct') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Peso</label>
                    <input type="number" min="1" wire:model="weight" class="w-full rounded-lg border px-3 py-2 h-10">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Orden (sort)</label>
                    <input type="number" min="0" wire:model="sort" class="w-full rounded-lg border px-3 py-2 h-10">
                </div>

                <div class="md:col-span-2">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="ready_for_calendar" class="rounded">
                        Listo para calendario
                    </label>
                </div>
            </div>

            <div class="border-t px-5 py-3 flex items-center justify-end gap-2">
                <button @click="open=false" class="px-4 py-2 rounded-lg border">Cancelar</button>
                <button wire:click="save"
                        class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700">
                    Guardar
                </button>
            </div>
        </div>
    </div>
</div>

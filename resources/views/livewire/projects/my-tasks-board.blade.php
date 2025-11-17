 <div class="p-6">
    <div class="bg-white rounded-2xl shadow-soft border border-slate-200 p-4">
      
        <div x-data="kanban()" x-init="init()" class="space-y-4">

        @php
            $statusLabels = ['todo' => 'Por hacer', 'doing' => 'En progreso', 'done' => 'Realizado'];
        @endphp

     <h2 class="text-lg font-semibold">Panel de tareas personales para que puedas organizar tus actividades</h2>
    {{-- Filtros --}}
    <div class="flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[220px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Título o descripción</label>
            <input type="text" wire:model.defer="search"
                   placeholder="Buscar..."
                   class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10 focus:outline-none focus:ring-2 focus:ring-emerald-400">
        </div>

        <div class="min-w-[160px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Desde</label>
            <input type="date" wire:model.defer="date_from"
                   class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10 focus:outline-none focus:ring-2 focus:ring-emerald-400">
        </div>

        <div class="min-w-[160px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Hasta</label>
            <input type="date" wire:model.defer="date_to"
                   class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10 focus:outline-none focus:ring-2 focus:ring-emerald-400">
        </div>

        <div class="flex flex-wrap items-end gap-2 w-full sm:w-auto sm:ml-auto">
            <button type="button" wire:click="applyFilters"
                    class="h-10 px-4 rounded-lg bg-emerald-600 text-white font-medium hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-300 w-full sm:w-auto text-center">
                Aplicar
            </button>

            <button type="button" wire:click="resetFilters"
                    class="h-10 px-4 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-200 w-full sm:w-auto text-center">
                Limpiar
            </button>

            <button type="button" wire:click="openCreate"
                    class="h-10 px-4 rounded-lg bg-sky-600 text-white font-medium hover:bg-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-300 w-full sm:w-auto text-center">
                Nueva tarea
            </button>
        </div>
    </div>

    {{-- Tablero --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- TODO --}}
        <section wire:key="col-todo" class="rounded-xl border border-slate-200 bg-slate-50">
            <header class="px-3 py-2 border-b bg-white rounded-t-xl font-semibold flex items-center justify-between">
                <span>Por hacer</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 border">{{ $columns['todo']->count() }}</span>
            </header>

            <div class="p-3 min-h-[280px] space-y-3"
                 @dragover.prevent
                 @drop.prevent="onDrop($event, 'todo')">
                @forelse($columns['todo'] as $t)
                    <article wire:key="mytask-{{ $t->id }}"
                             class="rounded-lg bg-white border border-slate-200 p-3 shadow-sm hover:shadow transition"
                             draggable="true"
                             @dragstart.stop="onDragStart($event, {{ $t->id }})"
                             @dragend="onDragEnd($event)">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-medium">{{ $t->title }}</h3>
                                <div class="text-xs text-slate-500">{{ $t->date?->format('Y-m-d') }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="text-xs px-2 py-0.5 rounded border bg-white hover:bg-slate-50"
                                        wire:click="openEdit({{ $t->id }})">Editar</button>
                                <button type="button" class="text-xs px-2 py-0.5 rounded border bg-white hover:bg-rose-50 text-rose-600"
                                        x-on:click.prevent="if(confirm('¿Eliminar esta tarea?')) $wire.delete({{ $t->id }})">
                                    Eliminar
                                </button>
                            </div>
                        </div>

                        @if($t->due_date)
                            <div class="text-xs text-slate-500 mt-1">Vence: {{ $t->due_date->format('Y-m-d') }}</div>
                        @endif

                        @if(filled($t->description))
                            <div class="mt-2">
                                <div class="text-xs text-slate-500">Descripción</div>
                                <div class="mt-1 text-sm whitespace-pre-line bg-slate-50 border border-slate-200 rounded p-2 max-h-32 overflow-auto">
                                    {{ $t->description }}
                                </div>
                            </div>
                        @endif

                        <div class="mt-2">
                            <details>
                                <summary class="text-xs text-emerald-600 cursor-pointer">Agregar nota a descripción</summary>
                                <div class="mt-2">
                                    <textarea x-ref="note_{{ $t->id }}" class="w-full rounded border p-2 text-sm"
                                              rows="2" placeholder="Escribe la nota..."></textarea>
                                    <button type="button" class="mt-2 px-3 py-1.5 text-sm rounded-lg bg-emerald-600 text-white"
                                            @click="$wire.addDescriptionNote({{ $t->id }}, $refs.note_{{ $t->id }}.value); $refs.note_{{ $t->id }}.value='';">
                                        Guardar nota
                                    </button>
                                </div>
                            </details>
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-slate-400">Sin tareas</p>
                @endforelse
            </div>
        </section>

        {{-- DOING --}}
        <section wire:key="col-doing" class="rounded-xl border border-slate-200 bg-slate-50">
            <header class="px-3 py-2 border-b bg-white rounded-t-xl font-semibold flex items-center justify-between">
                <span>Haciendo</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 border">{{ $columns['doing']->count() }}</span>
            </header>

            <div class="p-3 min-h-[280px] space-y-3"
                 @dragover.prevent
                 @drop.prevent="onDrop($event, 'doing')">
                @forelse($columns['doing'] as $t)
                    <article wire:key="mytask-{{ $t->id }}"
                             class="rounded-lg bg-white border border-slate-200 p-3 shadow-sm hover:shadow transition"
                             draggable="true"
                             @dragstart.stop="onDragStart($event, {{ $t->id }})"
                             @dragend="onDragEnd($event)">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-medium">{{ $t->title }}</h3>
                                <div class="text-xs text-slate-500">{{ $t->date?->format('Y-m-d') }}</div>
                                <span class="text-xs px-2 py-0.5 rounded-full border bg-slate-100 text-slate-700">
                                    {{ $statusLabels[$t->status] ?? ucfirst($t->status) }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="text-xs px-2 py-0.5 rounded border bg-white hover:bg-slate-50"
                                        wire:click="openEdit({{ $t->id }})">Editar</button>
                                <button type="button" class="text-xs px-2 py-0.5 rounded border bg-white hover:bg-rose-50 text-rose-600"
                                        x-on:click.prevent="if(confirm('¿Eliminar esta tarea?')) $wire.delete({{ $t->id }})">
                                    Eliminar
                                </button>
                            </div>
                        </div>

                        @if($t->due_date)
                            <div class="text-xs text-slate-500 mt-1">Vence: {{ $t->due_date->format('Y-m-d') }}</div>
                        @endif

                        @if(filled($t->description))
                            <div class="mt-2">
                                <div class="text-xs text-slate-500">Descripción</div>
                                <div class="mt-1 text-sm whitespace-pre-line bg-slate-50 border border-slate-200 rounded p-2 max-h-32 overflow-auto">
                                    {{ $t->description }}
                                </div>
                            </div>
                        @endif

                        <div class="mt-2">
                            <details>
                                <summary class="text-xs text-emerald-600 cursor-pointer">Agregar nota a descripción</summary>
                                <div class="mt-2">
                                    <textarea x-ref="note_{{ $t->id }}" class="w-full rounded border p-2 text-sm"
                                              rows="2" placeholder="Escribe la nota..."></textarea>
                                    <button type="button" class="mt-2 px-3 py-1.5 text-sm rounded-lg bg-emerald-600 text-white"
                                            @click="$wire.addDescriptionNote({{ $t->id }}, $refs.note_{{ $t->id }}.value); $refs.note_{{ $t->id }}.value='';">
                                        Guardar nota
                                    </button>
                                </div>
                            </details>
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-slate-400">Sin tareas</p>
                @endforelse
            </div>
        </section>

        {{-- DONE --}}
        <section wire:key="col-done" class="rounded-xl border border-slate-200 bg-slate-50">
            <header class="px-3 py-2 border-b bg-white rounded-t-xl font-semibold flex items-center justify-between">
                <span>Realizado</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 border">{{ $columns['done']->count() }}</span>
            </header>

            <div class="p-3 min-h-[280px] space-y-3"
                 @dragover.prevent
                 @drop.prevent="onDrop($event, 'done')">
                @forelse($columns['done'] as $t)
                    <article wire:key="mytask-{{ $t->id }}"
                             class="rounded-lg bg-white border border-slate-200 p-3 shadow-sm hover:shadow transition"
                             draggable="true"
                             @dragstart.stop="onDragStart($event, {{ $t->id }})"
                             @dragend="onDragEnd($event)">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-medium">{{ $t->title }}</h3>
                                <div class="text-xs text-slate-500">{{ $t->date?->format('Y-m-d') }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="text-xs px-2 py-0.5 rounded border bg-white hover:bg-slate-50"
                                        wire:click="openEdit({{ $t->id }})">Editar</button>
                                <button type="button" class="text-xs px-2 py-0.5 rounded border bg-white hover:bg-rose-50 text-rose-600"
                                        x-on:click.prevent="if(confirm('¿Eliminar esta tarea?')) $wire.delete({{ $t->id }})">
                                    Eliminar
                                </button>
                            </div>
                        </div>

                        @if(filled($t->description))
                            <div class="mt-2">
                                <div class="text-xs text-slate-500">Descripción</div>
                                <div class="mt-1 text-sm whitespace-pre-line bg-slate-50 border border-slate-200 rounded p-2 max-h-32 overflow-auto">
                                    {{ $t->description }}
                                </div>
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-slate-400">Sin tareas</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Loading --}}
    <div wire:loading.delay
         class="fixed bottom-4 right-4 text-xs px-3 py-1.5 rounded-full bg-slate-800 text-white/90 shadow">
        Actualizando…
    </div>

    {{-- Modal Crear/Editar --}}
    <div
        x-cloak
        x-data="{ open: @entangle('modalOpen').live }"
        x-show="open"
        x-trap.noscroll="open"
        x-transition.opacity
        class="fixed inset-0 z-50 grid place-items-center bg-black/40 p-4"
        @keydown.escape.window="open = false"
        aria-modal="true" role="dialog"
    >
        <div x-transition.scale
             class="w-full max-w-xl rounded-xl bg-white shadow-lg">
            <div class="px-5 py-3 border-b flex items-center justify-between">
                <h3 class="font-semibold text-slate-800">
                    {{ $editingId ? 'Editar tarea' : 'Nueva tarea' }}
                </h3>
                <button type="button" class="text-slate-500 hover:text-slate-700" @click="open=false" aria-label="Cerrar">✕</button>
            </div>

            <div class="p-5 space-y-3">
                <div>
                    <label class="text-sm text-slate-600">Título</label>
                    <input type="text" wire:model.defer="title"
                           class="mt-1 w-full rounded-lg border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    <x-input-error for="title" class="mt-1"/>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="text-sm text-slate-600">Fecha</label>
                        <input type="date" wire:model.defer="date"
                               class="mt-1 w-full rounded-lg border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        <x-input-error for="date" class="mt-1"/>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Vence</label>
                        <input type="date" wire:model.defer="due_date"
                               class="mt-1 w-full rounded-lg border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        <x-input-error for="due_date" class="mt-1"/>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="text-sm text-slate-600">Estado</label>
                        <select wire:model.defer="status"
                                class="mt-1 w-full rounded-lg border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <option value="todo">Por hacer</option>
                            <option value="doing">Haciendo</option>
                            <option value="done">Realizado</option>
                        </select>
                        <x-input-error for="status" class="mt-1"/>
                    </div>
                </div>

                <div>
                    <label class="text-sm text-slate-600">Descripción</label>
                    <textarea rows="4" wire:model.defer="description"
                              class="mt-1 w-full rounded-lg border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-400"></textarea>
                    <x-input-error for="description" class="mt-1"/>
                </div>
            </div>

            <div class="px-5 py-3 border-t bg-slate-50 flex items-center justify-end gap-2 rounded-b-xl">
                <button type="button" class="px-4 py-2 rounded-lg border bg-white hover:bg-slate-50"
                        @click="open=false">Cancelar</button>
                <button type="button" class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700"
                        wire:click="save">Guardar</button>
            </div>
        </div>
    </div>

    {{-- Alpine DnD --}}
    <script>
        function kanban(){
            return {
                draggedId: null,
                draggedElement: null,
                init(){},
                onDragStart(e, id){
                    this.draggedId = id;
                    this.draggedElement = e.currentTarget;
                    e.dataTransfer.effectAllowed = 'move';
                    this.draggedElement.classList.add('opacity-50', 'border-emerald-400');
                },
                onDragEnd(){
                    if (this.draggedElement) {
                        this.draggedElement.classList.remove('opacity-50', 'border-emerald-400');
                    }
                    this.draggedId = null;
                    this.draggedElement = null;
                },
                onDrop(e, column){
                    e.preventDefault();
                    if(!this.draggedId) return;
                    const dropZone = e.currentTarget;
                    dropZone.classList.add('bg-emerald-50');
                    this.$wire.moveTo(column, this.draggedId).then(() => {
                        setTimeout(() => dropZone.classList.remove('bg-emerald-50'), 400);
                    });
                    this.onDragEnd();
                }
            }
        }
    </script>
</div>


    </div>
  </div>

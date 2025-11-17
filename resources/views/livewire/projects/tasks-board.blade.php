<div
    x-data="kanban()"
    x-init="init()"
    class="space-y-4"
>

 <h2 class="text-lg font-semibold">Panel de tareas de proyectos asignadas</h2>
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

        <div class="flex-1 min-w-[220px]">
            <label class="block text-xs font-semibold text-slate-400 mb-1">Proyecto</label>
            <select wire:model.defer="project_id"
                    class="w-full rounded-lg border border-slate-300/40 bg-white/70 px-3 py-2 h-10 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <option value="">Todos mis proyectos</option>
                @foreach($this->myProjectOptions as $pid => $pname)
                    <option value="{{ $pid }}">{{ $pname }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button
                type="button"
                wire:click="applyFilters"
                class="h-10 px-4 rounded-lg bg-emerald-600 text-white font-medium hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-300">
                Aplicar
            </button>

            <button
                type="button"
                wire:click="resetFilters"
                class="h-10 px-4 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-200">
                Limpiar
            </button>
        </div>
    </div>

    {{-- Tablero --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Por hacer --}}
        <section class="rounded-xl border border-slate-200 bg-slate-50">
            <header class="px-3 py-2 border-b bg-white rounded-t-xl font-semibold flex items-center justify-between">
                <span>Por hacer</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 border">{{ $columns['todo']->count() }}</span>
            </header>

            <div class="p-3 min-h-[280px] space-y-3"
                 @dragover.prevent
                 @drop.prevent="onDrop($event, 'todo')">
                @forelse($columns['todo'] as $t)
                    <article
                        wire:key="task-{{ $t->id }}"
                        class="rounded-lg bg-white border border-slate-200 p-3 shadow-sm hover:shadow transition"
                        draggable="true"
                        @dragstart="onDragStart($event, {{ $t->id }})"
                        @dragend="onDragEnd($event)"
                    >
                        <div class="flex items-center justify-between">
                            <h3 class="font-medium">{{ $t->title }}</h3>
                            <span class="text-xs px-2 py-0.5 rounded-full border
                                    @class([
                                        'bg-rose-50 text-rose-700'   => $t->priority === 'Crítica',
                                        'bg-amber-50 text-amber-700' => $t->priority === 'Alta',
                                        'bg-sky-50 text-sky-700'     => $t->priority === 'Media',
                                        'bg-slate-100 text-slate-700'=> $t->priority === 'Baja',
                                    ])">
                                {{ $t->priority }}
                            </span>
                        </div>

                        @if($t->assignee)
                            <div class="mt-1 text-xs text-slate-500">Asignado: {{ $t->assignee->name }}</div>
                        @endif
                        @if($t->due_date)
                            <div class="text-xs text-slate-500">Vence: {{ $t->due_date->format('Y-m-d') }}</div>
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
                                    <button
                                        class="mt-2 px-3 py-1.5 text-sm rounded-lg bg-emerald-600 text-white"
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

        {{-- Haciendo --}}
        <section class="rounded-xl border border-slate-200 bg-slate-50">
            <header class="px-3 py-2 border-b bg-white rounded-t-xl font-semibold flex items-center justify-between">
                <span>Haciendo</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 border">{{ $columns['doing']->count() }}</span>
            </header>

            <div class="p-3 min-h-[280px] space-y-3"
                 @dragover.prevent
                 @drop.prevent="onDrop($event, 'doing')">
                @forelse($columns['doing'] as $t)
                    <article
    wire:key="task-{{ $t->id }}"
    class="rounded-lg bg-white border border-slate-200 p-3 shadow-sm hover:shadow transition"
    draggable="true"
    @dragstart="onDragStart($event, {{ $t->id }})"
    @dragend="onDragEnd($event)"
>
    <div class="flex items-center justify-between">
        <h3 class="font-medium">{{ $t->title }}</h3>

        <!-- Etiqueta actual para consistencia visual -->
        <span class="text-xs px-2 py-0.5 rounded-full border
    {{ $t->status === 'Retrasada' ? ' bg-rose-50 text-rose-700 border-rose-200' : '' }}
    {{ $t->status === 'Cancelada' ? ' bg-purple-50 text-purple-700 border-purple-200' : '' }}
    {{ !in_array($t->status, ['Retrasada','Cancelada']) ? ' bg-slate-100 text-slate-700 border-slate-200' : '' }}"
>
    {{ $t->status }}
</span>
    </div>

    @if($t->assignee)
        <div class="mt-1 text-xs text-slate-500">Asignado: {{ $t->assignee->name }}</div>
    @endif
    @if($t->due_date)
        <div class="text-xs text-slate-500">Vence: {{ $t->due_date->format('Y-m-d') }}</div>
    @endif

    <!-- ⬇️ Nuevo: Select "Estado" visible solo en Haciendo -->
    <div class="mt-3">
        <label class="block text-[10px] text-slate-500 mb-1">Estado</label>
        <select
            class="w-full h-9 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400"
            wire:change="updateStatus({{ $t->id }}, $event.target.value)"
            wire:loading.attr="disabled"
            wire:target="updateStatus"
        >
            @php
                $opts = ['En Progreso','En pruebas','Retrasada','Cancelada'];
            @endphp
            @foreach($opts as $opt)
                <option value="{{ $opt }}" @selected($t->status === $opt)>{{ $opt }}</option>
            @endforeach
        </select>
        <div class="text-[11px] text-slate-400 mt-1" wire:loading wire:target="updateStatus">
            Actualizando estado…
        </div>
    </div>
    <!-- ⬆️ Fin nuevo -->

    <div class="mt-3"
         wire:ignore
         x-data="{ p: {{ (int)($t->progress_pct ?? 0) }}, saving:false }">

        <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
            <span>% Avance</span>
            <span x-text="`${p}%`"></span>
        </div>

        <div class="w-full h-2 bg-slate-100 rounded">
            <div class="h-2 bg-emerald-600 rounded" :style="`width:${p}%;`"></div>
        </div>

        <input type="range"
               min="0" max="100" step="1"
               x-model.number="p"
               @change="saving=true; $wire.updateProgress({{ $t->id }}, p).then(() => saving=false)"
               class="w-full mt-2 cursor-pointer">

        <div class="text-[11px] text-slate-400 mt-1" x-show="saving">Guardando…</div>
    </div>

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
                <button
                    class="mt-2 px-3 py-1.5 text-sm rounded-lg bg-emerald-600 text-white"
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

        {{-- Realizado --}}
        <section class="rounded-xl border border-slate-200 bg-slate-50">
            <header class="px-3 py-2 border-b bg-white rounded-t-xl font-semibold flex items-center justify-between">
                <span>Realizado</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 border">{{ $columns['done']->count() }}</span>
            </header>

            <div class="p-3 min-h-[280px] space-y-3"
                 @dragover.prevent
                 @drop.prevent="onDrop($event, 'done')">
                @forelse($columns['done'] as $t)
                    <article
                        wire:key="task-{{ $t->id }}"
                        class="rounded-lg bg-white border border-slate-200 p-3 shadow-sm hover:shadow transition"
                        draggable="true"
                        @dragstart="onDragStart($event, {{ $t->id }})"
                        @dragend="onDragEnd($event)"
                    >
                        <div class="flex items-center justify-between">
                            <h3 class="font-medium">{{ $t->title }}</h3>
                            <span class="text-xs px-2 py-0.5 rounded-full border bg-emerald-50 text-emerald-700">
                                {{ $t->status }}
                            </span>
                        </div>

                        @if($t->assignee)
                            <div class="mt-1 text-xs text-slate-500">Asignado: {{ $t->assignee->name }}</div>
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
                                    <button
                                        class="mt-2 px-3 py-1.5 text-sm rounded-lg bg-emerald-600 text-white"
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
    </div>

    {{-- Estado de carga global sutil --}}
    <div wire:loading.delay class="fixed bottom-4 right-4 text-xs px-3 py-1.5 rounded-full bg-slate-800 text-white/90 shadow">
        Actualizando…
    </div>

    {{-- Alpine: DnD --}}
    <script>
        function kanban(){
    return {
        draggedId: null,
        draggedElement: null,
        init(){},
        onDragStart(e, id){
            this.draggedId = id;
            this.draggedElement = e.target;
            e.dataTransfer.effectAllowed = 'move';
            e.target.classList.add('opacity-50', 'border-emerald-400');
        },
        onDragEnd(e){
            if (this.draggedElement) {
                this.draggedElement.classList.remove('opacity-50', 'border-emerald-400');
            }
            this.draggedId = null;
            this.draggedElement = null;
        },
        onDrop(e, column){
            e.preventDefault();
            if(!this.draggedId) return;
            
            // Feedback visual inmediato
            const dropZone = e.currentTarget;
            dropZone.classList.add('bg-emerald-50');
            
            // Llamar a Livewire
            this.$wire.moveTo(column, this.draggedId).then(() => {
                // Remover feedback visual después de la actualización
                setTimeout(() => {
                    dropZone.classList.remove('bg-emerald-50');
                }, 500);
            });
            
            this.draggedId = null;
            if (this.draggedElement) {
                this.draggedElement.classList.remove('opacity-50', 'border-emerald-400');
                this.draggedElement = null;
            }
        }
    }
}
    </script>
</div>

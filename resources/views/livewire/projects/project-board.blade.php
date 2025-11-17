<div class="p-4 md:p-6" x-data>
  {{-- Cabecera --}}
  <div class="mb-4 flex flex-wrap items-center gap-3 justify-between">
    <h1 class="text-xl md:text-2xl font-semibold text-slate-800">
      Planificador de Proyectos: <span class="text-emerald-700">{{ $project->name }}</span>
    </h1>
    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto sm:justify-end">
      @if($canManage)
        <button type="button"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-300"
                wire:click="openStageModal">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4v16M4 12h16"/></svg>
          Agregar etapa
        </button>
      @endif
      <button type="button"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-slate-300"
              wire:click="back">← Volver</button>
    </div>
  </div>

  {{-- Aviso acceso / creador --}}
  @if(!$canManage)
    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-amber-700 text-sm">
      Acceso limitado. Solo el creador o el rol root pueden administrar este proyecto.
    </div>
  @else
    <p class="text-slate-600 text-sm mb-4">Creador: {{ $project->owner->name ?? '—' }}</p>
  @endif

  {{-- Columnas de etapas --}}
  <div class="flex gap-4 overflow-x-auto pb-2">
    @forelse($stages as $stage)
      <div class="bg-white rounded-xl shadow border border-slate-200 min-w-[320px] max-w-[320px] flex flex-col">
        {{-- Header de etapa --}}
        <div class="px-3 py-2 rounded-t-xl text-white bg-emerald-700 flex flex-wrap items-center gap-2 justify-between">
          <div class="flex flex-wrap items-center gap-2 min-w-0">
            <span class="font-medium text-sm whitespace-normal break-words min-w-0">
              {{ $stage->title }}
            </span>
            @if(!is_null($stage->weight_pct))
              <span class="shrink-0 text-[11px] bg-white/20 px-2 py-0.5 rounded-full">
                {{ $stage->weight_pct }}%
              </span>
            @endif
          </div>
          <a href="{{ route('cases.index') }}" class="btn">Seguimiento de casos</a>

          @if($canManage)
            <div class="flex items-center gap-1 w-full sm:w-auto sm:ml-auto">
              <button type="button"
                      class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded bg-blue-800 text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300"
                      wire:click="openTaskModal({{ $stage->id }})">
                + Crear tarea
              </button>
              <button type="button"
                      class="text-xs px-2 py-1 rounded bg-emerald-100 text-emerald-700 hover:bg-emerald-200"
                      wire:click="openStageModal({{ $stage->id }})">Editar</button>
              <button type="button"
                      class="text-xs px-2 py-1 rounded bg-rose-100 text-rose-700 hover:bg-rose-200"
                      x-on:click.prevent="confirm('¿Eliminar esta etapa y sus tareas?') && $wire.deleteStage({{ $stage->id }})">
                Eliminar
              </button>
            </div>
          @endif
        </div>

        {{-- Meta de etapa --}}
        <div class="p-3 text-xs text-slate-600">
          <div class="flex justify-between">
            <span>Inicio: {{ $stage->start_date ? \Illuminate\Support\Carbon::parse($stage->start_date)->format('d/m/Y') : '—' }}</span>
            <span>Vence: {{ $stage->due_date ? \Illuminate\Support\Carbon::parse($stage->due_date)->format('d/m/Y') : '—' }}</span>
          </div>
          @if($stage->description)
            <div class="mt-1 italic text-slate-500">{{ $stage->description }}</div>
          @endif
        </div>

        {{-- Listado de tareas como cards --}}
        <div class="p-3 text-sm text-slate-600">
          @php $tasks = collect($stage->tasks ?? []); @endphp

          @if($tasks->isEmpty())
            <div class="text-center italic py-8">Sin tareas</div>
          @else
            <div class="space-y-3">
              @foreach($tasks as $t)
                <div class="border rounded-lg p-3 hover:shadow-sm">
                  <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                      <div class="text-[12px] text-slate-500">
                        {{ $t->start_date ? \Illuminate\Support\Carbon::parse($t->start_date)->format('d/m/Y') : '—' }}
                        –
                        {{ $t->due_date ? \Illuminate\Support\Carbon::parse($t->due_date)->format('d/m/Y') : '—' }}
                      </div>
                      <div class="font-medium text-slate-800 truncate">{{ $t->title }}</div>

                      <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                        <span class="inline-flex rounded-full px-2 py-0.5 border
                          @class([
                            'bg-slate-50 text-slate-700 border-slate-200'=> $t->priority==='Baja' || empty($t->priority),
                            'bg-sky-50 text-sky-700 border-sky-200'      => $t->priority==='Media',
                            'bg-amber-50 text-amber-700 border-amber-200'=> $t->priority==='Alta',
                            'bg-rose-50 text-rose-700 border-rose-200'   => $t->priority==='Crítica',
                          ])">{{ $t->priority ?? '—' }}</span>

                        <span class="inline-flex rounded-full px-2 py-0.5 border
                          @class([
                            'bg-emerald-50 text-emerald-700 border-emerald-200' => in_array($t->status,['Pendiente','En Progreso','En pruebas']),
                            'bg-slate-50 text-slate-700 border-slate-200'       => !in_array($t->status,['Pendiente','En Progreso','En pruebas']),
                          ])">{{ $t->status }}</span>

                        {{-- Múltiples responsables --}}
                        @if(!empty($t->assignees) && $t->assignees->isNotEmpty())
                          @foreach($t->assignees as $ass)
                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 bg-slate-50 text-slate-700 border border-slate-200">
                              <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 14a4 4 0 10-8 0v3h8v-3zM12 7a3 3 0 110 6 3 3 0 010-6z"/>
                              </svg>
                              {{ $ass->name }}
                            </span>
                          @endforeach
                        @endif
                      </div>
                    </div>

                    @if($canManage)
                      <div class="shrink-0 flex items-center gap-1">
                        <button type="button"
                                class="text-xs px-2 py-1 rounded bg-emerald-100 text-emerald-700 hover:bg-emerald-200"
                                wire:click="openTaskModal({{ $stage->id }}, {{ $t->id }})">Editar</button>
                        <button type="button"
                                class="text-xs px-2 py-1 rounded bg-rose-100 text-rose-700 hover:bg-rose-200"
                                x-on:click.prevent="confirm('¿Eliminar esta tarea?') && $wire.deleteTask({{ $t->id }})">
                          Eliminar
                        </button>
                      </div>
                    @endif
                  </div>

                  @php $p = (int) max(0, min(100, $t->progress_pct ?? 0)); @endphp
                  <div class="mt-2">
                    <div class="h-2 rounded bg-slate-100 overflow-hidden">
                      <div class="h-2 bg-emerald-600" style="width: {{ $p }}%"></div>
                    </div>
                    <div class="mt-1 text-xs text-slate-600">{{ $p }}%</div>
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>
    @empty
      <div class="text-sm text-slate-600">No hay etapas para este proyecto.</div>
    @endforelse
  </div>

  @php
    $userOptions = collect($users ?? [])
      ->map(fn($u)=>['id'=>(int)$u['id'],'label'=>$u['name']])
      ->values();

    $predOptions = collect($predecessorOptions ?? [])
      ->map(fn($t)=>['id'=>(int)$t->id,'label'=>$t->title])
      ->values();
  @endphp

  {{-- Modal Tarea (crear) --}}
  <div x-cloak x-data="{ open: @entangle('taskModal') }"
       x-show="open"
       x-effect="$watch('open', value => { if (!value) window.dispatchEvent(new CustomEvent('project-modal-closed')) })"
       class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
    <div class="bg-white w-full max-w-5xl rounded-lg shadow p-6" @click.away="open=false">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold">Nueva tarea</h3>
        <button class="text-gray-500" @click="open=false">×</button>
      </div>

      <div class="grid grid-cols-12 gap-4">
        {{-- Etapa --}}
        @php
  $stageTitle = optional($stages->firstWhere('id', $task_milestone_id))->title;
@endphp
<div class="col-span-12 md:col-span-4">
  <label class="text-sm">Etapa</label>
  <div class="w-full border rounded px-2 py-2 bg-slate-50 text-slate-700">
    {{ $stageTitle ?? '—' }}
  </div>
  {{-- Mantener el valor en el estado de Livewire --}}
  <input type="hidden" wire:model="task_milestone_id">
  @error('task_milestone_id')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
</div>
<div class="col-span-8">
          <label class="text-sm">Título <span class="text-rose-600">*</span></label>
          <input type="text" class="w-full border rounded px-2 py-1" wire:model.defer="task_title" placeholder="Ej. Definir requisitos">
          @error('task_title')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>

        @php
          $selectedAssignees = array_map('intval', $task_assignee_ids ?? []);
          $selectedPredecessors = array_map('intval', $task_predecessor_ids ?? []);
        @endphp

        {{-- Responsables (TomSelect) --}}
        <div class="col-span-12 md:col-span-6">
          <label class="text-sm">Responsables</label>
          <div class="relative" wire:ignore data-tom-wrapper="assignees">
            <select
              multiple
              class="tom-select w-full"
              data-tom-select="assignees"
              data-wire-model="task_assignee_ids"
              data-placeholder="Buscar…"
            >
              @foreach($userOptions as $opt)
                <option value="{{ $opt['id'] }}"
                        @if(in_array($opt['id'], $selectedAssignees, true)) selected @endif>
                  {{ $opt['label'] }}
                </option>
              @endforeach
            </select>
          </div>
          @error('task_assignee_ids')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>

        {{-- Predecesoras (TomSelect) --}}
        <div class="col-span-12 md:col-span-6">
          <label class="text-sm">Predecesoras</label>
          <div class="relative" wire:ignore data-tom-wrapper="predecessors">
            <select
              multiple
              class="tom-select w-full"
              data-tom-select="predecessors"
              data-wire-model="task_predecessor_ids"
              data-placeholder="Buscar…"
            >
              @foreach($predOptions as $opt)
                <option value="{{ $opt['id'] }}"
                        @if(in_array($opt['id'], $selectedPredecessors, true)) selected @endif>
                  {{ $opt['label'] }}
                </option>
              @endforeach
            </select>
          </div>
          @error('task_predecessor_ids')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>

        {{-- Descripción --}}
        <div class="col-span-12">
          <label class="text-sm">Descripción</label>
          <textarea rows="3" class="w-full border rounded px-2 py-1" wire:model.defer="task_description"></textarea>
        </div>

        {{-- Fechas y progreso --}}
        <div class="col-span-12 md:col-span-3">
          <label class="text-sm">Inicio</label>
          <input type="date" class="w-full border rounded px-2 py-1" wire:model.defer="task_start_date">
        </div>
        <div class="col-span-12 md:col-span-3">
          <label class="text-sm">Duración (días)</label>
          <input type="number" min="0" max="365" class="w-full border rounded px-2 py-1" wire:model.defer="task_duration_days">
          @error('task_duration_days')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>
        <div class="col-span-12 md:col-span-3">
          <label class="text-sm">Vence</label>
          <input type="date" class="w-full border rounded px-2 py-1" wire:model.defer="task_due_date">
          @error('task_due_date')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>
  

        {{-- Estado / Prioridad / Tipo --}}
        
        <div class="col-span-12 md:col-span-3">
          <label class="text-sm">Prioridad</label>
          <select class="w-full border rounded px-2 py-1" wire:model.defer="task_priority">
            @foreach($priorityOptions as $opt)
              <option value="{{ $opt }}">{{ $opt }}</option>
            @endforeach
          </select>
        </div>
      
      </div>

      <div class="mt-6 flex justify-end gap-2">
        <button class="px-3 py-2 border rounded" @click="open=false">Cancelar</button>
        <button class="px-3 py-2 bg-emerald-600 text-white rounded"
                wire:click="saveTask" wire:loading.attr="disabled">
          <span wire:loading.remove>Guardar</span>
          <span wire:loading>Guardando…</span>
        </button>
      </div>
    </div>
  </div>

  {{-- Modal Tarea (editar) --}}
  <div x-cloak x-data="{ open: @entangle('taskEditModal') }"
       x-show="open"
       x-effect="$watch('open', value => { if (!value) window.dispatchEvent(new CustomEvent('project-edit-modal-closed')) })"
       class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
    <div class="bg-white w-full max-w-5xl rounded-lg shadow p-6" @click.away="open=false">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold">Editar tarea</h3>
        <button class="text-gray-500" @click="open=false">×</button>
      </div>

      <div class="grid grid-cols-12 gap-4">
        {{-- Etapa --}}
        <div class="col-span-12 md:col-span-4">
          <label class="text-sm">Etapa</label>
          <div class="w-full border rounded px-2 py-2 bg-slate-50 text-slate-700">
            {{ $stageTitle ?? '—' }}
          </div>
          <input type="hidden" wire:model="task_milestone_id">
          @error('task_milestone_id')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>
        <div class="col-span-8">
          <label class="text-sm">Título <span class="text-rose-600">*</span></label>
          <input type="text" class="w-full border rounded px-2 py-1" wire:model.defer="task_title" placeholder="Ej. Definir requisitos">
          @error('task_title')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>

        {{-- Responsables (TomSelect) --}}
        <div class="col-span-12 md:col-span-6">
          <label class="text-sm">Responsables</label>
          <div class="relative" wire:ignore data-tom-wrapper="edit-assignees">
            <select
              multiple
              class="tom-select w-full"
              data-tom-select-edit="assignees"
              data-wire-model="task_assignee_ids"
              data-placeholder="Buscar…"
            >
              @foreach($userOptions as $opt)
                <option value="{{ $opt['id'] }}"
                        @if(in_array($opt['id'], $selectedAssignees, true)) selected @endif>
                  {{ $opt['label'] }}
                </option>
              @endforeach
            </select>
          </div>
          @error('task_assignee_ids')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>

        {{-- Predecesoras (TomSelect) --}}
        <div class="col-span-12 md:col-span-6">
          <label class="text-sm">Predecesoras</label>
          <div class="relative" wire:ignore data-tom-wrapper="edit-predecessors">
            <select
              multiple
              class="tom-select w-full"
              data-tom-select-edit="predecessors"
              data-wire-model="task_predecessor_ids"
              data-placeholder="Buscar…"
            >
              @foreach($predOptions as $opt)
                <option value="{{ $opt['id'] }}"
                        @if(in_array($opt['id'], $selectedPredecessors, true)) selected @endif>
                  {{ $opt['label'] }}
                </option>
              @endforeach
            </select>
          </div>
          @error('task_predecessor_ids')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>

        {{-- Descripción --}}
        <div class="col-span-12">
          <label class="text-sm">Descripción</label>
          <textarea rows="3" class="w-full border rounded px-2 py-1" wire:model.defer="task_description"></textarea>
        </div>

        {{-- Fechas y progreso --}}
        <div class="col-span-12 md:col-span-3">
          <label class="text-sm">Inicio</label>
          <input type="date" class="w-full border rounded px-2 py-1" wire:model.defer="task_start_date">
        </div>
        <div class="col-span-12 md:col-span-3">
          <label class="text-sm">Duración (días)</label>
          <input type="number" min="0" max="365" class="w-full border rounded px-2 py-1" wire:model.defer="task_duration_days">
          @error('task_duration_days')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>
        <div class="col-span-12 md:col-span-3">
          <label class="text-sm">Vence</label>
          <input type="date" class="w-full border rounded px-2 py-1" wire:model.defer="task_due_date">
          @error('task_due_date')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>
        

        
        <div class="col-span-12 md:col-span-3">
          <label class="text-sm">Prioridad</label>
          <select class="w-full border rounded px-2 py-1" wire:model.defer="task_priority">
            @foreach($priorityOptions as $opt)
              <option value="{{ $opt }}">{{ $opt }}</option>
            @endforeach
          </select>
        </div>
     
      </div>

      <div class="mt-6 flex justify-end gap-2">
        <button class="px-3 py-2 border rounded" @click="open=false">Cancelar</button>
        <button class="px-3 py-2 bg-emerald-600 text-white rounded"
                wire:click="saveTask" wire:loading.attr="disabled">
          <span wire:loading.remove>Actualizar</span>
          <span wire:loading>Actualizando…</span>
        </button>
      </div>
    </div>
  </div>

  {{-- Modal Etapa --}}
  <div x-cloak x-data="{ open: @entangle('stageModal') }"
       x-show="open"
       class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
    <div class="bg-white w-full max-w-lg rounded-lg shadow p-4" @click.away="open=false">
      <div class="flex items-center justify-between mb-3">
        <h3 class="font-semibold">{{ $editingStageId ? 'Editar etapa' : 'Nueva etapa' }}</h3>
        <button class="text-gray-500" @click="open=false">×</button>
      </div>

      @error('general')
        <div class="mb-3 rounded border border-rose-200 bg-rose-50 text-rose-700 text-sm px-3 py-2">{{ $message }}</div>
      @enderror

      <div class="space-y-3">
        <div>
          <label class="text-sm">Título <span class="text-rose-600">*</span></label>
          <input type="text" required class="w-full border rounded px-2 py-1"
                 wire:model.defer="stage_title" placeholder="Ej. Planificación">
          @error('stage_title')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>

        <div>
          <label class="text-sm">Descripción</label>
          <textarea rows="3" class="w-full border rounded px-2 py-1"
                    wire:model.defer="stage_description" placeholder="Descripción breve"></textarea>
          @error('stage_description')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="text-sm">Inicio</label>
            <input type="date" class="w-full border rounded px-2 py-1" wire:model.defer="stage_start_date">
            @error('stage_start_date')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
          </div>
          <div>
            <label class="text-sm">Vence</label>
            <input type="date" class="w-full border rounded px-2 py-1" wire:model.defer="stage_due_date">
            @error('stage_due_date')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
          </div>
        </div>

        <div>
          <label class="text-sm">Peso (%) <span class="text-rose-600">*</span></label>
          <input type="number" min="0" max="100" required
                 class="w-full border rounded px-2 py-1"
                 wire:model.defer="stage_weight_pct" placeholder="0 a 100">
          @error('stage_weight_pct')<div class="text-xs text-rose-600 mt-0.5">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="mt-4 flex justify-end gap-2">
        <button class="px-3 py-2 border rounded" @click="open=false">Cancelar</button>
        <button class="px-3 py-2 bg-emerald-600 text-white rounded"
                wire:click="saveStage" wire:loading.attr="disabled">
          <span wire:loading.remove>Guardar</span>
          <span wire:loading>Guardando…</span>
        </button>
      </div>
    </div>
  </div>


  {{-- Transferir pendingClientEvents (si existen) al JS vía un script seguro --}}
  @if(!empty($pendingClientEvents ?? []))
  <script>
    window.addEventListener('DOMContentLoaded', function () {
      const evs = @json($pendingClientEvents);
      evs.forEach(e => window.dispatchEvent(new CustomEvent(e.name, { detail: e.payload })));
    });
  </script>
@endif

  @once
    @push('scripts')
      <script>
        (function () {
          if (window.__projectBoardTomSelectInitialized) return;
          window.__projectBoardTomSelectInitialized = true;

          const manager = {
            instances: {},
            getSelect(name) {
              return document.querySelector(`[data-tom-select="${name}"]`);
            },
            populateSelect(select, options, selectedValues) {
              const formatted = normalizeOptions(options);
              const selectedSet = new Set(normalizeValues(selectedValues));

              select.innerHTML = '';
              formatted.forEach((opt) => {
                const optionEl = document.createElement('option');
                optionEl.value = opt.value;
                optionEl.textContent = opt.text;
                if (selectedSet.has(opt.value)) optionEl.selected = true;
                select.appendChild(optionEl);
              });
            },
            mount(name, options = [], selected = [], { silent = false } = {}) {
              if (typeof TomSelect === 'undefined') return;
              const select = this.getSelect(name);
              if (!select) return;

              if (select.tomselect) {
                select.tomselect.destroy();
              }

              this.populateSelect(select, options, selected);

              const placeholder = select.dataset.placeholder || 'Buscar…';
              const selectedValues = normalizeValues(selected);
              const tom = new TomSelect(select, {
                placeholder,
                plugins: ['remove_button'],
                persist: false,
                create: false,
                allowEmptyOption: true,
              });

              if (selectedValues.length) {
                tom.setValue(selectedValues, true);
              }

              tom.on('change', () => this.syncToWire(name));

              this.instances[name] = { select, tom };

              if (!silent) this.syncToWire(name);
            },
            ensureMounted(name) {
              const select = this.getSelect(name);
              if (!select || select.tomselect) return;

              const options = Array.from(select.options).map((opt) => ({
                value: opt.value,
                text: opt.textContent,
              }));
              const selected = Array.from(select.selectedOptions).map((opt) => opt.value);
              this.mount(name, options, selected, { silent: true });
            },
            setValue(name, selected = [], { silent = false } = {}) {
              this.ensureMounted(name);
              const instance = this.instances[name];
              if (!instance) return;
              const normalized = normalizeValues(selected);
              instance.tom.setValue(normalized, true);
              if (!silent) this.syncToWire(name);
            },
            syncToWire(name) {
              const instance = this.instances[name];
              if (!instance) return;

              const property = instance.select.dataset.wireModel;
              if (!property || !window.Livewire) return;

              const componentEl = instance.select.closest('[wire\\:id]');
              const componentId = componentEl ? componentEl.getAttribute('wire:id') : null;
              if (!componentId) return;

              const component = window.Livewire.find(componentId);
              if (!component || typeof component.set !== 'function') return;

              const values = instance.tom.getValue();
              const items = Array.isArray(values) ? values : (values ? [values] : []);
              const numericValues = items
                .map((value) => Number(value))
                .filter((value) => Number.isInteger(value) && value > 0);

              component.set(property, numericValues);
            },
            addOption(name, option) {
              const instance = this.instances[name];
              if (!instance) return;
              const [normalized] = normalizeOptions([option]);
              if (!normalized) return;
              instance.tom.addOption(normalized);
              instance.tom.refreshOptions(false);
            },
            updateOption(name, option) {
              const instance = this.instances[name];
              if (!instance) return;
              const [normalized] = normalizeOptions([option]);
              if (!normalized) return;
              instance.tom.updateOption(normalized.value, normalized);
              instance.tom.refreshOptions(false);
            },
          };

          function normalizeOptions(list) {
            return (Array.isArray(list) ? list : (typeof list === 'object' && list !== null ? Object.values(list) : []))
              .map((opt) => {
                const id = opt?.id ?? opt?.value ?? null;
                const label = opt?.label ?? opt?.name ?? opt?.text ?? null;
                const value = id !== null ? String(id).trim() : '';
                const text = label !== null ? String(label).trim() : '';
                if (!value || !text) return null;
                return { value, text };
              })
              .filter(Boolean);
          }

          function normalizeValues(values) {
            return (Array.isArray(values) ? values : (typeof values === 'object' && values !== null ? Object.values(values) : []))
              .map((value) => String(value).trim())
              .filter((value) => value !== '');
          }

          function extractPayload(input) {
            if (!input) return null;
            if (typeof input === 'object' && 'detail' in input && Object.keys(input).length === 1) {
              return input.detail;
            }
            return input;
          }

          function handleModalData(raw) {
            const detail = extractPayload(raw) || {};
            const selectedAssignees = detail.selectedAssigneeIds || [];
            const assigneeOptions = normalizeOptions(detail.userOptions || []);
            if (assigneeOptions.length) {
              manager.mount('assignees', assigneeOptions, selectedAssignees, { silent: true });
            } else {
              manager.setValue('assignees', selectedAssignees, { silent: true });
            }

            const predecessorOptions = normalizeOptions(detail.predecessorOptions || []);
            const selectedPredecessors = detail.selectedPredecessorIds || [];
            if (predecessorOptions.length) {
              manager.mount('predecessors', predecessorOptions, selectedPredecessors, { silent: true });
            } else {
              manager.setValue('predecessors', selectedPredecessors, { silent: true });
            }
          }

          function handleTaskCreated(raw) {
            const detail = extractPayload(raw) || {};
            if (!detail.id || !detail.title) return;
            manager.addOption('predecessors', { id: detail.id, label: detail.title });
          }

          function handleTaskUpdated(raw) {
            const detail = extractPayload(raw) || {};
            if (!detail.id || !detail.title) return;
            manager.updateOption('predecessors', { id: detail.id, label: detail.title });
          }

          window.addEventListener('project-modal-data', (event) => handleModalData(event?.detail));
          window.addEventListener('project-task-created', (event) => handleTaskCreated(event?.detail));
          window.addEventListener('project-task-updated', (event) => handleTaskUpdated(event?.detail));

          document.addEventListener('livewire:load', () => {
            manager.ensureMounted('assignees');
            manager.ensureMounted('predecessors');

            if (window.Livewire?.on) {
              Livewire.on('project-modal-data', handleModalData);
              Livewire.on('project-task-created', handleTaskCreated);
              Livewire.on('project-task-updated', handleTaskUpdated);
            }

            if (window.Livewire?.hook) {
              Livewire.hook('message.processed', () => {
                manager.ensureMounted('assignees');
                manager.ensureMounted('predecessors');
              });
            }
          });
        })();

        (function () {
          if (window.__projectBoardTomSelectEditInitialized) return;
          window.__projectBoardTomSelectEditInitialized = true;

          const manager = {
            instances: {},
            getSelect(name) {
              return document.querySelector(`[data-tom-select-edit="${name}"]`);
            },
            populateSelect(select, options, selectedValues) {
              const formatted = normalizeOptions(options);
              const selectedSet = new Set(normalizeValues(selectedValues));

              select.innerHTML = '';
              formatted.forEach((opt) => {
                const optionEl = document.createElement('option');
                optionEl.value = opt.value;
                optionEl.textContent = opt.text;
                if (selectedSet.has(opt.value)) optionEl.selected = true;
                select.appendChild(optionEl);
              });
            },
            mount(name, options = [], selected = [], { silent = false } = {}) {
              if (typeof TomSelect === 'undefined') return;
              const select = this.getSelect(name);
              if (!select) return;

              if (select.tomselect) {
                select.tomselect.destroy();
              }

              this.populateSelect(select, options, selected);

              const placeholder = select.dataset.placeholder || 'Buscar…';
              const selectedValues = normalizeValues(selected);
              const tom = new TomSelect(select, {
                placeholder,
                plugins: ['remove_button'],
                persist: false,
                create: false,
                allowEmptyOption: true,
              });

              if (selectedValues.length) {
                tom.setValue(selectedValues, true);
              }

              tom.on('change', () => this.syncToWire(name));

              this.instances[name] = { select, tom };

              if (!silent) this.syncToWire(name);
            },
            ensureMounted(name) {
              const select = this.getSelect(name);
              if (!select || select.tomselect) return;

              const options = Array.from(select.options).map((opt) => ({
                value: opt.value,
                text: opt.textContent,
              }));
              const selected = Array.from(select.selectedOptions).map((opt) => opt.value);
              this.mount(name, options, selected, { silent: true });
            },
            setValue(name, selected = [], { silent = false } = {}) {
              this.ensureMounted(name);
              const instance = this.instances[name];
              if (!instance) return;
              const normalized = normalizeValues(selected);
              instance.tom.setValue(normalized, true);
              if (!silent) this.syncToWire(name);
            },
            syncToWire(name) {
              const instance = this.instances[name];
              if (!instance) return;

              const property = instance.select.dataset.wireModel;
              if (!property || !window.Livewire) return;

              const componentEl = instance.select.closest('[wire\\:id]');
              const componentId = componentEl ? componentEl.getAttribute('wire:id') : null;
              if (!componentId) return;

              const component = window.Livewire.find(componentId);
              if (!component || typeof component.set !== 'function') return;

              const values = instance.tom.getValue();
              const items = Array.isArray(values) ? values : (values ? [values] : []);
              const numericValues = items
                .map((value) => Number(value))
                .filter((value) => Number.isInteger(value) && value > 0);

              component.set(property, numericValues);
            },
          };

          function normalizeOptions(list) {
            return (Array.isArray(list) ? list : (typeof list === 'object' && list !== null ? Object.values(list) : []))
              .map((opt) => {
                const id = opt?.id ?? opt?.value ?? null;
                const label = opt?.label ?? opt?.name ?? opt?.text ?? null;
                const value = id !== null ? String(id).trim() : '';
                const text = label !== null ? String(label).trim() : '';
                if (!value || !text) return null;
                return { value, text };
              })
              .filter(Boolean);
          }

          function normalizeValues(values) {
            return (Array.isArray(values) ? values : (typeof values === 'object' && values !== null ? Object.values(values) : []))
              .map((value) => String(value).trim())
              .filter((value) => value !== '');
          }

          function extractPayload(input) {
            if (!input) return null;
            if (typeof input === 'object' && 'detail' in input && Object.keys(input).length === 1) {
              return input.detail;
            }
            return input;
          }

          function handleModalData(raw) {
            const detail = extractPayload(raw) || {};
            const selectedAssignees = detail.selectedAssigneeIds || [];
            const assigneeOptions = normalizeOptions(detail.userOptions || []);
            if (assigneeOptions.length) {
              manager.mount('assignees', assigneeOptions, selectedAssignees, { silent: true });
            } else {
              manager.setValue('assignees', selectedAssignees, { silent: true });
            }

            const predecessorOptions = normalizeOptions(detail.predecessorOptions || []);
            const selectedPredecessors = detail.selectedPredecessorIds || [];
            if (predecessorOptions.length) {
              manager.mount('predecessors', predecessorOptions, selectedPredecessors, { silent: true });
            } else {
              manager.setValue('predecessors', selectedPredecessors, { silent: true });
            }
          }

          window.addEventListener('project-edit-modal-data', (event) => handleModalData(event?.detail));

          document.addEventListener('livewire:load', () => {
            manager.ensureMounted('assignees');
            manager.ensureMounted('predecessors');

            if (window.Livewire?.on) {
              Livewire.on('project-edit-modal-data', handleModalData);
            }

            if (window.Livewire?.hook) {
              Livewire.hook('message.processed', () => {
                manager.ensureMounted('assignees');
                manager.ensureMounted('predecessors');
              });
            }
          });
        })();
      </script>
    @endpush
  @endonce
</div>

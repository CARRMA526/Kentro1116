<div class="space-y-4">

 @if ($toast)
    <div wire:poll.3s="clearToast"
         class="fixed top-6 left-1/2 -translate-x-1/2 z-50 px-4 py-2 rounded-lg shadow-lg text-white
                {{ $toast['type'] === 'error' ? 'bg-rose-500' : ($toast['type'] === 'warning' ? 'bg-amber-500' : 'bg-emerald-600') }}">
      {{ $toast['message'] ?? '' }}
    </div>
  @endif

  {{-- Controles --}}
  <div class="flex flex-col md:flex-row md:items-center gap-3">
    <div class="flex-1">
      <input type="text"
             placeholder="Buscar por nombre, código o descripción…"
             wire:model.live.debounce.300ms="search"
             class="w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600" />
    </div>

    <div class="flex flex-wrap items-center gap-2 w-full md:w-auto md:justify-end">
      <select wire:model.live="filter_type_id"
              class="w-full sm:w-auto rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600">
        <option value="">Todos los tipos</option>
        @foreach($types as $t)
          <option value="{{ $t['id'] }}">{{ $t['name'] }}</option>
        @endforeach
      </select>

      <select wire:model.live="filter_priority"
              class="w-full sm:w-auto rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600">
        <option value="">Todas las prioridades</option>
        @foreach($this->priorityOptions as $opt)
          <option value="{{ $opt }}">{{ $opt }}</option>
        @endforeach
      </select>

      <select wire:model.live="filter_status"
              class="w-full sm:w-auto rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600">
        <option value="">Todos los estados</option>
        @foreach($this->statusOptions as $s)
          <option value="{{ $s }}">{{ $s }}</option>
        @endforeach
      </select>

      <select wire:model="perPage"
              class="w-full sm:w-auto rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600">
        <option value="12">12 por página</option>
        <option value="24">24 por página</option>
        <option value="48">48 por página</option>
      </select>

      <button type="button"
              class="w-full sm:w-auto px-4 py-2 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 text-center"
              wire:click="openCreate">
        Nuevo proyecto
      </button>
    </div>
  </div>

  {{-- Grid de cards --}}
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @forelse($rows as $p)
      <div
  class="group border rounded-2xl bg-white/80 p-5 shadow-sm hover:shadow-md hover:border-emerald-300/70 transition"
  wire:key="p-{{ $p->id }}"
>
  {{-- Header + acciones --}}
  <div class="flex items-start gap-3 mb-4">
    <div class="flex-1 min-w-0">
      <div class="text-[11px] font-medium tracking-wide text-slate-500 flex items-center gap-1">
        <!-- # -->
        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 3L7 21M17 3l-2 18M4 8h16M3 16h16"/></svg>
        {{ $p->code }}
      </div>
      <h3 class="mt-0.5 text-lg font-semibold text-slate-800 truncate">{{ $p->name }}</h3>
    </div>

    <div class="flex items-center gap-2">
      {{-- Editar --}}
     
  @php
    $cerradoOCancelado = in_array($p->status, ['Cerrado','Cancelado'], true);
     $user   = auth()->user();
     $isRoot = $user && method_exists($user, 'hasRole') && $user->hasRole('root');
  @endphp

  @if (!$cerradoOCancelado && ($isRoot || $user->id == $p->owner_id) )
    <button type="button"
      class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 text-emerald-700 bg-emerald-50/70 hover:bg-emerald-100 px-2.5 py-1.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-emerald-300"
      wire:click="openEdit({{ $p->id }})">
      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16.862 3.487a2.1 2.1 0 113 3L8.25 18.1l-3.75.75.75-3.75L16.862 3.487z"/>
      </svg>
      <span>Editar</span>
    </button>
  @endif


      @role('root')
      {{-- Eliminar --}}
      <button type="button"
        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 text-rose-700 bg-rose-50/70 hover:bg-rose-100 px-2.5 py-1.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-rose-300"
        x-on:click.prevent="confirm('¿Eliminar este proyecto?') && $wire.delete({{ $p->id }})"
      >
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 7h12M9 7V5a3 3 0 013-3 3 3 0 013 3v2m-9 0l1 13a2 2 0 002 2h6a2 2 0 002-2l1-13"/>
        </svg>
        <span>Eliminar</span>
      </button>
      @endrole

    </div>
  </div>

  {{-- Badges / metadatos --}}
  <div class="flex flex-wrap gap-1.5 text-xs mb-3">
    <span class="inline-flex items-center gap-1 rounded-full px-2 py-1 bg-slate-50 text-slate-700 border border-slate-200">
      <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h8v8H3V3zm10 0h8v8h-8V3zM3 13h8v8H3v-8zm10 0h8v8h-8v-8z"/></svg>
      <span>{{ $p->type?->name ?? '—' }}</span>
    </span>

    <span class="inline-flex items-center gap-1 rounded-full px-2 py-1 border
      @class([
        'bg-rose-50 text-rose-700 border-rose-200'   => $p->priority === 'Crítica',
        'bg-amber-50 text-amber-700 border-amber-200'=> $p->priority === 'Alta',
        'bg-sky-50 text-sky-700 border-sky-200'      => $p->priority === 'Media',
        'bg-slate-50 text-slate-700 border-slate-200'=> $p->priority === 'Baja' || empty($p->priority),
      ])">
      <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6l8-3 8 3-8 3-8-3zm0 6l8-3 8 3-8 3-8-3zm0 6l8-3 8 3-8 3-8-3z"/></svg>
      <span>{{ $p->priority ?? '—' }}</span>
    </span>

    <span class="inline-flex items-center gap-1 rounded-full px-2 py-1 border
      @class([
        'bg-emerald-50 text-emerald-700 border-emerald-200' => in_array($p->status, ['En Progreso','En pruebas','Activo']),
        'bg-slate-50 text-slate-700 border-slate-200'       => ! in_array($p->status, ['En Progreso','En pruebas','Activo']),
      ])">
      <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v6l4 2"/></svg>
      <span>{{ $p->status ?? '—' }}</span>
    </span>

    <span class="inline-flex items-center gap-1 rounded-full px-2 py-1 bg-slate-50 text-slate-700 border border-slate-200">
      <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 12l5 5L20 7"/></svg>
      <span>Creador: {{ $p->owner?->name ?? '—' }}</span>
    </span>

    <span class="inline-flex items-center gap-1 rounded-full px-2 py-1 bg-slate-50 text-slate-700 border border-slate-200">
      <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3M3 9h18M5 9v11h14V9"/></svg>
      <span>{{ optional($p->created_at)->format('d/m/Y') }}</span>
    </span>
  </div>

  {{-- Descripción --}}
  <p class="text-slate-700/90 leading-relaxed line-clamp-3 mb-4">{{ $p->description }}</p>

  {{-- Barra de progreso --}}
  @php
  $cardProgress = (int) max(0, min(100, ($p->progress_pct ?? 0)));
@endphp
<div class="mb-4">
  <div class="relative w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
    <div class="absolute inset-y-0 left-0 bg-emerald-600 rounded-full"
         style="width: {{ $cardProgress }}%"></div>
  </div>
  <div class="mt-1.5 flex items-center justify-between text-xs text-slate-600">
    <span>Progreso</span>
    <span class="font-medium">{{ $cardProgress }}%</span>
  </div>
</div>

  <a href="{{ route('projects.board', $p->id) }}"
   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-300">
  <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 10h16M4 14h16M10 4h4m-4 16h4"/></svg>
  Tablero de Tareas
</a>

  {{-- Footer --}}
  <div class="mt-auto flex items-center justify-end gap-2">
    <button type="button"
      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-slate-300"
      wire:click="openView({{ $p->id }})">
      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 12s3.75-7.5 9.75-7.5S21.75 12 21.75 12s-3.75 7.5-9.75 7.5S2.25 12 2.25 12zm0 0h0"/><circle cx="12" cy="12" r="3" /></svg>
      Ver
    </button>

  

    @can('manage', $p)
    <button type="button"
      class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-300"
      wire:click="openAdmin({{ $p->id }})">
      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 10h16M4 14h16M10 4h4m-4 16h4"/>
      </svg>
      Administrar
    </button>
    @endcan
  </div>
</div>

    @empty
      <div class="col-span-full text-center p-10 border rounded-xl text-slate-500">
        No hay proyectos.
      </div>
    @endforelse
  </div>

  {{-- Paginación --}}
  <div>
    {{ $rows->onEachSide(1)->links() }}
  </div>

  {{-- ===== Modal Crear/Editar con TABS ===== --}}
  <div x-data="{ open: @entangle('modalOpen').live }" x-cloak>
    <template x-teleport="body">
      <div x-show="open" x-transition.opacity class="fixed inset-0 z-[9999]">
        <div class="absolute inset-0 bg-black/50" @click="open=false"></div>

        <div class="relative mx-auto mt-10 w-[96vw] max-w-[1800px] 2xl:max-w-[2000px] rounded-2xl bg-white p-6 shadow-xl
            max-h-[88vh] overflow-y-auto"
             @click.stop x-trap.noscroll="open" style="z-index:100000;">

          <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold">
              {{ $editingId ? 'Editar proyecto' : 'Nuevo proyecto' }}
            </h3>
            <button class="text-slate-500 hover:text-slate-700" @click="open=false">✕</button>
          </div>

          {{-- Tabs --}}
          <div class="border-b mb-4 flex gap-2" role="tablist" aria-label="Wizard de proyecto">
            @php $tabs = ['proyecto'=>'Proyecto','equipo'=>'Equipo','metodologia'=>'Metodología']; @endphp
            @foreach($tabs as $key=>$label)
              <button type="button" role="tab"
                class="px-3 py-2 -mb-px border-b-2 transition-colors cursor-default select-none pointer-events-none"
                :aria-selected="$wire.tab === '{{ $key }}'"
                :class="$wire.tab === '{{ $key }}'
                          ? 'border-emerald-600 text-emerald-700 font-semibold'
                          : 'border-transparent text-slate-600'">
                {{ $label }}
              </button>
            @endforeach
          </div>

          {{-- ===== TAB: PROYECTO ===== --}}
          <div x-show="$wire.tab === 'proyecto'">
            <div class="space-y-4">
              {{-- Nombre --}}
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-slate-700">Nombre</label>
                <input type="text"
                       class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
                       placeholder="Nombre del proyecto"
                       wire:model.live.defer="name">
                @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              {{-- Descripción --}}
              <div>
                <label class="block text-sm font-medium text-slate-700">Descripción</label>
                <textarea rows="4"
                          class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
                          wire:model.defer="description"
                          placeholder="Breve descripción del proyecto…"></textarea>
                @error('description') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>
              </div>

              {{-- Tipo / Director --}}
              <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                {{-- Tipo --}}
                <div class="relative" wire:ignore
                     x-data="combobox({
                        items: @js($types),
                        getLabel: i => i.name,
                        getValue: i => i.id,
                        value: @entangle('project_type_id').live
                     })"
                     x-init="init()">
                  <label class="block text-sm font-medium text-slate-700">Tipo</label>
                  <input type="text" x-model="query" @focus="onFocus()" @blur="onBlur()" @keydown="keydown"
                         placeholder="Escribe para buscar…"
                         class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600">
                  <div x-show="open" @click.outside="open=false"
                       class="absolute z-50 mt-1 w-full bg-white border rounded-xl shadow max-h-56 overflow-y-auto">
                    <template x-for="(opt, idx) in filtered" :key="getValue(opt)">
                      <div @mousedown.prevent @mouseenter="highlightedIndex = idx" @click="choose(opt)"
                           :class="['px-3 py-2 cursor-pointer', isHighlighted(idx) ? 'bg-emerald-50' : '']">
                        <span x-text="getLabel(opt)"></span>
                      </div>
                    </template>
                    <div x-show="filtered.length===0" class="px-3 py-2 text-sm text-slate-500">Sin resultados</div>
                  </div>
                  @error('project_type_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Director del proyecto --}}
                <div class="relative" wire:ignore
                     x-data="combobox({
                        items: @js($users),
                        getLabel: i => i.name,
                        getValue: i => i.id,
                        value: @entangle('project_lead_id').live
                     })"
                     x-init="init()">
                  <label class="block text-sm font-medium text-slate-700">Director del proyecto</label>
                  <input type="text" x-model="query" @focus="onFocus()" @blur="onBlur()" @keydown="keydown"
                         placeholder="Escribe un nombre…"
                         class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600">
                  <div x-show="open" @click.outside="open=false"
                       class="absolute z-50 mt-1 w-full bg-white border rounded-xl shadow max-h-56 overflow-y-auto">
                    <template x-for="(opt, idx) in filtered" :key="getValue(opt)">
                      <div @mousedown.prevent @mouseenter="highlightedIndex = idx" @click="choose(opt)"
                           :class="['px-3 py-2 cursor-pointer', isHighlighted(idx) ? 'bg-emerald-50' : '']">
                        <span x-text="getLabel(opt)"></span>
                      </div>
                    </template>
                    <div x-show="filtered.length===0" class="px-3 py-2 text-sm text-slate-500">Sin resultados</div>
                  </div>
                  @error('project_lead_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
    <label class="block text-sm font-medium text-slate-700">Prioridad</label>
    <select class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
            wire:model.defer="priority">
      @foreach($this->priorityOptions as $opt)
        <option value="{{ $opt }}">{{ $opt }}</option>
      @endforeach
    </select>
    @error('priority') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
  </div>
  <div>
    <label class="block text-sm font-medium text-slate-700">Fecha inicio</label>
    <input type="date"
           class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
           wire:model.live.defer="starts_at">
    @error('starts_at') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
  </div>
              </div>

              {{-- Prioridad / Fechas / Estado --}}
<div class="grid grid-cols-1 md:grid-cols-4 gap-4">
  <div>
    <label class="block text-sm font-medium text-slate-700">Fecha fin</label>
    <input type="date"
           class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
           wire:model.live.defer="ends_at">
    @error('ends_at') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
  </div>

  {{-- ESTADO (solo editable al editar) --}}
  <div>
    <label class="block text-sm font-medium text-slate-700">Estado</label>
    <select class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600 disabled:bg-slate-50"
            wire:model.defer="status"
            :disabled="!$wire.editingId">
      <option value="" disabled>Selecciona…</option>
      @foreach($this->editableStatusOptions as $s)
        <option value="{{ $s }}">{{ $s }}</option>
      @endforeach
    </select>
    <p class="text-[11px] text-slate-500 mt-1" x-show="!$wire.editingId">
      Al crear, el estado será <span class="font-semibold">“Planificado”</span>.
    </p>
    @error('status') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
  </div>

  <div>
                  <label class="block text-sm font-medium text-slate-700">% Complejidad</label>
                  <input type="range" min="0" max="100" step="1"
                         wire:model.live="complexity_pct"
                         class="mt-3 w-full accent-emerald-600">
                  <div class="text-xs text-slate-600 mt-1">
                    <span class="font-semibold">{{ $complexity_pct }}%</span>
                  </div>
                  @error('complexity_pct') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                  <label class="block text-sm font-medium text-slate-700">Experiencia del equipo</label>
                  <select class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
                          wire:model.defer="team_experience">
                    @foreach($this->experienceOptions as $opt)
                      <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                  </select>
                  @error('team_experience') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
</div>

              {{-- Complejidad / Experiencia --}}
              <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                
             
                <div>
                  <label class="block text-sm font-medium text-slate-700">Incertidumbre</label>
                  <select class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
                          wire:model.defer="uncertainty_level">
                    @foreach($this->levelOptions as $opt)
                      <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                  </select>
                  @error('uncertainty_level') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                  <label class="block text-sm font-medium text-slate-700">Complejidad (contexto)</label>
                  <select class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
                          wire:model.defer="complexity_level">
                    @foreach($this->levelOptions as $opt)
                      <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                  </select>
                  @error('complexity_level') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                  <label class="block text-sm font-medium text-slate-700">Presión regulatoria</label>
                  <select class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
                          wire:model.defer="regulatory_pressure">
                    @foreach($this->levelOptions as $opt)
                      <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                  </select>
                  @error('regulatory_pressure') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                  <label class="block text-sm font-medium text-slate-700">Presión de integración</label>
                  <select class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
                          wire:model.defer="integration_pressure">
                    @foreach($this->levelOptions as $opt)
                      <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                  </select>
                  @error('integration_pressure') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
              </div>

              <p class="text-xs text-slate-500 mt-2">
                El <span class="font-semibold">código</span> y el <span class="font-semibold">slug</span> se generarán automáticamente al guardar.
              </p>
            </div>

            <div class="mt-5 flex justify-end gap-2">
              <button class="px-3 py-1.5 rounded-xl border-4 border-green-700 text-slate-700 hover:bg-slate-50"
                      @click="open=false">Cerrar</button>
              <button class="px-4 py-2 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700"
                      wire:click="save" wire:loading.attr="disabled">
                Guardar y continuar
              </button>
            </div>
          </div>

          {{-- ===== TAB: EQUIPO ===== --}}
          <div x-show="$wire.tab === 'equipo'">
            <div class="mb-3">
              <button class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700"
                      wire:click="addTeamRow">Agregar miembro</button>
              <p class="text-xs text-slate-500 mt-2">Asigna personas y roles para este proyecto.</p>
              @if ($errors->has('teamRows'))
                <div class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                  {{ $errors->first('teamRows') }}
                </div>
              @endif
            </div>

            <div class="space-y-3">
              @foreach($teamRows as $i => $row)
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-center" wire:key="team-{{ $i }}">
                  {{-- Combobox de usuario --}}
                  <div class="relative @if($errors->has('teamRows.'.$i.'.user_id')) ring-1 ring-red-500 rounded-xl @endif">
                    <div wire:ignore
                         x-data="combobox({
                            items: @js($users),
                            getLabel: u => u?.name ?? '',
                            getValue: u => u?.id,
                            value: @entangle('teamRows.'.$i.'.user_id').live
                         })"
                         x-init="init()">
                      <label class="block text-sm font-medium text-slate-700">Usuario</label>
                      <input type="text" x-model="query" @focus="onFocus()" @blur="onBlur()" @keydown="keydown"
                             placeholder="Escribe un nombre…"
                             class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600">
                      <div x-show="open" @click.outside="open=false"
                           class="absolute z-50 mt-1 w-full bg-white border rounded-xl shadow max-h-56 overflow-y-auto">
                        <template x-for="(opt, idx) in filtered" :key="getValue(opt)">
                          <div @mousedown.prevent @mouseenter="highlightedIndex = idx" @click="choose(opt)"
                               :class="['px-3 py-2 cursor-pointer', isHighlighted(idx) ? 'bg-emerald-50' : '']">
                            <span x-text="getLabel(opt)"></span>
                          </div>
                        </template>
                        <div x-show="filtered.length===0" class="px-3 py-2 text-sm text-slate-500">Sin resultados</div>
                      </div>
                    </div>
                  </div>
                  @error('teamRows.'.$i.'.user_id')
                    <p class="mt-1 text-sm text-red-600">Fila #{{ $i+1 }}: {{ $message }}</p>
                  @enderror

                  {{-- Rol --}}
                  <div>
                    <label class="block text-sm font-medium text-slate-700">Rol</label>
                    <select class="mt-1 w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
                            wire:model.defer="teamRows.{{ $i }}.role">
                      @foreach($memberRoles as $r)
                        <option value="{{ $r }}">{{ $r }}</option>
                      @endforeach
                    </select>
                  </div>

                  <div class="flex md:justify-end gap-2">
                    <button class="px-3 py-1.5 rounded-xl border text-slate-700 hover:bg-slate-50"
                            wire:click="removeTeamRow({{ $i }})">Quitar</button>
                  </div>
                </div>
              @endforeach
            </div>

            <div class="mt-5 flex justify-end gap-2">
              <button class="px-3 py-1.5 border-4 border-green-700 rounded-xl" wire:click="$set('tab','proyecto')">Volver</button>
              <button class="px-4 py-2 rounded-xl bg-emerald-600 text-white"
                      wire:click="saveTeam">
                Guardar y continuar
              </button>
            </div>
          </div>

          {{-- ===== TAB: METODOLOGÍA ===== --}}
<div x-show="$wire.tab === 'metodologia'">
  @if(empty($questions))
    <div class="text-slate-600">Aún no hay preguntas configuradas.</div>
  @else
    {{-- Progreso (opcional) --}}
    @php $pg = $this->methodologyProgress; @endphp
    <div class="mb-3 text-sm text-slate-600">
      Progreso: <span class="font-semibold">{{ $pg['answered'] }}</span> de <span class="font-semibold">{{ $pg['total'] }}</span>
    </div>

    <div class="space-y-4">
      @foreach($this->visibleQuestions as $q)
        <div class="border rounded-xl p-3" wire:key="q-{{ $q['id'] }}">
          <div class="flex items-start justify-between gap-3">
            <div>
              <div class="text-xs text-slate-500">{{ $q['code'] }}</div>
              <div class="font-medium mb-2">{{ $q['text'] }}</div>
            </div>
            <button type="button"
                    class="text-xs text-slate-500 hover:text-slate-700 underline"
                    wire:click="restartFrom({{ $q['id'] }})">
              Reiniciar desde aquí
            </button>
          </div>

          @if($q['type'] === 'boolean')
            <div class="flex items-center gap-4">
              <label class="inline-flex items-center gap-2">
                <input type="radio" value="1" wire:model.live="answers.{{ $q['id'] }}"> Sí
              </label>
              <label class="inline-flex items-center gap-2">
                <input type="radio" value="0" wire:model.live="answers.{{ $q['id'] }}"> No
              </label>
            </div>

          @elseif(in_array($q['type'], ['single_4','single_6']))
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
              @foreach($q['options'] as $opt)
                <label class="inline-flex items-start gap-2 px-2 py-1 rounded-lg border">
                  <input type="radio" value="{{ $opt['id'] }}" wire:model.live="answers.{{ $q['id'] }}">
                  <span><span class="font-semibold">{{ $opt['key'] }}.</span> {{ $opt['label'] }}</span>
                </label>
              @endforeach
            </div>

          @elseif($q['type'] === 'text')
            <textarea rows="3"
                      class="w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
                      wire:model.defer="answers.{{ $q['id'] }}"></textarea>

          @elseif($q['type'] === 'number')
            <input type="number"
                   class="w-full rounded-xl border-slate-300 focus:border-emerald-600 focus:ring-emerald-600"
                   wire:model.live.defer="answers.{{ $q['id'] }}">

          @endif
        </div>
      @endforeach

      {{-- Hint al usuario si falta contestar para continuar revelando --}}
      @if (count($this->visibleQuestions) > 0)
  @php
    // Hacemos una copia local para poder usar end() sin tocar la propiedad de Livewire
    $vq = $this->visibleQuestions;
    $last = end($vq);
  @endphp

  @if ($last && !isset($this->answers[$last['id']]))
    <div class="text-xs text-slate-500">
      Responde esta pregunta para continuar con la siguiente.
    </div>
  @endif
@endif
    </div>

    <div class="mt-5 flex justify-end gap-2">
      <button class="px-3 py-1.5 rounded-xl border-4 border-green-700"
              wire:click="$set('tab','equipo')">Volver</button>
      <button
  type="button"
  class="px-4 py-2 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700"
  wire:click="saveMethodology" wire:loading.attr="disabled">
  Guardar respuestas
</button>
    </div>
  @endif
</div>

        </div>
      </div>
    </template>
  </div>


{{-- ===== Modal Ver ===== --}}
 <div
   x-data="{
     open: @entangle('viewOpen').live,
     viewTab: @entangle('viewTab').live
   }"
   x-cloak
   wire:key="view-modal-{{ $viewId }}"
>
  <template x-teleport="body">
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-[9999]">
      <div class="absolute inset-0 bg-black/50" @click="$wire.closeView()"></div>

      <div class="relative mx-auto mt-10 w-[94vw] max-w-[1600px] 2xl:max-w-[1800px] rounded-2xl bg-white p-6 shadow-xl
            max-h-[88vh] overflow-y-auto"
     @click.stop x-trap.noscroll="open" style="z-index:100000;">

        {{-- Header --}}
        <div class="flex items-start justify-between gap-4 mb-5">
          <div class="min-w-0">
            <div class="text-xs text-slate-500">{{ $this->viewing?->code }}</div>
            <h2 class="text-2xl font-bold text-emerald-800 truncate">{{ $this->viewing?->name }}</h2>

            {{-- Badges --}}
            <div class="flex flex-wrap gap-2 mt-2 text-xs">
              <span class="px-2 py-1 rounded-full bg-slate-50 text-slate-700 border border-slate-200">
                {{ $this->viewing?->type?->name ?? '—' }}
              </span>
              <span class="px-2 py-1 rounded-full border
                @class([
                  'bg-rose-50 text-rose-700 border-rose-200'    => ($this->viewing?->priority === 'Crítica'),
                  'bg-amber-50 text-amber-700 border-amber-200' => ($this->viewing?->priority === 'Alta'),
                  'bg-sky-50 text-sky-700 border-sky-200'       => ($this->viewing?->priority === 'Media'),
                  'bg-slate-50 text-slate-700 border-slate-200' => ($this->viewing?->priority === 'Baja' || empty($this->viewing?->priority)),
                ])">
                Prioridad: {{ $this->viewing?->priority ?? '—' }}
              </span>
              <span class="px-2 py-1 rounded-full bg-slate-50 text-slate-700 border border-slate-200">
                Estado: {{ $this->viewing?->status ?? '—' }}
              </span>
              <span class="px-2 py-1 rounded-full bg-slate-50 text-slate-700 border border-slate-200">
                Creador: {{ $this->viewing?->owner?->name ?? '—' }}
              </span>
              <span class="px-2 py-1 rounded-full bg-slate-50 text-slate-700 border border-slate-200">
                Creado: {{ optional($this->viewing?->created_at)->format('d/m/Y H:i') }}
              </span>
            </div>
          </div>

          {{-- Progreso compacto + cerrar --}} 
          <div class="shrink-0 text-right">
            @php $vs = $this->viewStats; @endphp
            <div class="w-52">
              <div class="w-full bg-slate-200 rounded-full h-2">
                <div class="h-2 rounded-full bg-emerald-600" style="width: {{ $vs['progress'] }}%"></div>
              </div>
              <div class="text-[11px] text-slate-600 mt-1">
                {{ $vs['progress'] }}% de avance
              </div>
            </div>
            <button class="mt-3 text-slate-500 hover:text-slate-700" @click="$wire.closeView()">✕ Cerrar</button>
          </div>
        </div>

        {{-- Tabs (sólo ver) --}}
        <div class="border-b mb-4 flex gap-2" role="tablist" aria-label="Ficha del proyecto">
          @php $vtabs = ['proyecto'=>'Proyecto','equipo'=>'Equipo']; @endphp
          @foreach($vtabs as $key=>$label)
            <button type="button" role="tab"
              class="px-3 py-2 -mb-px border-b-2 transition-colors"
              :aria-selected="$wire.viewTab === '{{ $key }}'"
              :class="$wire.viewTab === '{{ $key }}'
                        ? 'border-emerald-600 text-emerald-700 font-semibold'
                        : 'border-transparent text-slate-600 hover:text-slate-800'"
              wire:click="$set('viewTab','{{ $key }}')">
              {{ $label }}
            </button>
          @endforeach
        </div>

        {{-- ==== TAB: PROYECTO (solo lectura) ==== --}}
        <div x-show="$wire.viewTab === 'proyecto'">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
              <div class="text-sm text-slate-600 mb-1">Descripción</div>
              <div class="rounded-xl border bg-slate-50/60 p-3 leading-relaxed text-slate-800">
                {{ $this->viewing?->description ?: '—' }}
              </div>
            </div>

            <div class="space-y-3">
              @php
                $dir = optional(optional($this->viewing?->members)->firstWhere('role','Director de Proyecto'));
                $dirName = $dir?->user?->name;
              @endphp
              <div class="text-sm">
                <div class="text-slate-500">Director de Proyecto</div>
                <div class="font-medium">{{ $dirName ?: '—' }}</div>
              </div>
              <div class="text-sm">
                <div class="text-slate-500">Fechas</div>
                <div class="font-medium">
                  {{ optional($this->viewing?->starts_at)->format('d/m/Y') ?: '—' }}
                  —
                  {{ optional($this->viewing?->ends_at)->format('d/m/Y') ?: '—' }}
                </div>
              </div>
              <div class="text-sm">
                <div class="text-slate-500">% Complejidad</div>
                <div class="font-medium">{{ (int)($this->viewing?->complexity_pct ?? 0) }}%</div>
              </div>
            </div>
          </div>

          <div class="mt-5 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-xl border p-3">
              <div class="text-xs text-slate-500">Experiencia del equipo</div>
              <div class="font-semibold">{{ $this->viewing?->team_experience ?? '—' }}</div>
            </div>
            <div class="rounded-xl border p-3">
              <div class="text-xs text-slate-500">Incertidumbre</div>
              <div class="font-semibold">{{ $this->viewing?->uncertainty_level ?? '—' }}</div>
            </div>
            <div class="rounded-xl border p-3">
              <div class="text-xs text-slate-500">Complejidad (contexto)</div>
              <div class="font-semibold">{{ $this->viewing?->complexity_level ?? '—' }}</div>
            </div>
            <div class="rounded-xl border p-3">
              <div class="text-xs text-slate-500">Presión regulatoria</div>
              <div class="font-semibold">{{ $this->viewing?->regulatory_pressure ?? '—' }}</div>
            </div>
            <div class="rounded-xl border p-3">
              <div class="text-xs text-slate-500">Presión de integración</div>
              <div class="font-semibold">{{ $this->viewing?->integration_pressure ?? '—' }}</div>
            </div>
            <div class="rounded-xl border p-3">
              <div class="text-xs text-slate-500">Miembros</div>
              @php $vs = $this->viewStats; @endphp
              <div class="font-semibold">{{ $vs['members'] }} miembros</div>
            </div>
          </div>
        </div>

        {{-- ==== TAB: EQUIPO ==== --}}
        <div x-show="$wire.viewTab === 'equipo'">
          @php $members = $this->viewing?->members ?? collect(); @endphp
          @if($members->isEmpty())
            <div class="text-slate-600">No hay miembros asignados.</div>
          @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              @foreach($members as $m)
                <div class="border rounded-xl p-3 flex items-center justify-between">
                  <div>
                    <div class="font-medium">{{ $m->user?->name ?? '—' }}</div>
                    <div class="text-xs text-slate-600">{{ $m->role ?? '—' }}</div>
                  </div>
                  @php
                    $isOwner = $this->viewing && $m->user_id === $this->viewing->owner_id;
                    $isLead  = $m->role === 'Director de Proyecto';
                  @endphp
                  <div class="flex gap-1">
                    @if($isOwner)
                      <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-100 border">Owner</span>
                    @endif
                    @if($isLead)
                      <span class="text-[11px] px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Director</span>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>

      </div>
    </div>
  </template>
</div>

  <script>
  function combobox({items, getLabel, getValue, initialValue=null, value=null, excludeId=null}) {
    return {
      open:false,
      hasFocus:false,
      isChoosing:false,
      items: items ?? [],
      getLabel: getLabel || (x => x?.label ?? ''),
      getValue: getValue || (x => x?.id),
      value: value ?? initialValue ?? null,
      initialValue,
      excludeId: excludeId ?? null,
      query:'',
      filtered:[],
      highlightedIndex:0,

      init() {
        this.initializeSelection();
        this.applyFilter();

        this.$watch('query', () => {
          if (this.isChoosing) return;
          this.applyFilter();
        });

        this.$watch('value', (v) => {
          this.syncQueryFromValue(v);
        });

        this.$watch('items', (list) => {
          this.handleItemsChange(list);
        });
      },

      initializeSelection() {
        const id = this.value ?? this.initialValue;
        if (id != null) {
          const found = this.findItem(id);
          if (found) {
            this.value = id;
            this.query = this.getLabel(found) || '';
          }
        }
      },

      findItem(target) {
        return this.rawItems().find(i => this.getValue(i) == target);
      },

      rawItems() {
        return Array.isArray(this.items) ? this.items : [];
      },

      availableItems() {
        let opts = this.rawItems();
        if (this.excludeId !== null && this.excludeId !== undefined) {
          opts = opts.filter(i => this.getValue(i) != this.excludeId);
        }
        return opts;
      },

      applyFilter() {
        const opts = this.availableItems();
        const search = (this.query || '').toLowerCase();
        this.filtered = search
          ? opts.filter(i => (this.getLabel(i) || '').toLowerCase().includes(search))
          : opts;
        if (this.filtered.length === 0) {
          this.highlightedIndex = 0;
        } else {
          this.highlightedIndex = Math.min(this.highlightedIndex, this.filtered.length - 1);
        }
        this.open = this.hasFocus && this.filtered.length > 0;
      },

      syncQueryFromValue(val) {
        if (this.isChoosing) return;
        if (val === null || val === undefined) {
          this.query = '';
          this.applyFilter();
          return;
        }
        const found = this.findItem(val);
        if (found) {
          this.query = this.getLabel(found) || '';
        }
        this.applyFilter();
      },

      handleItemsChange(list) {
        const raw = Array.isArray(list) ? list : [];
        if (!raw.some(opt => this.getValue(opt) == this.value)) {
          if (!this.isChoosing) {
            this.value = null;
            this.query = '';
          }
        } else if (!this.isChoosing) {
          const current = this.findItem(this.value);
          if (current) {
            this.query = this.getLabel(current) || '';
          }
        }
        this.applyFilter();
      },

      onFocus(){
        this.hasFocus = true;
        this.applyFilter();
        this.open = this.filtered.length > 0;
      },

      onBlur(){ setTimeout(() => { this.hasFocus = false; this.open = false; }, 120); },

      keydown(e){
        if (!this.open && (e.key==='ArrowDown'||e.key==='ArrowUp')) {
          this.open = this.filtered.length > 0;
          return;
        }
        if (e.key==='ArrowDown'){
          e.preventDefault();
          if (this.highlightedIndex < this.filtered.length - 1) this.highlightedIndex++;
        }
        else if (e.key==='ArrowUp'){
          e.preventDefault();
          if (this.highlightedIndex > 0) this.highlightedIndex--;
        }
        else if (e.key==='Enter'){
          e.preventDefault();
          const it = this.filtered[this.highlightedIndex];
          if (it) this.choose(it);
        }
        else if (e.key==='Escape'){
          this.open = false;
        }
      },

      choose(opt){
        this.isChoosing = true;
        this.value = this.getValue(opt);
        this.query = this.getLabel(opt) || '';
        this.open = false;
        this.$nextTick(() => { this.isChoosing = false; });
      },

      isHighlighted(i){ return i === this.highlightedIndex; }
    }
  }
  </script>
</div>

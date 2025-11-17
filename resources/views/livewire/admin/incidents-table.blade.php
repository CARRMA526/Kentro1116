<div class="space-y-4">

  {{-- FILTROS (1 fila) --}}
  <div class="flex flex-wrap items-center gap-3 px-0.5 py-0.5">

  {{-- 1) Búsqueda global --}}
  <div class="w-full sm:w-72 lg:w-80">
    <input type="text"
           placeholder="Buscar por ID (INC...), título o descripción"
           wire:model.live.debounce.350ms="search"
           class="h-10 w-full px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
  </div>

  {{-- 2) Almacenes --}}
  <div class="w-full sm:w-64 lg:w-72">
    <div
        x-data="{
          open:false,
          focused:0,
          options: @entangle('warehouseOptions').live,
          query:   @entangle('warehouseSearch').live,
          get hasValue(){ return Boolean(@this.get('warehouseId')) },
          move(dir){ if(!this.options.length) return; this.focused = (this.focused + dir + this.options.length) % this.options.length; },
          choose(){ if(this.options[this.focused]) this.select(this.options[this.focused]); },
          select(opt){ $wire.selectWarehouse(opt.id); this.open=false; this.focused=0; },
          clear(){ $wire.clearWarehouse(); this.focused=0; this.open=false; },
        }"
        class="relative"
      >
        <div class="relative">
          <input type="text"
                 x-model="query"
                 @focus="open=true"
                 @keydown.arrow-down.prevent="move(1)"
                 @keydown.arrow-up.prevent="move(-1)"
                 @keydown.enter.prevent="choose()"
                 @keydown.escape.prevent="open=false"
                 @click.outside="open=false"
                 wire:model.live.debounce.250ms="warehouseSearch"
                 placeholder="Almacén — buscar por nombre"
                 class="h-10 w-full px-3 pr-8 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"
                 role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="wh-listbox" />

          <button type="button" x-show="hasValue" @click="clear()"
                  class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-700"
                  aria-label="Limpiar almacén">✕</button>
        </div>

        <div x-show="open && options.length"
             class="absolute z-20 mt-1 w-full rounded-lg border bg-white shadow-lg max-h-60 overflow-auto"
             @mousedown.prevent>
          <ul id="wh-listbox" role="listbox" class="py-1 text-sm">
            <template x-for="(opt,idx) in options" :key="opt.id">
              <li class="px-3 py-2 cursor-pointer"
                  :class="focused===idx ? 'bg-slate-100' : ''"
                  role="option"
                  @mouseenter="focused=idx"
                  @click="select(opt)">
                <span x-text="opt.name"></span>
              </li>
            </template>
          </ul>
        </div>
      </div>
  </div>

  {{-- 3) Tipo incidente --}}
  <div class="w-full sm:w-48 lg:w-56">
    <select wire:model.live="typeId"
            class="h-10 w-full px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
      <option value="">Tipo — Todos</option>
      @foreach($types as $t)
        <option value="{{ $t['id'] }}">{{ $t['name'] }}</option>
      @endforeach
    </select>
  </div>

  {{-- 4) Prioridad --}}
  <div class="w-full sm:w-48 lg:w-56">
    <select wire:model.live="priorityId"
            class="h-10 w-full px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
      <option value="">Prioridad — Todas</option>
      @foreach($priorities as $p)
        <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
      @endforeach
    </select>
  </div>

  {{-- 5) Estado --}}
  <div class="w-full sm:w-48 lg:w-56">
    <select wire:model.live="statusId"
            class="h-10 w-full px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
      <option value="">Estado — Todos</option>
      @foreach($statuses as $s)
        <option value="{{ $s['id'] }}">{{ $s['name'] }}</option>
      @endforeach
    </select>
  </div>

  {{-- 6) Acciones --}}
  <div class="flex w-full flex-wrap justify-end gap-2 md:w-auto md:flex-nowrap md:ml-auto">
    <button wire:click="$refresh"
            class="inline-flex items-center gap-2 rounded-lg px-4 h-10 text-sm font-medium border border-slate-300 hover:bg-white">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12 6V3L8 7l4 4V8a4 4 0 11-4 4H6a6 6 0 106-6z"/></svg>
      Refrescar
    </button>
    <button wire:click="openCreate"
            class="inline-flex items-center gap-2 rounded-lg px-4 h-10 text-sm font-medium text-white shadow-md hover:shadow-lg"
            style="background:linear-gradient(135deg,#176300,#005a0f)">
      + Nuevo
    </button>
  </div>
</div>

  {{-- TABLA --}}
  <div class="overflow-x-auto bg-white border border-slate-200 rounded-xl">
    <table class="min-w-full text-sm">
      <thead class="bg-slate-50 text-slate-600">
        <tr>
          <th class="text-left px-3 py-2">Número</th>
          <th class="text-left px-3 py-2">Almacén</th>
          <th class="text-left px-3 py-2">Responsable</th>
          <th class="text-left px-3 py-2">Título</th>
          <th class="text-left px-3 py-2">Creación</th>
          <th class="text-left px-3 py-2">Prioridad</th>
          <th class="text-left px-3 py-2">Estado</th>
          <th class="text-left px-3 py-2">Tipo</th>
          <th class="text-right px-3 py-2">Acciones</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        
@forelse($incidents as $inc)
    @php
  $code = 'INC'.str_pad((string)$inc->id, 6, '0', STR_PAD_LEFT);
  $isClosed = $closedStatusId && (int)$inc->incident_status_id === (int)$closedStatusId;

  $user   = auth()->user();
  $isRoot = $user && method_exists($user, 'hasRole') && ($user->hasRole('root') || $user->hasRole('proyectos_ti'));
  $canEdit = !$isClosed || $isRoot;

  // utilidades de estilos
  $btnBase   = 'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-sm font-medium ring-1 ring-inset shadow-sm transition hover:shadow focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
  $btnEdit   = 'bg-sky-50 text-sky-700 ring-sky-200 hover:bg-white focus-visible:ring-sky-500';
  $btnDanger = 'bg-red-50 text-red-700 ring-red-200 hover:bg-white focus-visible:ring-red-500';

  $badgeBase = 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset';

  $statusName = $inc->status?->name ?? null;

  $statusKey  = \Illuminate\Support\Str::lower($statusName ?? '');

  $badgeTone = match ($statusKey) {
    'cerrado' => 'bg-red-50 text-red-700 ring-red-200',
    'creado'  => 'bg-blue-50 text-blue-700 ring-blue-200',
    default   => 'bg-slate-50 text-slate-700 ring-slate-200',
  };
@endphp

  

    <tr class="hover:bg-slate-50/60">
      <td class="px-3 py-2">
        <a href="#"
           class="font-medium text-primary-700 hover:underline"
           wire:click.prevent="openView({{ $inc->id }})">
          {{ $code }}
        </a>
      </td>

      <td class="px-3 py-2">{{ $inc->warehouse?->name ?? '—' }}</td>
      <td class="px-3 py-2">{{ $inc->responsible?->name ?? '—' }}</td>

      <td class="px-3 py-2">
        <div class="truncate max-w-[380px]" title="{{ $inc->title }}">{{ $inc->title }}</div>
      </td>

      <td class="px-3 py-2">
        {{ optional($inc->opened_at ?? $inc->created_at)->diffForHumans() ?? '—' }}
      </td>

      <td class="px-3 py-2">{{ $inc->priority?->name ?? '—' }}</td>

      {{-- Estado como badge con tonos por nombre --}}
      <td class="px-3 py-2">
        @if($statusName)
          <span class="{{ $badgeBase }} {{ $badgeTone }}" title="{{ $statusName }}">
            {{ $statusName }}
          </span>
        @else
          —
        @endif
      </td>

      <td class="px-3 py-2">{{ $inc->type?->name ?? '—' }}</td>

      <td class="px-3 py-2">
        <div class="flex items-center justify-end gap-2">

          @if($canEdit)
            <a href="#"
               class="{{ $btnBase }} {{ $btnEdit }}"
               wire:click.prevent="edit({{ $inc->id }})"
               aria-label="Editar {{ $code }}">
              {{-- icono lápiz (Heroicons) --}}
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M15.586 3.586a2 2 0 0 1 0 2.828l-8.5 8.5a2 2 0 0 1-.878.502l-3.036.76a.5.5 0 0 1-.606-.606l.76-3.036a2 2 0 0 1 .502-.878l8.5-8.5a2 2 0 0 1 2.828 0z"/>
              </svg>
              Editar
            </a>
          @endif

          {{-- Eliminar (solo root). El server valida; aquí sólo mostramos/ocultamos --}}
          @if($isRoot)
            <button
              class="{{ $btnBase }} {{ $btnDanger }}"
              x-data
              x-on:click.prevent="if(confirm('¿Eliminar {{ $code }}? Esta acción no se puede deshacer.')) { $wire.delete({{ $inc->id }}) }"
              aria-label="Eliminar {{ $code }}">
              {{-- icono papelera (Heroicons) --}}
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M9 2a1 1 0 0 0-1 1v1H5.5a.5.5 0 0 0 0 1h9a.5.5 0 1 0 0-1H12V3a1 1 0 0 0-1-1H9Zm-3 6a.75.75 0 0 1 1.5 0v6a.75.75 0 0 1-1.5 0V8Zm3.75 0a.75.75 0 0 1 1.5 0v6a.75.75 0 0 1-1.5 0V8Zm4.5 0a.75.75 0 0 1 1.5 0v6a.75.75 0 0 1-1.5 0V8Z" clip-rule="evenodd"/>
                <path d="M4.5 6.5a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 .5.5V15a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6.5Z"/>
              </svg>
              Eliminar
            </button>
          @endif

        </div>
      </td>
    </tr>



  @empty
    <tr>
      <td colspan="9" class="px-3 py-8 text-center text-slate-500">No se encontraron incidentes</td>
    </tr>
  @endforelse
</tbody>
    </table>
  </div>

  <div>
    {{ $incidents->onEachSide(1)->links() }}
  </div>

  {{-- ===================== MODAL CREAR/EDITAR ===================== --}}
  @php use Illuminate\Support\Str; @endphp
  {{-- Copiamos tu markup y lo cableamos a las props del componente --}}
  {{-- Modal CREAR/EDITAR incidente --}}
  <div x-data="{
        open: @entangle('modalOpen').live,
        save(){ $wire.save() },
        status: @entangle('incident_status_id'),
        closedId: {{ (int)($closedStatusId ?? 0) }}
      }" x-cloak>
    <template x-teleport="body">
      <div x-show="open" x-transition.opacity class="fixed inset-0 z-[9999] flex items-center justify-center p-3 sm:p-4"
           @keydown.window.escape="open=false"
           @keydown.window.prevent.meta.s="save()"
           @keydown.window.prevent.ctrl.s="save()"
           role="dialog" aria-modal="true" aria-labelledby="inc-title">

        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/50 backdrop-blur-[2px]" @click="open=false"></div>

        <!-- Card -->
        <div @click.stop x-trap.noscroll="open"
             class="relative w-full max-w-6xl rounded-2xl bg-white shadow-2xl ring-1 ring-black/5
                    max-h-[92vh] overflow-hidden flex flex-col">

          <!-- Header -->
          <div class="sticky top-0 z-10 border-b border-slate-200 bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/70">
            <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-3">
              <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <h3 id="inc-title" class="text-xl sm:text-2xl font-bold text-slate-900">
                    {{ $editingId ? 'Editar incidente' : 'Nuevo incidente' }}
                  </h3>
                  @if($editingId)
                    <span class="text-xs sm:text-sm font-medium text-slate-600">{{ 'INC'.str_pad((string)$editingId, 6, '0', STR_PAD_LEFT) }}</span>
                  @endif
                </div>
              </div>

             
            </div>
          </div>

          <!-- Body -->
          <div class="overflow-y-auto flex-1 px-4 sm:px-6 py-4">
            <div class="grid grid-cols-12 gap-x-4 gap-y-3 text-sm">

              <!-- Título -->
              <div class="col-span-12">
                 @if ($errors->any())
  <div class="mx-4 sm:mx-6 mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-red-800 text-sm">
    <div class="font-semibold mb-1">Hay errores en el formulario:</div>
    <ul class="list-disc pl-5 space-y-0.5">
      @foreach (array_slice($errors->all(), 0, 3) as $err)
        <li>{{ $err }}</li>
      @endforeach
    </ul>
    @if (count($errors->all()) > 3)
      <div class="mt-1 text-xs opacity-80">…y {{ count($errors->all()) - 3 }} más.</div>
    @endif
  </div>
@endif
                <label class="block text-xs font-medium text-slate-600 mb-1">Título</label>
                <input type="text" wire:model.defer="title" placeholder="Breve resumen del incidente"
                       class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
                @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <!-- Prioridad / Estado / Flujo -->
              <div class="col-span-12 sm:col-span-4">
                <label class="block text-xs font-medium text-slate-600 mb-1">Prioridad</label>
                <select wire:model.defer="incident_priority_id"
                        class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                      <option value=""></option>  
                  @foreach($priorities as $p)<option value="{{ $p['id'] }}">{{ $p['name'] }}</option>@endforeach
                </select>
                @error('incident_priority_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              @if(!$editingId)
                <input type="hidden" wire:model="incident_status_id">
              @endif

              @if($editingId)
                <div class="col-span-12 sm:col-span-4">
                  <label class="block text-xs font-medium text-slate-600 mb-1">Estado</label>
                  <select wire:model.defer="incident_status_id"
                          class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    @foreach($statusesForModal as $s)
                      <option value="{{ $s['id'] }}">{{ $s['name'] }}</option>
                    @endforeach
                  </select>
                  @error('incident_status_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
              @endif

              <div class="col-span-12 sm:col-span-4">
                <label class="block text-xs font-medium text-slate-600 mb-1">Flujo</label>
                <select wire:model.defer="incident_flow_id"
                        class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                  <option value="">—</option>
                  @foreach($flows as $f)<option value="{{ $f['id'] }}">{{ $f['name'] }}</option>@endforeach
                </select>
                @error('incident_flow_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <!-- Almacén / Herramienta -->
               <div class="col-span-12 sm:col-span-4">
                <label class="block text-xs font-medium text-slate-600 mb-1">Almacén</label>
                <div
                  x-data="{
                    open:false,
                    focused:0,
                    options: @entangle('warehouseOptionsModal').live,
                    query:   @entangle('warehouseSearchModal').live,
                    get hasValue(){ return Boolean(@this.get('warehouse_id')) },
                    move(dir){ if(!this.options.length) return; this.focused = (this.focused + dir + this.options.length) % this.options.length; },
                    choose(){ if(this.options[this.focused]) this.select(this.options[this.focused]); },
                    select(opt){ $wire.selectWarehouseModal(opt.id); this.open=false; this.focused=0; },
                    clear(){ $wire.clearWarehouseModal(); this.focused=0; this.open=false; },
                  }"
                  class="relative"
                >
                  <input type="text"
                         x-model="query"
                         @focus="open=true"
                         @keydown.arrow-down.prevent="move(1)"
                         @keydown.arrow-up.prevent="move(-1)"
                         @keydown.enter.prevent="choose()"
                         @keydown.escape.prevent="open=false"
                         @click.outside="open=false"
                         wire:model.live.debounce.250ms="warehouseSearchModal"
                         placeholder="Buscar almacén…"
                         class="w-full h-9 px-3 pr-8 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"
                         role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="whm-listbox" />

                  <button type="button" x-show="hasValue" @click="clear()"
                          class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-700"
                          aria-label="Limpiar almacén">✕</button>

                  <div x-show="open && options.length"
                       class="absolute z-20 mt-1 w-full rounded-lg border bg-white shadow-lg max-h-56 overflow-auto"
                       @mousedown.prevent>
                    <ul id="whm-listbox" role="listbox" class="py-1 text-sm">
                      <template x-for="(opt,idx) in options" :key="opt.id">
                        <li class="px-3 py-2 cursor-pointer"
                            :class="focused===idx ? 'bg-slate-100' : ''"
                            role="option"
                            @mouseenter="focused=idx"
                            @click="select(opt)">
                          <span x-text="opt.name"></span>
                        </li>
                      </template>
                    </ul>
                  </div>
                </div>
				@error('warehouse_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

<!-- Herramienta (dependiente de Almacén) -->
<div wire:key="tools-select-{{ $warehouse_id ?? 'x' }}" class="col-span-12 sm:col-span-4">
  <label class="block text-xs font-medium text-slate-600 mb-1">Herramienta</label>
  <select wire:model="tool_id"
          @disabled(! $warehouse_id)
          wire:loading.attr="disabled" wire:target="warehouse_id"
          class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
    <option value="">—</option>
    @foreach($toolsForModal as $t)
      <option value="{{ $t['id'] }}">{{ $t['name'] }} @if($t['version']) (v{{ $t['version'] }}) @endif</option>
    @endforeach
  </select>
</div>

@if($editingId)
  <div class="col-span-12 sm:col-span-4">
    <label class="block text-xs font-medium text-slate-600 mb-1">ETA</label>
    <input
      type="datetime-local"
      wire:model.defer="eta"
      class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"
      {{-- opcional: step="60" para precisión de 1 min, min="{{ now()->format('Y-m-d\TH:i') }}" para no permitir pasado --}}
    />
    @error('eta') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
  </div>
@endif

              <!-- Tipo / Responsable -->
              <div class="col-span-12 sm:col-span-6">
                <label class="block text-xs font-medium text-slate-600 mb-1">Tipo</label>
                <select wire:model.defer="incident_type_id"
                        class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                  <option value="">—</option>
                  @foreach($types as $t)<option value="{{ $t['id'] }}">{{ $t['name'] }}</option>@endforeach
                </select>
                @error('incident_type_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <div class="col-span-12 sm:col-span-6">
                <label class="block text-xs font-medium text-slate-600 mb-1">Responsable</label>
                <select wire:model.defer="responsible_id"
                        class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                  <option value="">—</option>
                  @foreach($responsibles as $r)<option value="{{ $r['id'] }}">{{ $r['name'] }}</option>@endforeach
                </select>
                @error('responsible_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <!-- ETA -->
              <div class="col-span-12 sm:col-span-6" x-show="false">
                <label class="block text-xs font-medium text-slate-600 mb-1">ETA</label>
                <input type="datetime-local" wire:model.defer="eta"
                       class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"/>
                @error('eta') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <!-- Razón de cierre (solo si Estado = Cerrado) -->
              <div class="col-span-12" x-show="Number(status) === Number({{ (int)$activeClosedId }})" x-cloak>
                <label class="block text-xs font-medium text-slate-600 mb-1">Razón de cierre</label>
                <textarea rows="3" wire:model.defer="closed_reason"
                          class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"
                          placeholder="Describe brevemente el motivo del cierre"></textarea>
                @error('closed_reason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <!-- Descripción -->
              <div class="col-span-12">
                <label class="block text-xs font-medium text-slate-600 mb-1">Descripción</label>
                <textarea rows="4" wire:model.defer="description"
                          class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"
                          placeholder="Describe el problema, pasos, impacto, etc."></textarea>
                @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              {{-- Adjuntar archivos (collapsible) --}}
              <details class="col-span-12 group border border-slate-200 rounded-lg">
                <summary class="cursor-pointer select-none px-3 py-2 text-slate-700 font-medium">
                  Adjuntar archivos
                </summary>
                <div class="p-3" x-data="{ over:false }" @dragover.prevent="over=true" @dragleave.prevent="over=false" @drop.prevent="over=false">
                  <div class="border-2 border-dashed rounded-xl p-5 text-center transition bg-white/70"
                       :class="over ? 'border-primary-400 bg-primary-50/50' : 'border-slate-300'">
                    <input x-ref="fileInput" type="file" multiple class="hidden" wire:model="newFiles">
                    <div class="text-slate-600">
                      Arrastra y suelta aquí o
                      <button type="button" class="ml-1 px-3 py-1 rounded-lg border border-slate-300 hover:bg-white"
                              @click="$refs.fileInput.click()">seleccionar</button>
                    </div>
                    <div class="mt-1 text-xs text-slate-500">Máx. 10 archivos · 10MB c/u</div>
                    <div class="mt-2 text-xs text-slate-500" wire:loading wire:target="newFiles">Subiendo…</div>
                  </div>

                  <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3"
                       wire:target="newFiles" wire:loading.class="opacity-50">
                    @foreach($newFiles as $idx => $f)
                      @php $mime=$f->getMimeType(); $isImg=\Illuminate\Support\Str::startsWith($mime,'image/'); @endphp
                      <div class="relative rounded-lg border border-slate-200 bg-white p-2">
                        <button type="button" class="absolute -top-2 -right-2 w-6 h-6 flex items-center justify-center rounded-full bg-white border border-slate-300 text-slate-500 hover:bg-slate-50"
                                wire:click="removeNewFile({{ $idx }})" title="Quitar">✕</button>
                        <div class="h-24 w-full overflow-hidden rounded flex items-center justify-center bg-slate-50">
                          @if($isImg) <img src="{{ $f->temporaryUrl() }}" alt="preview" class="max-h-24 object-contain">
                          @else <div class="text-4xl">📄</div> @endif
                        </div>
                        <div class="mt-1 text-[11px] font-medium text-slate-700 truncate" title="{{ $f->getClientOriginalName() }}">
                          {{ $f->getClientOriginalName() }}</div>
                        <div class="text-[11px] text-slate-500">{{ number_format($f->getSize()/1024,0) }} KB</div>
                      </div>
                    @endforeach
                  </div>

                  @error('newFiles.*') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror

                  @if($editingId && !empty(App\Models\Incident::find($editingId)?->files))
                    <div class="mt-4 flex flex-wrap gap-2">
                      @foreach(App\Models\Incident::find($editingId)->files as $f)
                        <a href="{{ Storage::disk('public')->url($f['path']) }}" target="_blank"
                           class="px-3 py-1.5 text-xs rounded-full bg-white border border-slate-200 text-slate-700 hover:shadow">
                           {{ $f['original_name'] }}</a>
                      @endforeach
                    </div>
                  @endif
                </div>
              </details>

              {{-- Historial (solo edición) --}}
              @if($editingId)
                <details class="col-span-12 border border-slate-200 rounded-lg">
                  <summary class="cursor-pointer select-none px-3 py-2 text-slate-700 font-medium">Historial</summary>
                  <div class="grid grid-cols-12 gap-3 p-3">
                    <div class="col-span-12 lg:col-span-6">
                      <label class="block text-xs font-medium text-slate-600 mb-1">Nuevo comentario</label>
                      <textarea rows="4" wire:model.defer="newComment"
                                class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"
                                placeholder="Escribe un comentario para registrar en el historial"></textarea>
                      <p class="text-[11px] text-slate-500 mt-1">Se guardará con tu usuario y la fecha/hora actual.</p>
                    </div>
                    <div class="col-span-12 lg:col-span-6 max-h-60 overflow-y-auto space-y-2 pr-1">
                      @foreach(App\Models\Incident::find($editingId)->comments ?? [] as $c)
                        <div class="rounded border border-slate-200 p-2">
                          <div class="flex justify-between">
                            <span class="text-xs font-medium text-slate-700">
                              {{ optional(\App\Models\User::find($c['user_id']))->name ?? 'Usuario' }}
                            </span>
                            <span class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($c['created_at'])->diffForHumans() }}</span>
                          </div>
                          <div class="text-sm mt-1 whitespace-pre-line text-slate-800">{{ $c['body'] }}</div>
                        </div>
                      @endforeach
                      @if(empty(App\Models\Incident::find($editingId)?->comments))
                        <div class="text-slate-500 text-sm text-center py-4">Sin comentarios</div>
                      @endif
                    </div>
                  </div>
                </details>
              @endif

            </div>
          </div>

          <!-- Footer -->
          <div class="sticky bottom-0 z-10 border-t border-slate-200 bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/70 px-4 sm:px-6 py-3">
            <div class="flex items-center justify-end gap-2">
              <div wire:loading.flex wire:target="save"
                   class="absolute inset-0 bg-white/60 backdrop-blur-sm z-20 items-center justify-center">
                <div class="flex items-center gap-3 text-slate-700">
                  <svg class="animate-spin h-5 w-5" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                  </svg>
                  Guardando…
                </div>
              </div>

              <button class="rounded-lg px-4 py-2 text-slate-700 border border-slate-300 hover:bg-white" @click="open=false">
                Cancelar
              </button>
              <button class="rounded-lg px-5 py-2.5 text-white font-medium shadow-md hover:shadow-lg transition-all
                             disabled:opacity-60 disabled:cursor-not-allowed"
                      style="background:linear-gradient(135deg,#176300,#005a0f)"
                      wire:click="save" wire:loading.attr="disabled" wire:target="save,newFiles">
                Guardar (Ctrl/Cmd+S)
              </button>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>

  {{-- ===================== MODAL VER ===================== --}}
  {{-- Reutilizamos casi tal cual tu markup de VER, atado a $view --}}
  <div
    x-data="{
      open: @entangle('viewOpen').live,
      // Archivos (horizontal)
      filesCanLeft: false,
      filesCanRight: false,
      updateFilesBounds() {
        const el = this.$refs.filesWrap;
        if (!el) { this.filesCanLeft = false; this.filesCanRight = false; return; }
        this.filesCanLeft  = el.scrollLeft > 0;
        this.filesCanRight = (el.scrollLeft + el.offsetWidth) < (el.scrollWidth - 4);
      },
      scrollH(el, px) { el?.scrollBy({ left: px, behavior: 'smooth' }); this.$nextTick(()=>this.updateFilesBounds()); },
      // Comentarios (vertical)
      commentsCanUp: false,
      commentsCanDown: false,
      updateCommentsBounds() {
        const el = this.$refs.commentsWrap;
        if (!el) { this.commentsCanUp = false; this.commentsCanDown = false; return; }
        this.commentsCanUp   = el.scrollTop > 0;
        this.commentsCanDown = (el.scrollTop + el.offsetHeight) < (el.scrollHeight - 4);
      },
      scrollV(el, px) { el?.scrollBy({ top:  px, behavior: 'smooth' }); this.$nextTick(()=>this.updateCommentsBounds()); },
    }"
    x-cloak
    wire:key="incident-view-modal-{{ $view['id'] ?? 'x' }}"
  >
    <template x-teleport="body">
      <div
        x-show="open"
        x-transition.opacity
        class="fixed inset-0 z-[9999] flex items-center justify-center p-4"
      >
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="open=false; $wire.closeView()"></div>

        <div
          @click.stop
          x-trap.noscroll="open"
          class="relative w-full max-w-5xl rounded-xl bg-white shadow-2xl ring-1 ring-black/5
                 max-h-[90vh] overflow-hidden flex flex-col"
        >

          {{-- Header --}}
          <div class="sticky top-0 z-10 bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-slate-200/80 backdrop-blur-sm">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 px-6 py-4">
              <div class="flex-1 min-w-0">
                <h3 class="text-xl sm:text-2xl font-bold text-slate-800 truncate">Incidente: {{ $view['code'] ?? '' }}</h3>
              </div>

              @php
                $prio = $view['priority'] ?? null;
                $prioClass = match($prio) {
                  'Crítica' => 'bg-red-100 text-red-800 border-red-200',
                  'Alta'    => 'bg-orange-100 text-orange-800 border-orange-200',
                  'Media'   => 'bg-amber-100 text-amber-800 border-amber-200',
                  default   => 'bg-slate-100 text-slate-800 border-slate-200',
                };

                $etaDate  = $view['eta_date'] ?? null;
                $etaAgo   = $view['eta_ago']  ?? null;
                $etaClass = 'bg-slate-100 text-slate-800 border-slate-200';
                if ($etaDate) {
                  $etaPast  = \Carbon\Carbon::parse($etaDate)->endOfDay()->isPast();
                  $etaClass = $etaPast ? 'bg-red-100 text-red-800 border-red-200' : 'bg-sky-100 text-sky-800 border-sky-200';
                }
              @endphp

              <div class="flex flex-wrap items-center gap-2 text-sm shrink-0">
                @if(!empty($view['status']))
                  <span class="rounded-full px-3 py-1 text-xs font-medium bg-emerald-100 text-emerald-800 border border-emerald-200">
                    Estado: {{ $view['status'] }}
                  </span>
                @endif

                @if(!empty($view['priority']))
                  <span class="rounded-full px-3 py-1 text-xs font-medium {{ $prioClass }}">
                   Prioridad: {{ $view['priority'] }}
                  </span>
                @endif

                @if(!empty($view['flow']))
                  <span class="rounded-full px-3 py-1 text-xs font-medium bg-indigo-100 text-indigo-800 border border-indigo-200">
                    Flujo: {{ $view['flow'] }}
                  </span>
                @endif

                

                @if(!empty($etaDate))
                  <span class="rounded-full px-3 py-1 text-xs font-medium {{ $etaClass }}">
                    ETA: {{ $etaDate }}
                    @if(!empty($etaAgo)) <span class="opacity-70">({{ $etaAgo }})</span> @endif
                  </span>
                @endif
              </div>

              <button class="text-slate-500 hover:text-slate-700 transition-colors p-1 rounded-full hover:bg-slate-100" @click="open=false; $wire.closeView()">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>
          </div>

          {{-- Body --}}
          <div class="overflow-y-auto flex-1 px-4 sm:px-6 py-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="bg-slate-50 rounded-lg p-4">
                <div class="text-center text-lg font-semibold text-slate-700 mb-2">Título</div>
                <div class="mt-1 text-lg font-medium leading-snug whitespace-pre-line text-slate-800">
                  {{ $view['title'] ?? '—' }}
                </div>
              </div>

              <div class="grid grid-cols-2 gap-4">
                <div class="bg-slate-50 rounded-lg p-3 text-center">
                  <div class="text-xs uppercase tracking-wide text-slate-500">Almacén</div>
                  <div class="font-medium text-slate-800 mt-1">{{ $view['warehouse'] ?? '—' }}</div>
                </div>
                <div class="bg-slate-50 rounded-lg p-3 text-center">
                  <div class="text-xs uppercase tracking-wide text-slate-500">Tipo</div>
                  <div class="font-medium text-slate-800 mt-1">{{ $view['type'] ?? '—' }}</div>
                </div>
                <div class="bg-slate-50 rounded-lg p-3 text-center">
                  <div class="text-xs uppercase tracking-wide text-slate-500">Flujo</div>
                  <div class="font-medium text-slate-800 mt-1">{{ $view['flow'] ?? '—' }}</div>
                </div>
                <div class="bg-slate-50 rounded-lg p-3 text-center">
                  <div class="text-xs uppercase tracking-wide text-slate-500">Responsable</div>
                  <div class="font-medium text-slate-800 mt-1">{{ $view['responsible'] ?? '—' }}</div>
                </div>
              </div>
            </div>

            <hr class="my-6 border-slate-200">

            <div class="bg-slate-50 rounded-lg p-4">
              <div class="text-center text-xl font-semibold text-slate-700 mb-2">Descripción</div>
              <div class="mt-2 text-base leading-relaxed whitespace-pre-line text-slate-800">
                {{ $view['description'] ?? '—' }}
              </div>
            </div>

            <hr class="my-6 border-slate-200">

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div class="bg-slate-50 rounded-lg p-3 text-center">
                <div class="text-xs uppercase tracking-wide text-slate-500">Fecha creación</div>
                <div class="font-medium text-slate-800 mt-1">{{ $view['opened_date'] ?? '—' }}</div>
              </div>
              <div class="bg-slate-50 rounded-lg p-3 text-center">
                <div class="text-xs uppercase tracking-wide text-slate-500">Creador</div>
                <div class="font-medium text-slate-800 mt-1">{{ $view['opened_by'] ?? '—' }}</div>
              </div>
              <div class="bg-slate-50 rounded-lg p-3 text-center">
                <div class="text-xs uppercase tracking-wide text-slate-500">Fecha cierre</div>
                <div class="font-medium text-slate-800 mt-1">{{ $view['closed_date'] ?? '—' }}</div>
              </div>
              <div class="bg-slate-50 rounded-lg p-3 text-center">
                <div class="text-xs uppercase tracking-wide text-slate-500">Cerrado por</div>
                <div class="font-medium text-slate-800 mt-1">{{ $view['closed_by'] ?? '—' }}</div>
              </div>
            </div>

            @if(!empty($view['closed_reason']))
              <div class="mt-6 bg-slate-50 rounded-lg p-4">
                <div class="text-center text-xl font-semibold text-slate-700 mb-2">Motivo de cierre</div>
                <div class="mt-2 text-base whitespace-pre-line text-slate-800">{{ $view['closed_reason'] ?? '—' }}</div>
              </div>
            @endif

            <hr class="my-6 border-slate-200">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              {{-- Archivos --}}
              <div class="border border-slate-200 rounded-xl p-4 relative" wire:key="files-{{ $view['id'] ?? 'x' }}">
                <div class="text-center text-lg font-semibold mb-3 text-slate-700">Archivos</div>

                <div class="relative">
                  <button type="button"
                          class="absolute left-0 top-1/2 -translate-y-1/2 z-10 rounded-full p-2 bg-white/90 shadow-md hover:bg-white border border-slate-200 text-slate-600 hover:text-slate-800 disabled:opacity-50 disabled:cursor-not-allowed"
                          :disabled="!filesCanLeft"
                          @click="scrollH($refs.filesWrap, -280)">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                  </button>

                  <div x-ref="filesWrap" x-init="updateFilesBounds(); $nextTick(()=>updateFilesBounds());"
                       @scroll.debounce.50ms="updateFilesBounds()" @resize.window="updateFilesBounds()"
                       class="flex gap-4 overflow-x-auto scroll-smooth px-2 py-1 hide-scrollbar">
                    @forelse(($view['files'] ?? []) as $idx => $f)
                      @php
                        $url  = \Illuminate\Support\Facades\Storage::disk('public')->url($f['path'] ?? '');
                        $name = $f['original_name'] ?? basename($f['path'] ?? '');
                        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                        $isImg = in_array($ext, ['jpg','jpeg','png','gif','webp','bmp','svg']);
                      @endphp

                      <a wire:key="view-file-{{ $view['id'] ?? 0 }}-{{ $idx }}"
                         href="{{ $url }}" target="_blank"
                         class="shrink-0 w-36 rounded-lg border border-slate-200 bg-white hover:shadow-md transition-all p-3 block">
                        <div class="h-24 w-full overflow-hidden rounded mb-2 flex items-center justify-center bg-slate-50">
                          @if($isImg)
                            <img src="{{ $url }}" alt="{{ $name }}" class="max-h-full max-w-full object-contain">
                          @else
                            <div class="text-4xl text-slate-400">📄</div>
                          @endif
                        </div>
                        <div class="text-xs font-medium text-slate-700 truncate" title="{{ $name }}">{{ $name }}</div>
                        <div class="text-xs text-slate-500 mt-1 uppercase">{{ $ext }}</div>
                      </a>
                    @empty
                      <div class="text-slate-500 text-sm py-8 text-center w-full">No hay archivos adjuntos</div>
                    @endforelse
                  </div>

                  <button type="button"
                          class="absolute right-0 top-1/2 -translate-y-1/2 z-10 rounded-full p-2 bg-white/90 shadow-md hover:bg-white border border-slate-200 text-slate-600 hover:text-slate-800 disabled:opacity-50 disabled:cursor-not-allowed"
                          :disabled="!filesCanRight"
                          @click="scrollH($refs.filesWrap, 280)">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                  </button>
                </div>
              </div>

              {{-- Comentarios --}}
              <div class="border border-slate-200 rounded-xl p-4 relative" wire:key="comments-{{ $view['id'] ?? 'x' }}">
                <div class="text-center text-lg font-semibold mb-3 text-slate-700">Comentarios</div>

                <button type="button"
                        class="absolute right-3 top-12 rounded-full p-2 bg-white/90 shadow-md hover:bg-white border border-slate-200 text-slate-600 hover:text-slate-800 disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="!commentsCanUp"
                        @click="scrollV($refs.commentsWrap, -140)">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                  </svg>
                </button>

                <div x-ref="commentsWrap"
                     x-init="updateCommentsBounds(); $nextTick(()=>updateCommentsBounds());"
                     @scroll.debounce.50ms="updateCommentsBounds()" @resize.window="updateCommentsBounds()"
                     class="max-h-64 overflow-y-auto pr-1 space-y-3 py-1 hide-scrollbar">
                  @forelse(($view['comments'] ?? []) as $idx => $c)
                    @php
                      $u = optional(\App\Models\User::find($c['user_id'] ?? null))->name ?? 'Usuario';
                      $when = \Carbon\Carbon::parse($c['created_at'] ?? now())->diffForHumans();
                    @endphp
                    <div wire:key="view-comment-{{ $view['id'] ?? 0 }}-{{ $idx }}"
                         class="rounded-lg border border-slate-200 bg-white p-3">
                      <div class="flex justify-between items-center">
                        <span class="text-xs font-medium text-slate-700">{{ $u }}</span>
                        <span class="text-xs text-slate-500">{{ $when }}</span>
                      </div>
                      <div class="text-sm mt-2 whitespace-pre-line text-slate-800">{{ $c['body'] ?? '' }}</div>
                    </div>
                  @empty
                    <div class="text-slate-500 text-sm py-8 text-center">No hay comentarios</div>
                  @endforelse
                </div>

                <button type="button"
                        class="absolute right-3 bottom-12 rounded-full p-2 bg-white/90 shadow-md hover:bg-white border border-slate-200 text-slate-600 hover:text-slate-800 disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="!commentsCanDown"
                        @click="scrollV($refs.commentsWrap, 140)">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </button>
              </div>
            </div>
          </div>

          {{-- Footer --}}
          <div class="px-6 py-4 border-t border-slate-200 flex justify-center bg-slate-50">
            <button class="rounded-xl px-8 py-3 text-white text-base font-medium shadow-md hover:shadow-lg transition-all"
                    style="background:linear-gradient(135deg,#176300,#005a0f)"
                    @click="open=false; $wire.closeView()">Cerrar</button>
          </div>
        </div>
      </div>
    </template>

    <style>
      .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
      .hide-scrollbar::-webkit-scrollbar { display: none; }
      @media (max-width: 640px) {
        .fixed.inset-0 { padding: 1rem; }
        .max-w-5xl { width: 100%; max-height: 95vh; }
        .grid-cols-2 { grid-template-columns: 1fr; }
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        .px-6 { padding-left: 1.25rem; padding-right: 1.25rem; }
      }
    </style>
  </div>
</div>

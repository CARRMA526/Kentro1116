<div class="space-y-4">

  {{-- =================== PANEL DE SALUD (auto-check cada 5 min) =================== --}}
  <div
    wire:init="checkStatuses"
    wire:poll.5m="checkStatuses"
    class="border border-slate-200 rounded-xl bg-white p-3"
  >
    <div class="flex items-center justify-between mb-2">
      <h3 class="font-semibold text-slate-800">Estado de instancias</h3>
      <button wire:click="checkStatuses"
              class="inline-flex items-center gap-2 rounded-lg px-3 h-8 text-sm font-medium border border-slate-300 hover:bg-white">
        Revisar ahora
      </button>
    </div>

    {{-- Tira horizontal estilo “tablero” --}}
    <div class="overflow-x-auto">
      <div class="grid" style="grid-template-columns: repeat({{ max(1,$panel->count()) }}, minmax(220px, 1fr)); gap: 8px;">
        @forelse($panel as $inst)
          @php
            $ok   = $upStatus[$inst->id]['ok'] ?? null;
            $when = $upStatus[$inst->id]['ts'] ?? null;
            $dot  = $ok === true ? 'bg-emerald-500' : ($ok === false ? 'bg-red-500' : 'bg-slate-300');
            $tone = [
              'Produccion' => 'bg-emerald-50 border-emerald-200',
              'TEST'       => 'bg-amber-50 border-amber-200',
              'Desarrollo' => 'bg-sky-50 border-sky-200',
            ][$inst->environment] ?? 'bg-slate-50 border-slate-200';
          @endphp

          <a href="{{ $inst->url }}" target="_blank" rel="noopener noreferrer"
             class="rounded-lg border {{ $tone }} p-2 flex items-center gap-3 hover:bg-white transition">
            <span class="inline-block w-3 h-3 rounded-full {{ $dot }}"></span>
            <div class="min-w-0">
              <div class="text-sm font-semibold text-slate-800 truncate">{{ $inst->name }}</div>
              <div class="text-xs text-slate-600 truncate">
                {{ $inst->warehouse?->name ?? '—' }} · {{ $inst->environment }}
                @if($when) · <span class="opacity-70">chk {{ $when }}</span>@endif
              </div>
            </div>
          </a>
        @empty
          <div class="text-slate-500 text-sm p-2">No hay instancias para mostrar con los filtros actuales.</div>
        @endforelse
      </div>
    </div>
  </div>
  {{-- Filtros --}}
  <div class="flex items-center gap-2 flex-wrap">
    {{-- Ambiente --}}
    <select wire:model.live="environment"
            class="h-10 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
      <option value="all">Ambiente — Todos</option>
      @foreach($environments as $env)
        <option value="{{ $env }}">{{ $env }}</option>
      @endforeach
    </select>

    {{-- Almacén (nuevo filtro) --}}
    <select wire:model.live="warehouseId"
            class="h-10 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
      <option value="">Almacén — Todos</option>
      @foreach($warehouses as $w)
        <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
      @endforeach
    </select>

    {{-- Búsqueda --}}
    <input type="text" placeholder="Buscar por nombre, descripción o almacén"
           wire:model.live.debounce.350ms="search"
           class="h-10 w-[320px] px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />

    <div class="ml-auto flex items-center">
      <button wire:click="$refresh"
              class="inline-flex items-center gap-2 rounded-lg px-4 h-10 text-sm font-medium border border-slate-300 hover:bg-white">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12 6V3L8 7l4 4V8a4 4 0 11-4 4H6a6 6 0 106-6z"/></svg>
        Refrescar
      </button>

      @if($isAdmin || Auth::user()->hasRole('consultor_externo'))
        <button wire:click="openCreate"
                class="ml-2 inline-flex items-center gap-2 rounded-lg px-4 h-10 text-sm font-medium text-white shadow-md hover:shadow-lg"
                style="background:linear-gradient(135deg,#176300,#005a0f)">
          + Nuevo
        </button>
      @endif
    </div>
  </div>

  {{-- Grid de tarjetas --}}
  @php
    $pillTone = [
      'Produccion' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
      'TEST'       => 'bg-amber-100 text-amber-700 border-amber-200',
      'Desarrollo' => 'bg-sky-100 text-sky-700 border-sky-200',
    ];
    $btnBase   = 'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-sm font-medium ring-1 ring-inset shadow-sm transition hover:shadow';
    $btnEdit   = 'bg-sky-50 text-sky-700 ring-sky-200 hover:bg-white';
    $btnDanger = 'bg-red-50 text-red-700 ring-red-200 hover:bg-white';
  @endphp

  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @forelse($accesses as $acc)
      @php
        $tone = $pillTone[$acc->environment] ?? 'bg-slate-100 text-slate-700 border-slate-200';
      @endphp
      <div class="border border-slate-200 rounded-xl bg-white p-4 flex flex-col">
        <div class="flex items-center justify-between mb-2">
          <div class="flex items-center gap-2">
            <span class="text-[11px] px-2 py-0.5 rounded-full border {{ $tone }}">{{ $acc->environment }}</span>
            @if($acc->warehouse?->name)
              <span class="text-[11px] px-2 py-0.5 rounded-full border bg-slate-50 text-slate-700 border-slate-200">
                {{ $acc->warehouse?->name }}
              </span>
            @endif
          </div>

          @if($isAdmin)
            <div class="flex items-center gap-2">
              <a href="#" class="{{ $btnBase }} {{ $btnEdit }}" wire:click.prevent="edit({{ $acc->id }})">Editar</a>
              <button class="{{ $btnBase }} {{ $btnDanger }}"
                      x-data
                      x-on:click.prevent="if(confirm('¿Eliminar {{ $acc->name }}?')) { $wire.delete({{ $acc->id }}) }">
                Eliminar
              </button>
            </div>
          @endif
        </div>

        <h3 class="font-semibold text-lg text-slate-800 mb-1">{{ $acc->name }}</h3>
        <p class="text-slate-700 mb-4 line-clamp-4">{{ $acc->description }}</p>

        <a href="{{ $acc->url }}" target="_blank" rel="noopener noreferrer"
           class="mt-auto inline-flex items-center justify-center text-center text-[15px] font-semibold
                  text-white px-4 py-3 rounded-md"
           style="background:linear-gradient(135deg,#176300,#005a0f)">
          Abrir
        </a>
      </div>
    @empty
      <div class="col-span-full">
        <div class="text-center p-10 border rounded-lg bg-white text-slate-500">
          No hay resultados
        </div>
      </div>
    @endforelse
  </div>

  <div>
    {{ $accesses->onEachSide(1)->links() }}
  </div>

  {{-- Modal crear/editar --}}
  <div x-data="{ open: @entangle('modalOpen').live }" x-cloak>
    <template x-teleport="body">
      <div x-show="open" x-transition.opacity class="fixed inset-0 z-[9999] flex items-center justify-center p-3 sm:p-4"
           @keydown.window.escape="open=false" role="dialog" aria-modal="true" aria-labelledby="wa-title">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-[2px]" @click="open=false"></div>

        <div @click.stop x-trap.noscroll="open"
             class="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl ring-1 ring-black/5 overflow-hidden">
          <div class="px-5 py-4 border-b border-slate-200">
            <h3 id="wa-title" class="text-xl font-bold text-slate-900">
              {{ $editingId ? 'Editar acceso' : 'Nuevo acceso' }}
            </h3>
          </div>

          <div class="p-5">
            <div class="grid grid-cols-12 gap-3 text-sm">
              <div class="col-span-12 md:col-span-6">
                <label class="block text-xs font-medium text-slate-600 mb-1">Nombre</label>
                <input type="text" wire:model.defer="name"
                       class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
                @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <div class="col-span-12 md:col-span-6">
                <label class="block text-xs font-medium text-slate-600 mb-1">Almacén</label>
                <select wire:model.defer="warehouse_id"
                        class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                  <option value="">—</option>
                  @foreach($warehouses as $w)
                    <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
                  @endforeach
                </select>
                @error('warehouse_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <div class="col-span-12 md:col-span-6">
                <label class="block text-xs font-medium text-slate-600 mb-1">Ambiente</label>
                <select wire:model.defer="environment_form"
                        class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                  @foreach($environments as $env)
                    <option value="{{ $env }}">{{ $env }}</option>
                  @endforeach
                </select>
                @error('environment_form') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <div class="col-span-12 md:col-span-6">
                <label class="block text-xs font-medium text-slate-600 mb-1">URL</label>
                <input type="url" wire:model.defer="url" placeholder="https://..."
                       class="w-full h-9 px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
                @error('url') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <div class="col-span-12">
                <label class="block text-xs font-medium text-slate-600 mb-1">Descripción</label>
                <textarea rows="4" wire:model.defer="description"
                          class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"></textarea>
                @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>
            </div>
          </div>

          <div class="px-5 py-3 border-t border-slate-200 flex items-center justify-end gap-2">
            <button class="rounded-lg px-4 py-2 text-slate-700 border border-slate-300 hover:bg-white"
                    @click="open=false">Cancelar</button>
            <button class="rounded-lg px-5 py-2.5 text-white font-medium shadow-md hover:shadow-lg transition-all"
                    style="background:linear-gradient(135deg,#176300,#005a0f)"
                    wire:click="save" wire:loading.attr="disabled" wire:target="save">
              Guardar
            </button>
          </div>
        </div>
      </div>
    </template>
  </div>
</div>

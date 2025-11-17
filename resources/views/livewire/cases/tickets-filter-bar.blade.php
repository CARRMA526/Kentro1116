<div class="rounded-md border-2 border-slate-600 bg-slate-100 px-4 py-3 shadow-sm">
  <div class="flex flex-wrap items-end gap-3">
    <div class="relative w-full sm:w-40">
      <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-600 mb-1">Almacén</label>
      <select wire:model.live="warehouse_id"
              class="w-full appearance-none rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 pr-7 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">Todos</option>
        @foreach($warehouses as $w)
          @if($w->name !== 'Proyectos')
          <option value="{{ $w->id }}">{{ $w->name }}</option>
          @endif
        @endforeach
      </select>
      <span class="pointer-events-none absolute inset-y-[26px] right-3 flex items-center text-[10px] text-slate-700">▼</span>
    </div>

    <div class="relative w-full sm:w-40">
      <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-600 mb-1">Herramienta</label>
      <select wire:model.live="tool_id"
              class="w-full appearance-none rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 pr-7 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">Todas</option>
        @foreach($tools as $t)
          <option value="{{ $t->id }}">{{ $t->name }}</option>
        @endforeach
      </select>
      <span class="pointer-events-none absolute inset-y-[26px] right-3 flex items-center text-[10px] text-slate-700">▼</span>
    </div>

    <div class="relative w-full sm:w-36">
      <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-600 mb-1">Prioridad</label>
      <select wire:model.live="priority"
              class="w-full appearance-none rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 pr-7 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">Todas</option>
        @foreach(['Baja','Media','Alta','Crítica'] as $p)
          <option value="{{ $p }}">{{ $p }}</option>
        @endforeach
      </select>
      <span class="pointer-events-none absolute inset-y-[26px] right-3 flex items-center text-[10px] text-slate-700">▼</span>
    </div>

    <div class="relative w-full sm:w-36">
      <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-600 mb-1">Estado</label>
      <select wire:model.live="status_id"
              class="w-full appearance-none rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 pr-7 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="">Todos</option>
        @foreach($statuses as $status)
          <option value="{{ $status->id }}">{{ $status->name }}</option>
        @endforeach
      </select>
      <span class="pointer-events-none absolute inset-y-[26px] right-3 flex items-center text-[10px] text-slate-700">▼</span>
    </div>

    <div class="relative w-full sm:w-36 ml-auto">
      <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-600 mb-1">Orden</label>
      <select wire:model.live="sort"
              class="w-full appearance-none rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 pr-7 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500">
        <option value="date_desc">Fecha ▼</option>
        <option value="date_asc">Fecha ▲</option>
        <option value="prio_desc">Prioridad ▼</option>
        <option value="prio_asc">Prioridad ▲</option>
      </select>
      <span class="pointer-events-none absolute inset-y-[26px] right-3 flex items-center text-[10px] text-slate-700">▼</span>
    </div>

    <div class="relative w-full sm:flex-1">
      <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-600 mb-1">Buscar texto</label>
      <input type="search"
             wire:model.live.debounce.400ms="search"
             placeholder="Buscar por título, descripción o código"
             class="w-full appearance-none rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 pr-10 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500" />
      <span class="pointer-events-none absolute inset-y-[26px] right-3 flex items-center text-[11px] text-slate-500">⌕</span>
    </div>
  </div>
</div>

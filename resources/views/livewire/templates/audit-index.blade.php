<div class="p-4 md:p-6">
  {{-- Filtros --}}
  <div class="bg-white rounded-xl border border-slate-200 shadow p-4 mb-4">
    <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
      <div>
        <label class="text-xs text-slate-500">Almacén</label>
        <select wire:model="warehouseId" class="w-full rounded-lg border-slate-300">
          <option value="">Todos</option>
          @foreach($warehouses as $w)
            <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="text-xs text-slate-500">Template</label>
        <select wire:model="templateId" class="w-full rounded-lg border-slate-300" @disabled(!$warehouseId)>
          <option value="">Todos</option>
          @foreach($templates as $t)
            <option value="{{ $t['id'] }}">{{ $t['code'] }} — {{ $t['name'] }} (v{{ $t['version'] }})</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="text-xs text-slate-500">Módulo</label>
        <select wire:model="moduleId" class="w-full rounded-lg border-slate-300" @disabled(!$templateId)>
          <option value="">Todos</option>
          @foreach($modules as $m)
            <option value="{{ $m['id'] }}">{{ $m['code'] }} — {{ $m['name'] }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="text-xs text-slate-500">Acción</label>
        <select wire:model="action" class="w-full rounded-lg border-slate-300">
          <option value="">Todas</option>
          @foreach($actionsList as $a)
            <option value="{{ $a }}">{{ ucfirst($a) }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="text-xs text-slate-500">Actor</label>
        <select wire:model="actorId" class="w-full rounded-lg border-slate-300">
          <option value="">Todos</option>
          @foreach($actors as $a)
            <option value="{{ $a['id'] }}">{{ $a['name'] }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="text-xs text-slate-500">Buscar</label>
        <input type="text" wire:model.debounce.400ms="search" class="w-full rounded-lg border-slate-300" placeholder="Acción, template, módulo, actor...">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-6 gap-3 mt-3">
      <div>
        <label class="text-xs text-slate-500">Desde</label>
        <input type="date" wire:model="dateFrom" class="w-full rounded-lg border-slate-300">
      </div>
      <div>
        <label class="text-xs text-slate-500">Hasta</label>
        <input type="date" wire:model="dateTo" class="w-full rounded-lg border-slate-300">
      </div>
      <div>
        <label class="text-xs text-slate-500">Por página</label>
        <select wire:model="perPage" class="w-full rounded-lg border-slate-300">
          <option>10</option>
          <option>20</option>
          <option>50</option>
          <option>100</option>
        </select>
      </div>
      <div class="md:col-span-3 flex items-end justify-end">
        <button type="button"
                wire:click="clearFilters"
                class="px-3 py-2 rounded-lg border border-slate-300 hover:bg-slate-50">
          Limpiar filtros
        </button>
      </div>
    </div>
  </div>

  {{-- Timeline --}}
  <div class="bg-white rounded-xl border border-slate-200 shadow">
    @forelse($groups as $day => $logs)
      <div class="border-b last:border-b-0">
        <div class="px-4 py-2 bg-slate-50 text-slate-700 text-sm font-medium">
          {{ \Carbon\Carbon::parse($day)->translatedFormat('l d \\d\\e F Y') }}
        </div>

        <ul class="divide-y">
          @foreach($logs as $log)
            <li class="p-4">
              <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="flex items-start gap-3">
                  <div class="h-2.5 w-2.5 mt-2 rounded-full
                      @class([
                        'bg-emerald-500' => $log->accion === 'crear' || $log->accion === 'clonar',
                        'bg-amber-500'   => $log->accion === 'actualizar' || $log->accion === 'adjuntar' || $log->accion === 'probar',
                        'bg-rose-500'    => $log->accion === 'eliminar',
                        'bg-slate-400'   => !in_array($log->accion, ['crear','clonar','actualizar','adjuntar','probar','eliminar']),
                      ])">
                  </div>
                  <div>
                    <div class="text-sm text-slate-800">
                      <span class="font-medium">{{ ucfirst($log->accion) }}</span>
                      @if($log->template)
                        en <span class="font-mono">{{ $log->template->code }}</span>
                        <span class="text-slate-500">({{ $log->template->name }})</span>
                      @endif
                      @if($log->module)
                        · módulo <span class="font-mono">{{ $log->module->code }}</span>
                        <span class="text-slate-500">({{ $log->module->name }})</span>
                      @endif
                    </div>
                    <div class="text-xs text-slate-500">
                      Por {{ $log->actor?->name ?? 'Sistema' }} · {{ $log->created_at?->format('H:i:s') }}
                    </div>
                  </div>
                </div>

                <div class="flex items-center gap-2">
                  <span class="text-[11px] px-2 py-1 rounded-full border
                        @class([
                          'border-emerald-300 text-emerald-700 bg-emerald-50' => in_array($log->accion, ['crear','clonar']),
                          'border-amber-300 text-amber-700 bg-amber-50'       => in_array($log->accion, ['actualizar','adjuntar','probar']),
                          'border-rose-300 text-rose-700 bg-rose-50'           => $log->accion === 'eliminar',
                          'border-slate-300 text-slate-600 bg-slate-50'        => !in_array($log->accion, ['crear','clonar','actualizar','adjuntar','probar','eliminar']),
                        ])">
                    {{ ucfirst($log->accion) }}
                  </span>

                  @if($log->details)
                    <div x-data="{open:false}">
                      <button class="text-xs px-2 py-1 rounded border border-slate-300 hover:bg-slate-50" @click="open=!open">
                        Detalles
                      </button>
                      <div x-show="open" x-cloak class="mt-2 max-w-[72ch] text-xs">
                        <pre class="bg-slate-50 border border-slate-200 rounded p-2 overflow-auto">
{{ json_encode($log->details, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}
                        </pre>
                      </div>
                    </div>
                  @endif
                </div>
              </div>
            </li>
          @endforeach
        </ul>
      </div>
    @empty
      <div class="p-8 text-center text-slate-500">Sin registros para los filtros seleccionados.</div>
    @endforelse
  </div>

  <div class="mt-3">
    {{ $items->links() }}
  </div>
</div>

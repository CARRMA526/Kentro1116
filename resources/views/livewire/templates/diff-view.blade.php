<div class="p-4 md:p-6" x-data>
  {{-- Filtros --}}
  <div class="bg-white rounded-xl border border-slate-200 shadow p-4 mb-4">
    <div class="grid grid-cols-1 md:grid-cols-7 gap-3">
      <div class="md:col-span-3">
        <label class="text-xs text-slate-500">
          {{ $whAName ? "Almacén: $whAName" : 'Seleccione Almacén (izquierdo)' }}
        </label>
        <select wire:model="warehouseA" class="w-full rounded-lg border-slate-300">
          <option value="">{{ $whAName ?: 'Seleccione almacén...' }}</option>
          @foreach($warehouses as $w)
            <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
          @endforeach
        </select>
      </div>

      <div class="md:col-span-3">
        <label class="text-xs text-slate-500">
          {{ $whBName ? "Almacén: $whBName" : 'Seleccione Almacén (derecho)' }}
        </label>
        <select wire:model="warehouseB" class="w-full rounded-lg border-slate-300">
          <option value="">{{ $whBName ?: 'Seleccione almacén...' }}</option>
          @foreach($warehouses as $w)
            <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
          @endforeach
        </select>
      </div>

      <div class="md:col-span-1 flex items-end justify-end">
        <button type="button"
                wire:click="compare"
                class="px-4 py-2 rounded-lg bg-sky-600 text-white hover:bg-sky-700 disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="!$wire.get('warehouseA') || !$wire.get('warehouseB') || $wire.get('warehouseA') === $wire.get('warehouseB')">
          Ver diferencias
        </button>
      </div>
    </div>

    {{-- Info de templates --}}
    @if($templateA || $templateB)
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-4">
        <div class="rounded-lg border border-slate-200 p-3">
          <div class="text-xs text-slate-500 mb-1">Template {{ $whAName ?: '—' }}</div>
          @if($templateA)
            <div class="text-sm text-slate-700">
              <span class="font-semibold">{{ $templateA->name }}</span>
              <span class="font-mono text-slate-500">({{ $templateA->code }})</span>
            </div>
            <div class="text-xs text-slate-500">Versión {{ $templateA->version }} · Estado {{ ucfirst($templateA->status) }}</div>
          @else
            <div class="text-sm text-amber-700">No existe Template para {{ $whAName ?: 'este almacén' }}</div>
          @endif
        </div>

        <div class="rounded-lg border border-slate-200 p-3">
          <div class="text-xs text-slate-500 mb-1">Template {{ $whBName ?: '—' }}</div>
          @if($templateB)
            <div class="text-sm text-slate-700">
              <span class="font-semibold">{{ $templateB->name }}</span>
              <span class="font-mono text-slate-500">({{ $templateB->code }})</span>
            </div>
            <div class="text-xs text-slate-500">Versión {{ $templateB->version }} · Estado {{ ucfirst($templateB->status) }}</div>
          @else
            <div class="text-sm text-amber-700">No existe Template para {{ $whBName ?: 'este almacén' }}</div>
          @endif
        </div>
      </div>
    @endif
  </div>

  {{-- Resumen --}}
  @if($hasRun)
    @if(!$templateA || !$templateB)
      <div class="bg-white rounded-xl border border-amber-200 shadow p-6 text-amber-700">
        Debe existir un Template en ambos almacenes para comparar.
      </div>
    @else
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
        <div class="bg-slate-50 rounded-xl border border-slate-200 p-4">
          <div class="text-xs text-slate-500">Total módulos</div>
          <div class="text-2xl font-semibold text-slate-800">{{ $summary['total'] ?? 0 }}</div>
        </div>
        <div class="bg-emerald-50 rounded-xl border border-emerald-200 p-4">
          <div class="text-xs text-emerald-700">Solo en {{ $whBName ?: 'B' }} (agregados)</div>
          <div class="text-2xl font-semibold text-emerald-800">{{ $summary['onlyB'] ?? 0 }}</div>
        </div>
        <div class="bg-rose-50 rounded-xl border border-rose-200 p-4">
          <div class="text-xs text-rose-700">Solo en {{ $whAName ?: 'A' }} (eliminados)</div>
          <div class="text-2xl font-semibold text-rose-800">{{ $summary['onlyA'] ?? 0 }}</div>
        </div>
        <div class="bg-amber-50 rounded-xl border border-amber-200 p-4">
          <div class="text-xs text-amber-700">Modificados</div>
          <div class="text-2xl font-semibold text-amber-800">{{ $summary['modified'] ?? 0 }}</div>
        </div>
      </div>

      {{-- Leyenda --}}
      <div class="flex flex-wrap gap-2 mb-3 text-xs">
        <span class="px-2 py-1 rounded-full bg-slate-100 text-slate-700">= Igual</span>
        <span class="px-2 py-1 rounded-full bg-amber-100 text-amber-700">≠ Modificado</span>
        <span class="px-2 py-1 rounded-full bg-emerald-100 text-emerald-700">+ Agregado en {{ $whBName ?: 'B' }}</span>
        <span class="px-2 py-1 rounded-full bg-rose-100 text-rose-700">− Eliminado desde {{ $whAName ?: 'A' }}</span>
      </div>

      {{-- Tabla de diferencias --}}
      <div class="bg-white rounded-xl border border-slate-200 shadow">
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
              <tr>
                <th class="px-4 py-2 text-left w-40">Módulo</th>
                <th class="px-4 py-2 text-left">{{ ($whAName ?: 'A') }} · Estado</th>
                <th class="px-4 py-2 text-left">{{ ($whBName ?: 'B') }} · Estado</th>
                <th class="px-4 py-2 text-left">Cambios</th>
                <th class="px-4 py-2 text-left w-16">Det.</th>
              </tr>
            </thead>
            <tbody>
              @forelse($diffs as $row)
                @php
                  $rowClass = match($row['category']){
                    'added'    => 'bg-emerald-50',
                    'removed'  => 'bg-rose-50',
                    'modified' => 'bg-amber-50',
                    default    => ''
                  };
                @endphp
                <tr class="border-t {{ $rowClass }}" x-data="{open:false}">
                  <td class="px-4 py-2 align-top">
                    <div class="font-mono">{{ $row['code'] }}</div>
                    <div class="text-xs text-slate-500">
                      {{ $row['left']['name'] ?? '—' }} / {{ $row['right']['name'] ?? '—' }}
                    </div>
                  </td>
                  <td class="px-4 py-2 align-top">
                    @if($row['left']['exists'])
                      <div class="text-xs px-2 py-1 rounded-full inline-block
                        @class([
                          'bg-slate-200 text-slate-800'     => $row['left']['status']==='apagado',
                          'bg-emerald-200 text-emerald-900' => $row['left']['status']==='prendido',
                          'bg-amber-200 text-amber-900'     => $row['left']['status']==='modificado',
                          'bg-rose-200 text-rose-900'       => $row['left']['status']==='no_instalado',
                        ])">
                        {{ str_replace('_',' ', ucfirst($row['left']['status'] ?? '')) }}
                      </div>
                      <div class="text-[11px] text-slate-500 mt-1">
                        Docs: {{ $row['left']['att_cnt'] }} · Tests: {{ $row['left']['test_cnt'] }}
                      </div>
                    @else
                      <span class="text-slate-400">—</span>
                    @endif
                  </td>
                  <td class="px-4 py-2 align-top">
                    @if($row['right']['exists'])
                      <div class="text-xs px-2 py-1 rounded-full inline-block
                        @class([
                          'bg-slate-200 text-slate-800'     => $row['right']['status']==='apagado',
                          'bg-emerald-200 text-emerald-900' => $row['right']['status']==='prendido',
                          'bg-amber-200 text-amber-900'     => $row['right']['status']==='modificado',
                          'bg-rose-200 text-rose-900'       => $row['right']['status']==='no_instalado',
                        ])">
                        {{ str_replace('_',' ', ucfirst($row['right']['status'] ?? '')) }}
                      </div>
                      <div class="text-[11px] text-slate-500 mt-1">
                        Docs: {{ $row['right']['att_cnt'] }} · Tests: {{ $row['right']['test_cnt'] }}
                      </div>
                    @else
                      <span class="text-slate-400">—</span>
                    @endif
                  </td>
                  <td class="px-4 py-2 align-top">
                    @if($row['category']==='equal')
                      <span class="text-xs px-2 py-1 rounded-full bg-slate-100 text-slate-700">Igual</span>
                    @else
                      <div class="flex flex-wrap gap-1">
                        @foreach($row['changeTypes'] as $c)
                          <span class="text-xs px-2 py-1 rounded-full
                                @class([
                                  'bg-amber-100 text-amber-700' => $c==='status' || $c==='name' || $c==='photo',
                                  'bg-sky-100 text-sky-700'     => $c==='attachments' || $c==='tests',
                                ])">
                            {{ ucfirst($c) }}
                          </span>
                        @endforeach
                        @if($row['category']==='added')
                          <span class="text-xs px-2 py-1 rounded-full bg-emerald-100 text-emerald-700">Agregado</span>
                        @endif
                        @if($row['category']==='removed')
                          <span class="text-xs px-2 py-1 rounded-full bg-rose-100 text-rose-700">Eliminado</span>
                        @endif
                      </div>
                    @endif
                  </td>
                  <td class="px-4 py-2 align-top">
                    <button class="px-2 py-1 text-xs rounded border border-slate-300 hover:bg-white/50"
                            @click="open=!open">
                      {{ __('Ver') }}
                    </button>
                  </td>
                </tr>
                <tr x-show="open" x-cloak class="border-t">
                  <td colspan="5" class="px-4 py-3 bg-slate-50">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                      <div class="rounded-lg border border-slate-200 p-3">
                        <div class="text-xs font-medium text-slate-700 mb-1">Solo en {{ $whAName ?: 'A' }}</div>
                        <div class="text-xs text-slate-600">
                          <div class="mb-1">Documentos:</div>
                          @if($row['att_only_left']) <ul class="list-disc ml-5 mb-2">
                            @foreach($row['att_only_left'] as $n) <li>{{ $n }}</li> @endforeach
                          </ul> @else <div class="text-slate-400">—</div> @endif

                          <div class="mb-1">Pruebas:</div>
                          @if($row['test_only_left']) <ul class="list-disc ml-5">
                            @foreach($row['test_only_left'] as $n) <li>{{ $n }}</li> @endforeach
                          </ul> @else <div class="text-slate-400">—</div> @endif
                        </div>
                      </div>
                      <div class="rounded-lg border border-slate-200 p-3">
                        <div class="text-xs font-medium text-slate-700 mb-1">Solo en {{ $whBName ?: 'B' }}</div>
                        <div class="text-xs text-slate-600">
                          <div class="mb-1">Documentos:</div>
                          @if($row['att_only_right']) <ul class="list-disc ml-5 mb-2">
                            @foreach($row['att_only_right'] as $n) <li>{{ $n }}</li> @endforeach
                          </ul> @else <div class="text-slate-400">—</div> @endif

                          <div class="mb-1">Pruebas:</div>
                          @if($row['test_only_right']) <ul class="list-disc ml-5">
                            @foreach($row['test_only_right'] as $n) <li>{{ $n }}</li> @endforeach
                          </ul> @else <div class="text-slate-400">—</div> @endif
                        </div>
                      </div>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Sin resultados.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    @endif
  @endif
</div>

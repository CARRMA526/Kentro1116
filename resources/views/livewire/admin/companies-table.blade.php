<div>
  <div class="space-y-3">
    {{-- Controles --}}
    <div class="flex flex-col md:flex-row md:items-center gap-3">
      <div class="flex-1">
        <label class="block text-sm font-medium text-slate-700">Las Empresas son organizaciones que prestan servicios a CCU.</label>
      </div>
    </div>

    <div class="flex flex-col md:flex-row md:items-center gap-3">
      <div class="flex-1">
        <input type="text"
               placeholder="Buscar por nombre o tipo…"
               wire:model.live.debounce.300ms="search"
               class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500" />
      </div>

      <div class="flex flex-wrap items-center gap-2 w-full md:w-auto md:justify-end">
        <select wire:model="perPage"
                class="rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500 w-full sm:w-auto">
          <option value="10">10 por página</option>
          <option value="25">25 por página</option>
          <option value="50">50 por página</option>
          <option value="100">100 por página</option>
        </select>

        @if(auth()->user()->hasAnyRole(['root','proyectos.interno']))
          <button type="button" class="btn-primary rounded-xl px-4 py-2 w-full sm:w-auto text-center"
                  wire:click="openCreate">
            Nueva empresa
          </button>
        @endif
      </div>
    </div>

    {{-- Tabla --}}
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead>
          <tr class="text-left text-slate-500">
            <th class="px-3 py-2 cursor-pointer" wire:click="sortBy('companies.name')">
              Nombre
              @if($sortField==='companies.name')
                <span class="opacity-60">{{ $sortDirection==='asc'?'▲':'▼' }}</span>
              @endif
            </th>
            <th class="px-3 py-2">Tipo</th>
            <th class="px-3 py-2">Central</th>
            <th class="px-3 py-2">Almacenes</th>
            <th class="px-3 py-2">Usuarios</th>
            <th class="px-3 py-2">Herramientas</th>
            <th class="px-3 py-2 text-right">Acciones</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @forelse($rows as $c)
            <tr class="hover:bg-slate-50">
              <td class="px-3 py-2 font-medium text-slate-800">{{ $c->name }}</td>
              <td class="px-3 py-2">
                <span class="px-2 py-0.5 rounded-full text-xs
                  {{ $c->type === 'CCU' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                  {{ $c->type }}
                </span>
              </td>
              <td class="px-3 py-2">
                <span class="px-2 py-0.5 rounded text-xs
                  {{ $c->is_central ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                  {{ $c->is_central ? 'Sí' : 'No' }}
                </span>
              </td>
              <td class="px-3 py-2">{{ $c->warehouses_count }}</td>
              <td class="px-3 py-2">{{ $c->users_count }}</td>
              <td class="px-3 py-2">{{ $c->tools_count ?? $c->tools()->count() }}</td>
              <td class="px-3 py-2">
                <div class="flex items-center justify-end gap-2">
                  @if(auth()->user()->hasAnyRole(['root','proyectos.interno']))
                    {{-- Herramientas --}}
                    <button type="button" class="rounded-xl px-3 py-1.5 text-white"
                            style="background:linear-gradient(135deg,#2563eb,#3b82f6)"
                            wire:click.prevent="openTools({{ $c->id }})">
                      Herramientas
                    </button>

                    {{-- Editar (evita editar la fila CCU si así lo deseas) --}}
                    @if($c->name !== 'CCU')
                      <button class="rounded-xl px-3 py-1.5 text-white"
                              style="background:linear-gradient(135deg,#176300,#005a0f)"
                              wire:click="openEdit({{ $c->id }})">
                        Editar
                      </button>
                    @endif
                  @endif

                  @role('root')
                    @if($c->name !== 'CCU')
                      <button
                        wire:click="delete({{ $c->id }})"
                        onclick="confirm('¿Eliminar empresa?') || event.stopImmediatePropagation()"
                        class="rounded-xl px-3 py-1.5 text-white"
                        style="background:linear-gradient(135deg,#f97316,#fb923c)">
                        Eliminar
                      </button>
                    @endif
                  @endrole
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="px-3 py-8 text-center text-slate-500">
                No hay empresas que coincidan con la búsqueda.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div>
      {{ $rows->onEachSide(1)->links() }}
    </div>
  </div>

  {{-- Modal create/edit (igual que tenías) --}}
  <div x-data="{ open: @entangle('modalOpen').live }" x-cloak>
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-[1000]">
      <div class="absolute inset-0 bg-black/50" @click="open=false"></div>

      <div class="relative mx-auto mt-24 w-full max-w-lg rounded-2xl bg-white p-5 shadow-xl"
           @click.stop x-trap.noscroll="open">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold">{{ $editingId ? 'Editar empresa' : 'Nueva empresa' }}</h3>
          <button class="text-slate-500 hover:text-slate-700" @click="open=false">✕</button>
        </div>

        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700">Nombre</label>
            <input type="text" wire:model.defer="name"
                   class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
            @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Tipo</label>
            <select wire:model.defer="type"
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
              <option value="CCU">CCU</option>
              <option value="proveedor">proveedor</option>
            </select>
            @error('type') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>

          <div class="flex items-center gap-2">
            <input id="central" type="checkbox" wire:model.defer="is_central"
                   class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
            <label for="central" class="text-sm text-slate-700">¿Es central?</label>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Descripción</label>
            <textarea rows="3" wire:model.defer="description"
                      class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500"></textarea>
            @error('description') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        <div class="mt-5 flex items-center justify-end gap-2">
          <button type="button" class="btn-secondary" @click="open=false">Cancelar</button>
          <button type="button" class="btn-primary rounded-xl px-4 py-2"
                  wire:click="save" wire:loading.attr="disabled">
            Guardar
          </button>
        </div>
      </div>
    </div>
  </div>

  {{-- Modal: Herramientas por empresa --}}
  <div x-data="{ open: @entangle('toolsOpen').live }" x-cloak wire:key="company-tools-modal-{{ $toolsCompanyId ?? 'x' }}">
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-[1000]">
      <div class="absolute inset-0 bg-black/50" @click="open=false; $wire.closeTools()"></div>

      <div class="relative mx-auto mt-24 w-full max-w-xl rounded-2xl bg-white p-5 shadow-xl"
           @click.stop x-trap.noscroll="open">
        <div class="flex items-center justify-between mb-3">
          <h3 class="text-lg font-semibold">Herramientas de la empresa</h3>
          <button type="button" class="text-slate-500 hover:text-slate-700"
                  @click="open=false; $wire.closeTools()">×</button>
        </div>

        <div class="flex flex-wrap gap-2">
          @foreach($toolsAvailable as $t)
            @php $on = in_array($t['id'], $toolsAssigned, true); @endphp
            <button type="button"
                    wire:key="company-tool-pill-{{ $t['id'] }}"
                    wire:click="toggleCompanyTool({{ $t['id'] }})"
                    wire:loading.attr="disabled"
                    wire:target="toggleCompanyTool"
                    class="px-3 py-1 rounded-xl border transition
                           {{ $on ? 'bg-emerald-600 border-emerald-600 text-white'
                                  : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }}">
              {{ $t['name'] }}
              @if($t['version'])
                <span class="opacity-70 text-xs">v{{ $t['version'] }}</span>
              @endif
              {{ $on ? '✓' : '' }}
            </button>
          @endforeach
        </div>

        <div class="mt-4 text-right">
          <button type="button" class="btn-secondary"
                  @click="open=false; $wire.closeTools()">Cerrar</button>
        </div>
      </div>
    </div>
  </div>
</div>

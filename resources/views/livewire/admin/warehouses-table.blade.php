<div>
  <div class="space-y-3">
    {{-- Controles --}}
    <div class="flex flex-col md:flex-row md:items-center gap-3">
      <div class="flex-1">
        <label class="block text-sm font-medium text-slate-700">Los almacenes hacen referencia a lugares físicos. Tienen 3 estados principales: Habilitado (indica que solo se creó), Pruebas (está en pruebas unitarias o integrales) y Producción (ya pasó a soporte).</label>
        <label class="block text-sm font-medium text-slate-700">Las empresas asociadas hacen referencia a proveedores. Herramientas hace referencia a los distintos softwares o servicios que puede usar un almacén.</label>
      </div>
    </div>
    <div class="flex flex-col md:flex-row md:items-center gap-3">
      <div class="flex-1">
        <input type="text"
               placeholder="Buscar por nombre…"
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
            Nuevo almacén
          </button>
        @endif
      </div>
    </div>

    {{-- Tabla --}}
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead>
          <tr class="text-left text-slate-500">
            <th class="px-3 py-2 cursor-pointer" wire:click="sortBy('name')">
              Nombre
              @if($sortField==='name')
                <span class="opacity-60">{{ $sortDirection==='asc'?'↑':'↓' }}</span>
              @endif
            </th>
            <th class="px-3 py-2">Estado</th>
            <th class="px-3 py-2">Asociadas</th>
            <th class="px-3 py-2">Usuarios</th>
            <th class="px-3 py-2">Herramientas</th>
            <th class="px-3 py-2 text-right">Acciones</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @forelse($rows as $w)
            <tr class="hover:bg-slate-50">
              <td class="px-3 py-2 font-medium text-slate-800">{{ $w->name }}</td>
              <td class="px-3 py-2 font-medium text-slate-800">{{ $w->status }}</td>

              <td class="px-3 py-2">
                @if($w->companies->isEmpty())
                  <span class="text-slate-400">—</span>
                @else
                  <div class="flex flex-wrap gap-1">
                    @foreach($w->companies as $c)
                      <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-700">
                        {{ $c->name }}
                      </span>
                    @endforeach
                  </div>
                @endif
              </td>

              <td class="px-3 py-2">{{ $w->users_count }}</td>

              <td class="px-3 py-2">
                @if($w->tools->isEmpty())
                  <span class="text-slate-400">—</span>
                @else
                  <div class="flex flex-wrap gap-1">
                    @foreach($w->tools as $t)
                      <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-700">
                        {{ $t->name }} @if($t->version)<span class="opacity-70">v{{ $t->version }}</span>@endif
                      </span>
                    @endforeach
                  </div>
                @endif
              </td>

              <td class="px-3 py-2">
                <div class="flex items-center justify-end gap-2">
                  @if(auth()->user()->hasAnyRole(['root','proyectos.interno']))
                    <button class="rounded-xl px-3 py-1.5 text-white"  style="background:linear-gradient(135deg,#176300,#005a0f)"
                            wire:click="openEdit({{ $w->id }})">
                      Editar
                    </button>
                  @endif

                  @role('root')
                    <button
                      wire:click="delete({{ $w->id }})"
                      onclick="confirm('¿Eliminar almacén?') || event.stopImmediatePropagation()"
                      class="rounded-xl px-3 py-1.5 text-white"
                      style="background:linear-gradient(135deg,#f97316,#fb923c)">
                      Eliminar
                    </button>
                  @endrole
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="px-3 py-8 text-center text-slate-500">
                No hay almacenes que coincidan con la búsqueda.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- Paginación --}}
    <div>
      {{ $rows->onEachSide(1)->links() }}
    </div>
  </div>

  {{-- Modal create/edit --}}
  <div x-data="{ open: @entangle('modalOpen').live }" x-cloak>
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-[1000]">
      <div class="absolute inset-0 bg-black/50" @click="open=false"></div>

      <div class="relative mx-auto mt-24 w-full max-w-lg rounded-2xl bg-white p-5 shadow-xl"
           @click.stop x-trap.noscroll="open">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold">{{ $editingId ? 'Editar almacén' : 'Nuevo almacén' }}</h3>
          <button class="text-slate-500 hover:text-slate-700" @click="open=false">×</button>
        </div>

        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700">Nombre</label>
            <input type="text" wire:model.defer="name"
                   class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
            @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Herramientas</label>
            <select multiple
                    wire:model.defer="selectedToolIds"
                    class="mt-1 w-full min-h-28 rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
              @foreach($tools as $t)
                <option value="{{ $t['id'] }}">
                  {{ $t['name'] }} @if($t['version']) (v{{ $t['version'] }}) @endif
                </option>
              @endforeach
            </select>
            @error('selectedToolIds') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            @error('selectedToolIds.*') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            <p class="text-xs text-slate-500 mt-1">Mantén Ctrl/Cmd para seleccionar múltiples.</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Estado</label>
            <select wire:model.defer="status" class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
              <option value="Habilitacion">Habilitación</option>
              <option value="Pruebas">Pruebas</option>
              <option value="Produccion">Producción</option>
            </select>
            @error('status') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700">Empresas asociadas</label>
            <select multiple
                    wire:model.defer="selectedCompanyIds"
                    class="mt-1 w-full min-h-28 rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
              @foreach($companies as $c)
                @if($c['name'] != 'CCU')
                  <option value="{{ $c['id'] }}">{{ $c['name'] }}</option>
                @endif
              @endforeach
            </select>
            @error('selectedCompanyIds') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            @error('selectedCompanyIds.*') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            <p class="text-xs text-slate-500 mt-1">Mantén Ctrl/Cmd para seleccionar múltiples.</p>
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
</div>

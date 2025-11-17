<div class="space-y-4">
  {{-- Filtros --}}
  <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <h1 class="text-2xl font-bold text-[#044c2c]">Contactos de Soporte</h1>

    <div class="flex flex-col md:flex-row gap-3 md:items-center w-full md:w-auto">
      {{-- Herramienta --}}
      <div>
        <select class="py-2 px-3 border rounded-md w-full md:w-auto" wire:model.live="toolId">
          <option value="">Todas las herramientas</option>
          @foreach($tools as $t)
            <option value="{{ $t['id'] }}">{{ $t['name'] }}</option>
          @endforeach
        </select>
      </div>

      {{-- Almacén (NUEVO filtro) --}}
      <div>
        <select class="py-2 px-3 border rounded-md w-full md:w-auto" wire:model.live="warehouseId">
          <option value="">Todos los almacenes</option>
          @foreach($warehouses as $w)
     
            @if($w['name'] !== 'Proyectos')
            <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
            @endif
    
          @endforeach 
        </select>
      </div>

      {{-- Nivel --}}
      <div>
        <select class="py-2 px-3 border rounded-md w-full md:w-auto" wire:model.live="level">
          <option value="">Todos los niveles</option>
          <option value="1">Nivel 1</option>
          <option value="2">Nivel 2</option>
          <option value="3">Nivel 3</option>
          <option value="4">Nivel 4</option>
        </select>
      </div>

      {{-- Búsqueda --}}
      <div class="relative w-full md:w-96">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.5 3a5.5 5.5 0 104.384 8.873l3.121 3.122a1 1 0 001.414-1.414l-3.122-3.121A5.5 5.5 0 008.5 3zM5 8.5a3.5 3.5 0 116.227 2.2.75.75 0 00-.102.102A3.5 3.5 0 015 8.5z" clip-rule="evenodd"/></svg>
        <input type="text" placeholder="Buscar por nombre, cargo, correo, teléfono, descripción"
               class="pl-10 pr-3 py-2 border rounded-md w-full"
               wire:model.live.debounce.300ms="q">
      </div>

      {{-- Crear  --}}
      @if($canManage)
      <button wire:click="openCreate"
              class="bg-[#05b316] hover:bg-green-600 text-white px-4 py-2 rounded-md font-semibold flex items-center gap-2">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z"/></svg>
        Nuevo Contacto
      </button>
      @endif
    </div>
  </div>

  {{-- Grid --}}
  @php
    $PILL = [1=>'bg-emerald-100 text-emerald-700',2=>'bg-amber-100 text-amber-700',3=>'bg-sky-100 text-sky-700',4=>'bg-rose-100 text-rose-700'];
  @endphp

  @if($rows->count() === 0)
    <div class="text-center p-10 border rounded-lg">
      <svg class="mx-auto h-10 w-10 text-gray-300" fill="currentColor" viewBox="0 0 20 20"><path d="M2 3a1 1 0 011-1h6a1 1 0 010 2H6v12h3a1 1 0 010 2H3a1 1 0 01-1-1V3zm9 4a1 1 0 011-1h5a1 1 0 010 2h-5a1 1 0 01-1-1zm1 3a1 1 0 100 2h5a1 1 0 100-2h-5zm-1 4a1 1 0 011-1h5a1 1 0 110 2h-5a1 1 0 01-1-1z"/></svg>
      <p class="mt-3 text-gray-500">No hay resultados</p>
    </div>
  @else
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      @foreach($rows as $row)
        @php $pill = $PILL[(int)$row->level] ?? 'bg-gray-100 text-gray-700'; @endphp
        <div class="border rounded-lg shadow-sm bg-white p-4 flex flex-col">
          <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-2">
              <span class="px-2 py-1 rounded-full text-[11px] bg-gray-100 text-gray-700">
                {{ $row->tool?->name ?? '—' }}
              </span>
              {{-- NUEVO: pill de almacén --}}
              <span class="px-2 py-1 rounded-full text-[11px] bg-slate-100 text-slate-700">
                {{ $row->warehouse?->name ?? 'Sin almacén' }}
              </span>
              <span class="px-2 py-1 rounded-full text-[11px] {{ $pill }}">Nivel {{ $row->level }}</span>
            </div>

            @if($canManage)
              @if(auth()->user()->id == $row->created_by || auth()->user()->hasRole('root'))
              <div class="flex items-center gap-3 text-gray-500">
                <button class="hover:text-[#05b316]" wire:click="edit({{ $row->id }})" title="Editar">
                  <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M15.586 3.586a2 2 0 010 2.828l-8.5 8.5a2 2 0 01-.878.502l-3.036.76a.5.5 0 01-.606-.606l.76-3.036a2 2 0 01.502-.878l8.5-8.5a2 2 0 012.828 0z"/></svg>
                </button>

                @if(auth()->user()->hasRole('root'))
                <button type="button"
                        x-data
                        @click.prevent="if (confirm('¿Eliminar este contacto?')) { $wire.call('delete', {{ $row->id }}) }"
                        class="hover:text-red-600"
                        title="Eliminar">
                  <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 2a1 1 0 00-1 1v1H5.5a.5.5 0 000 1h9a.5.5 0 100-1H12V3a1 1 0 00-1-1H9Zm-3 6a.75.75 0 011.5 0v6a.75.75 0 01-1.5 0V8Zm3.75 0a.75.75 0 011.5 0v6a.75.75 0 01-1.5 0V8Zm4.5 0a.75.75 0 011.5 0v6a.75.75 0 01-1.5 0V8Z" clip-rule="evenodd"/><path d="M4.5 6.5a.5.5 0 01.5-.5h10a.5.5 0 01.5.5V15a2 2 0 01-2 2H7a2 2 0 01-2-2V6.5Z"/></svg>
                </button>
                @endif

              </div>
              @endif
            @endif
          </div>

          <h3 class="font-bold text-lg text-gray-800 mb-0.5">{{ $row->name }}</h3>
          <p class="text-gray-600 mb-3">{{ $row->role_title }}</p>

          <div class="text-sm mb-2 space-y-1">
            <div class="flex items-center gap-2">
              <svg class="h-4 w-4 text-gray-500" viewBox="0 0 20 20" fill="currentColor"><path d="M2.94 6.34A2 2 0 014.828 5H15.17a2 2 0 011.889 1.34L10 10.618 2.94 6.34z"/><path d="M18 8.382v5.118A2.5 2.5 0 0115.5 16h-11A2.5 2.5 0 012 13.5V8.382l7.553 4.416a1 1 0 00.894 0L18 8.382z"/></svg>
              <a class="text-[#044c2c] hover:underline break-all" href="mailto:{{ $row->email }}">{{ $row->email }}</a>
            </div>
            @if($row->phone)
            <div class="flex items-center gap-2">
              <svg class="h-4 w-4 text-gray-500" viewBox="0 0 20 20" fill="currentColor"><path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.987.836l.74 4.44a1 1 0 01-.27.87L5.21 9.78a11.042 11.042 0 005.01 5.01l1.633-1.4a1 1 0 01.87-.27l4.44.74a1 1 0 01.836.987V19a1 1 0 01-1 1h-1.5C7.82 20 0 12.18 0 2.5V1a1 1 0 011-1h1z"/></svg>
              <a class="text-[#044c2c] hover:underline" href="tel:{{ $row->phone }}">{{ $row->phone }}</a>
            </div>
            @endif
          </div>

          @if($row->description)
            <p class="text-gray-700 mb-2">{{ $row->description }}</p>
          @endif

          <div class="mt-auto text-xs text-gray-400">
            {{ $row->created_at?->diffForHumans() }}
            @if($row->creator) · por {{ $row->creator->name }} @endif
          </div>
        </div>
      @endforeach
    </div>

    <div>{{ $rows->links() }}</div>
  @endif

  {{-- Modal Crear/Editar --}}
  @if($canManage)
  <div x-data="{ open:@entangle('modalOpen').live }" x-cloak>
    <template x-teleport="body">
      <div x-show="open" x-transition.opacity class="fixed inset-0 z-[9999] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/40" @click="open=false"></div>

        <div @click.stop class="relative w-full max-w-2xl bg-white rounded-2xl shadow-xl ring-1 ring-black/5 overflow-hidden">
          <div class="flex items-center justify-between px-5 py-3 border-b">
            <h3 class="text-lg font-bold text-[#044c2c]">{{ $editingId ? 'Editar Contacto' : 'Nuevo Contacto' }}</h3>
            <button class="text-gray-500 hover:text-gray-700" wire:click="closeModal" type="button">
  <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
</button>
          </div>

          <div class="p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
              {{-- Herramienta --}}
              <div>
                <label class="font-medium block mb-1">Herramienta</label>
                <select wire:model.defer="tool_id" class="w-full border rounded px-3 h-10">
                  <option value="">— Seleccione —</option>
                  @foreach($tools as $t)
                    <option value="{{ $t['id'] }}">{{ $t['name'] }}</option>
                  @endforeach
                </select>
                @error('tool_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              {{-- Almacén (NUEVO en formulario) --}}
              <div>
                <label class="font-medium block mb-1">Almacén</label>
                <select wire:model.defer="warehouse_id" class="w-full border rounded px-3 h-10">
                  <option value="">— Seleccione —</option>
                  @foreach($warehouses as $w)
                    <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
                  @endforeach
                </select>
                @error('warehouse_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              {{-- Nivel --}}
              <div>
                <label class="font-medium block mb-1">Nivel</label>
                <select wire:model.defer="level_f" class="w-full border rounded px-3 h-10">
                  <option value="">— Seleccione —</option>
                  <option value="1">1</option><option value="2">2</option>
                  <option value="3">3</option><option value="4">4</option>
                </select>
                @error('level_f') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <div>
                <label class="font-medium block mb-1">Nombre</label>
                <input type="text" wire:model.defer="name" class="w-full border rounded px-3 h-10" maxlength="120">
                @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <div>
                <label class="font-medium block mb-1">Cargo</label>
                <input type="text" wire:model.defer="role_title" class="w-full border rounded px-3 h-10" maxlength="120">
                @error('role_title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <div>
                <label class="font-medium block mb-1">Correo</label>
                <input type="email" wire:model.defer="email" class="w-full border rounded px-3 h-10" maxlength="180" placeholder="correo@dominio.com">
                @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <div>
                <label class="font-medium block mb-1">Teléfono</label>
                <input type="tel" wire:model.defer="phone" class="w-full border rounded px-3 h-10" maxlength="40" placeholder="+56912345678">
                @error('phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>

              <div class="md:col-span-2">
                <label class="font-medium block mb-1">Descripción</label>
                <textarea wire:model.defer="description" rows="4" maxlength="2000" class="w-full border rounded px-3 py-2"></textarea>
                @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
              </div>
            </div>
          </div>

          <div class="px-5 py-3 border-t bg-slate-50 flex items-center justify-end gap-2">
            <button type="button"
        class="rounded-lg px-4 py-2 text-slate-700 border border-slate-300 hover:bg-white"
        wire:click="closeModal">
  Cancelar
</button>
            <button class="rounded-lg px-5 py-2.5 text-white font-medium shadow-md hover:shadow-lg"
                    style="background:linear-gradient(135deg,#176300,#005a0f)"
                    wire:click="save" wire:loading.attr="disabled">
              Guardar
            </button>
          </div>
        </div>
      </div>
    </template>
  </div>
  @endif
</div>

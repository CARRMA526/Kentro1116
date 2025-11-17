<div>
  <div class="flex flex-col gap-3 mb-4 md:flex-row md:items-center">
    <div class="w-full md:flex-1">
      <input type="text" placeholder="Buscar…" wire:model.live.debounce.300ms="search"
             class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
    </div>
    <div class="flex flex-wrap items-center gap-2 w-full md:w-auto md:justify-end">
      <select wire:model="perPage"
              class="rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500 w-full sm:w-auto">
        <option value="10">10</option>
        <option value="25">25</option>
        <option value="50">50</option>
      </select>
      <button class="btn-primary rounded-xl px-4 py-2 w-full sm:w-auto text-center" wire:click="openCreate">Nueva herramienta</button>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead>
        <tr class="text-left text-slate-500">
          <th class="px-3 py-2 cursor-pointer" wire:click="sortBy('name')">
            Nombre
            @if($sortField==='name')
              <span class="opacity-60">{{ $sortDirection==='asc'?'▲':'▼' }}</span>
            @endif
          </th>
          <th class="px-3 py-2">Descripción</th>
          <th class="px-3 py-2">Versión</th>
          <th class="px-3 py-2">Activa</th>
          <th class="px-3 py-2 text-right">Acciones</th>
        </tr>
      </thead>
      <tbody class="divide-y">
        @forelse($rows as $row)
          <tr class="hover:bg-slate-50">
            <td class="px-3 py-2 font-medium text-slate-800">{{ $row->name }}</td>
            <td class="px-3 py-2">{{ $row->description ?? '—' }}</td>
            <td class="px-3 py-2">{{ $row->version ?? '—' }}</td>
            <td class="px-3 py-2">{{ $row->is_active ? 'Sí' : 'No' }}</td>
            <td class="px-3 py-2">
              <div class="flex justify-end gap-2">
                <button class="btn-secondary" wire:click="openEdit({{ $row->id }})">Editar</button>
                <button class="btn-danger"
                        wire:click="delete({{ $row->id }})"
                        onclick="confirm('¿Eliminar herramienta?') || event.stopImmediatePropagation()">Eliminar</button>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="3" class="px-3 py-8 text-center text-slate-500">No hay herramientas.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">
    {{ $rows->onEachSide(1)->links() }}
  </div>

  {{-- Modal --}}
  <div x-data="{ open: @entangle('modalOpen').live }" x-cloak>
    <div x-show="open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-2xl p-6 w-full max-w-md" @click.stop>
        <h3 class="text-lg font-semibold mb-4">
          {{ $editingId ? 'Editar herramienta' : 'Nueva herramienta' }}
        </h3>

        <div class="space-y-3">
          <div>
            <label class="block text-sm font-medium text-slate-700">Nombre</label>
            <input type="text" wire:model.defer="name"
                   class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
            @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700">Descripción</label>
            <textarea wire:model.defer="description"
                      class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500"></textarea>
            @error('description') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700">Versión</label>
            <input type="text" wire:model.defer="version"
                   class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
            @error('version') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700">Activa</label>
            <select wire:model.defer="is_active" class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
  <option value="1">Sí</option>
  <option value="0">No</option>
</select>
          </div>
        </div>

        <div class="mt-5 flex justify-end gap-2">
          <button class="btn-secondary" @click="open=false">Cancelar</button>
          <button class="btn-primary px-4 py-2" wire:click="save">Guardar</button>
        </div>
      </div>
    </div>
  </div>
</div>

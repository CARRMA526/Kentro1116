<div>
    <div class="space-y-3">
    {{-- Fila de controles --}}
     <div class="flex flex-col md:flex-row md:items-center gap-3">
      <div class="flex-1">
        <label class="block text-sm font-medium text-slate-700">Permisos para interactuar con las pantallas</label>
        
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
                    Nuevo permiso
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
                            <span class="opacity-60">{{ $sortDirection==='asc'?'▲':'▼' }}</span>
                        @endif
                    </th>
                    <th class="px-3 py-2">Guard</th>
                    <th class="px-3 py-2 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($rows as $p)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2 font-medium text-slate-800">{{ $p->name }}</td>
                        <td class="px-3 py-2">{{ $p->guard_name }}</td>
                        <td class="px-3 py-2">
                            <div class="flex items-center justify-end gap-2">
                                @if(auth()->user()->hasAnyRole(['root','proyectos.interno']))
                                    <button class="rounded-xl px-3 py-1.5 text-white"  style="background:linear-gradient(135deg,#176300,#005a0f)"
                                            wire:click="openEdit({{ $p->id }})">
                                        Editar
                                    </button>
                                @endif

                                @role('root')
                                    <button
                                        wire:click="delete({{ $p->id }})"
                                        onclick="confirm('¿Eliminar permiso?') || event.stopImmediatePropagation()"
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
                        <td colspan="3" class="px-3 py-8 text-center text-slate-500">
                            No hay permisos que coincidan con la búsqueda.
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
<div
    x-data="{ open: @entangle('modalOpen').live }"
    x-cloak
>
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-[1000]">
        <div class="absolute inset-0 bg-black/50" @click="open=false"></div>

        <div class="relative mx-auto mt-24 w-full max-w-md rounded-2xl bg-white p-5 shadow-xl"
             @click.stop
             x-trap.noscroll="open"
        >
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">
                    {{ $editingId ? 'Editar permiso' : 'Nuevo permiso' }}
                </h3>
                <button class="text-slate-500 hover:text-slate-700" @click="open=false">✕</button>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nombre</label>
                    <input type="text" wire:model.defer="name"
                           class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                    @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Si manejas multi-guard, habilita esto:
                <div>
                    <label class="block text-sm font-medium text-slate-700">Guard</label>
                    <input type="text" wire:model.defer="guard_name"
                           class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                </div>
                --}}
            </div>

            <div class="mt-5 flex items-center justify-end gap-2">
                <button type="button" class="btn-secondary" @click="open=false">Cancelar</button>
                <button type="button" class="btn-primary rounded-xl px-4 py-2"
                        wire:click="save"
                        wire:loading.attr="disabled">
                    Guardar
                </button>
            </div>
        </div>
    </div>
</div>
</div>

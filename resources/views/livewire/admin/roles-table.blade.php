<div class="space-y-4">
    {{-- Controles --}}
    <div class="flex flex-col md:flex-row md:items-center gap-3">
        <div class="flex-1">
            <label class="block text-sm font-medium text-slate-700">Los roles se asignan a los usuarios y contienen los permisos necesarios para las pantallas.</label>
        </div>
    </div>
    <div class="flex flex-col md:flex-row md:items-center gap-3">
        <div class="flex-1">
            <input type="text"
                   placeholder="Buscar rol…"
                   class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500"
                   wire:model.live.debounce.300ms="search">
        </div>

        <div class="flex flex-wrap items-center gap-2 w-full md:w-auto md:justify-end">
            <select wire:model="perPage"
                    class="w-full sm:w-auto rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                <option value="10">10 por página</option>
                <option value="25">25 por página</option>
                <option value="50">50 por página</option>
            </select>

            @if(auth()->user()->hasAnyRole(['root','proyectos.interno']))
                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    <input type="text" wire:model.defer="newRole"
                           placeholder="Nuevo rol…"
                           class="w-full sm:w-auto rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                    <button wire:click="createRole"
                            class="btn-primary rounded-xl px-4 py-2 w-full sm:w-auto text-center">Crear</button>
                </div>
            @endif
        </div>
    </div>

    {{-- Tabla --}}
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
            <tr class="text-left text-slate-500">
                <th class="px-3 py-2 cursor-pointer" wire:click="sortBy('name')">
                    Rol
                    @if($sortField==='name')
                        <span class="opacity-60">{{ $sortDirection==='asc'?'↑':'↓' }}</span>
                    @endif
                </th>
                <th class="px-3 py-2"># Permisos</th>
                <th class="px-3 py-2">Actualizado</th>
                <th class="px-3 py-2 text-right">Acciones</th>
            </tr>
            </thead>
            <tbody class="divide-y">
            @forelse($rows as $role)
                <tr class="hover:bg-slate-50">
                    <td class="px-3 py-2 font-medium text-slate-800">
                        @if($editingRoleId === $role->id)
                            <div class="flex items-center gap-2">
                                <input type="text" wire:model.defer="editingRoleName"
                                       class="rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                                <button class="btn-primary rounded-lg px-3 py-1" wire:click="saveEdit">Guardar</button>
                                <button class="rounded-lg px-3 py-1 border" wire:click="cancelEdit">Cancelar</button>
                            </div>
                        @else
                            {{ $role->name }}
                            @if(auth()->user()->hasAnyRole(['root','proyectos.interno']) && $role->name!=='root')
                                <button class="ml-2 text-slate-500 hover:text-slate-700"
                                        wire:click="startEdit({{ $role->id }})"
                                        title="Renombrar">✎</button>
                            @endif
                        @endif
                    </td>

                    <td class="px-3 py-2">{{ $role->permissions_count ?? 0 }}</td>
                    <td class="px-3 py-2">{{ optional($role->updated_at)->diffForHumans() ?? '—' }}</td>

                    <td class="px-3 py-2">
                        <div class="flex items-center justify-end gap-2">
                            @if(auth()->user()->hasAnyRole(['root','proyectos.interno']))
                                <button class="rounded-xl px-3 py-1.5 text-white"  style="background:linear-gradient(135deg,#176300,#005a0f)"
                                        wire:click="openPerms({{ $role->id }})">
                                    Permisos
                                </button>
                            @endif

                           @role('root')
                            @if($role->name !== 'root')
                                <button
                                    wire:click="delete({{ $role->id }})"
                                    onclick="confirm('¿Eliminar rol?') || event.stopImmediatePropagation()"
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
                    <td colspan="4" class="px-3 py-8 text-center text-slate-500">
                        No hay roles que coincidan con la búsqueda.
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

    {{-- ===== Modal de permisos ===== --}}
    <div x-data="{ open: @entangle('permsOpen').live }" wire:key="perms-modal-{{ $permsRoleId ?? 'x' }}">
        {{-- Lo movemos al <body> para evitar stacking-contexts del layout --}}
        <template x-teleport="body">
            <div x-show="open" x-transition.opacity x-cloak
                 class="fixed inset-0 z-[12000] flex items-start justify-center">

                {{-- Overlay --}}
                <div class="absolute inset-0 bg-black/50" @click="open=false; $wire.closePerms()"></div>

                {{-- Card --}}
                <div class="relative mt-20 w-[min(100%-2rem,64rem)] bg-white rounded-2xl shadow-xl overflow-hidden"
                     @click.stop x-trap.noscroll="open">
                    {{-- Header sticky --}}
                    <div class="sticky top-0 z-10 bg-white border-b px-5 py-3 flex items-center justify-between">
                        <h3 class="text-lg font-semibold">Permisos del rol</h3>
                        <button class="text-slate-500 hover:text-slate-700"
                                @click="open=false; $wire.closePerms()">×</button>
                    </div>

                    {{-- Contenido con scroll propio --}}
                    <div class="p-5 overflow-y-auto max-h-[60vh] pr-4">
                        <div class="flex flex-wrap gap-2">
                            @foreach($permsAvailable as $p)
                                @php $on = in_array($p, $permsAssigned, true); @endphp
                                <button
                                    type="button"
                                    wire:key="perm-pill-{{ md5($p) }}"
                                    wire:click="togglePermission(@js($p))"
                                    wire:loading.attr="disabled"
                                    wire:target="togglePermission"
                                    class="px-3 py-1 rounded-xl border transition
                                           {{ $on ? 'bg-emerald-600 text-white border-emerald-600'
                                                  : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                                    {{ $p }} {{ $on ? '✓' : '' }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Footer sticky --}}
                    <div class="sticky bottom-0 z-10 bg-white border-t px-5 py-3 text-right">
                        <button class="btn-secondary" @click="open=false; $wire.closePerms()">Cerrar</button>
                    </div>
                </div>
            </div>
        </template>
    </div>

</div>

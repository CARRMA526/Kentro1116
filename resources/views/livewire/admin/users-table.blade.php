{{-- ÚNICO ROOT --}}
<div>
    <div class="space-y-3">
        {{-- Filtros / Controles --}}
        <div class="flex flex-col md:flex-row md:items-center gap-3">
            <div class="flex-1">
                <label class="block text-sm font-medium text-slate-700">Los usuarios deben crearse desde el registro. Luego puedes activarlos o desactivarlos desde la columna Activo.</label>
                <label class="block text-sm font-medium text-slate-700">Los roles permiten acciones y acceso a herramientas (algunos roles acceden a todas por defecto).</label>
            </div>
        </div>
        <div class="flex flex-col md:flex-row md:items-center gap-3">
            <div class="flex-1">
                <input
                    type="text"
                    class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500"
                    placeholder="Buscar por nombre o correo…"
                    wire:model.live.debounce.300ms="search"
                />
            </div>

            {{-- NUEVO: filtro por almacén --}}
            <div class="w-full md:w-auto">
                <select
                    wire:model.live="warehouseId"
                    class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500 min-w-[220px]"
                >
                    <option value="">Todos los almacenes</option>
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}">{{ $w->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full md:w-auto">
                <select wire:model="perPage"
                        class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                    <option value="10">10 por página</option>
                    <option value="25">25 por página</option>
                    <option value="50">50 por página</option>
                    <option value="100">100 por página</option>
                </select>
            </div>
        </div>

        {{-- Tabla --}}
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-slate-500">
                        <th class="px-3 py-2 cursor-pointer" wire:click="sortBy('users.name')">
                            Nombre
                            @if($sortField==='users.name')
                                <span class="opacity-60">{{ $sortDirection==='asc'?'↑':'↓' }}</span>
                            @endif
                        </th>
                        <th class="px-3 py-2 cursor-pointer" wire:click="sortBy('users.email')">
                            Correo
                            @if($sortField==='users.email')
                                <span class="opacity-60">{{ $sortDirection==='asc'?'↑':'↓' }}</span>
                            @endif
                        </th>
                        <th class="px-3 py-2">Empresa</th>
                        <th class="px-3 py-2">Almacén</th>
                        <th class="px-3 py-2">Activo</th>
                        <th class="px-3 py-2">Última actividad</th>
                        <th class="px-3 py-2 text-right">Acciones</th>
                    </tr>
                </thead>

                <tbody class="divide-y">
                    @forelse($rows as $u)
                        @if($u->id !== 1)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2 font-medium text-slate-800">{{ $u->name }}</td>
                            <td class="px-3 py-2">{{ $u->email }}</td>
                            <td class="px-3 py-2">{{ $u->company->name ?? '—' }}</td>
                            <td class="px-3 py-2">
                                @if(auth()->user()->hasAnyRole(['root']))
                                    <select
                                        class="rounded-lg border-slate-300 focus:border-primary-500 focus:ring-primary-500 min-w-[200px]"
                                        wire:change="setUserWarehouse({{ $u->id }}, $event.target.value)"
                                    >
                                        <option value="">— Sin almacén —</option>
                                        @if($u->company_id === 1)
                                            @foreach($warehouses as $w)
                                                <option value="{{ $w->id }}" @selected($u->warehouse_id === $w->id)>{{ $w->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                @else
                                    {{ $u->warehouse->name ?? '—' }}
                                @endif
                            </td>

                            <td class="px-3 py-2">
                                @if(auth()->user()->hasAnyRole(['root']))
                                    <button wire:click="toggleActive({{ $u->id }})"
                                            class="inline-flex items-center rounded-lg px-2 py-1 text-xs
                                                   {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $u->is_active ? 'Sí' : 'No' }}
                                    </button>
                                @else
                                    <span class="px-2 py-1 rounded-lg text-xs
                                          {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $u->is_active ? 'Sí' : 'No' }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-3 py-2">
                                @php $h = app(\App\Livewire\Admin\UsersTable::class)->formatLastActivity($u->last_activity); @endphp
                                {{ $h ?? '—' }}
                            </td>

                            {{-- UN SOLO <td> PARA ACCIONES --}}
                            <td class="px-3 py-2 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" class="rounded-xl px-3 py-1.5 text-white"  style="background:linear-gradient(135deg,#176300,#005a0f)"
                                            wire:click.prevent="openRoles({{ $u->id }})">
                                        Roles
                                    </button>
                                    @if($u->company_id === 1)
                                    <button type="button" class="rounded-xl px-3 py-1.5 text-white"  style="background:linear-gradient(135deg,#2563eb,#3b82f6)"
                                            wire:click.prevent="openTools({{ $u->id }})">
                                        Herramientas
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-8 text-center text-slate-500">
                                No hay usuarios que coincidan con la búsqueda.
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

    {{-- Modal: Roles del usuario --}}
    <div
        x-data="{ open: @entangle('rolesOpen').live }"
        wire:key="roles-modal-{{ $rolesUserId ?? 'x' }}"
    >
        <div
            x-show="open"
            x-transition.opacity
            class="fixed inset-0 z-[1000]"
            x-cloak
            @keydown.escape.window="open = false; $wire.closeRoles()"
        >
            <div class="absolute inset-0 bg-black/50"
                 @click="open=false; $wire.closeRoles()"></div>

            <div
                class="relative mx-auto mt-24 w-full max-w-xl rounded-2xl bg-white p-5 shadow-xl"
                @click.stop
                x-trap.noscroll="open"
            >
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-lg font-semibold">Roles del usuario</h3>
                    <button type="button" class="text-slate-500 hover:text-slate-700"
                            @click="open=false; $wire.closeRoles()">×</button>
                </div>

                <div class="flex flex-wrap gap-2" wire:key="roles-list-{{ $rolesUserId }}">
                    @foreach($rolesAvailable as $r)
                        @php $on = in_array($r, $rolesAssigned, true); @endphp
                        @if($r !== 'root')
                        <button
                            type="button"
                            wire:key="role-pill-{{ md5($r) }}"
                            wire:click="toggleUserRole(@js($r))"
                            wire:loading.attr="disabled"
                            wire:target="toggleUserRole"
                            class="px-3 py-1 rounded-xl border transition
                                   {{ $on ? 'bg-emerald-600 border-emerald-600 text-white'
                                          : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }}"
                        >
                            {{ $r }} {{ $on ? '✓' : '' }}
                        </button>
                        @endif

                    @endforeach
                </div>

                <div class="mt-4 text-right">
                    <button type="button" class="btn-secondary"
                            @click="open=false; $wire.closeRoles()">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: Herramientas del usuario --}}
    <div x-data="{ open: @entangle('toolsOpen').live }"
         wire:key="tools-modal-{{ $toolsUserId ?? 'x' }}">
      <div x-show="open" x-transition.opacity class="fixed inset-0 z-[1000]" x-cloak
           @keydown.escape.window="open=false; $wire.closeTools()">

        <div class="absolute inset-0 bg-black/50" @click="open=false; $wire.closeTools()"></div>

        <div class="relative mx-auto mt-24 w-full max-w-xl rounded-2xl bg-white p-5 shadow-xl"
             @click.stop x-trap.noscroll="open">

          <div class="flex items-center justify-between mb-3">
            <h3 class="text-lg font-semibold">Herramientas del usuario</h3>
            <button type="button" class="text-slate-500 hover:text-slate-700"
                    @click="open=false; $wire.closeTools()">×</button>
          </div>

          <div class="flex flex-wrap gap-2" wire:key="tools-list-{{ $toolsUserId }}">
            @foreach($toolsAvailable as $t)
              @php $on = in_array($t['id'], $toolsAssigned, true); @endphp
              <button type="button"
                      wire:key="tool-pill-{{ $t['id'] }}"
                      wire:click="toggleUserTool({{ $t['id'] }})"
                      wire:loading.attr="disabled"
                      wire:target="toggleUserTool"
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

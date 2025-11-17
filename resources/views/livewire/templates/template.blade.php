<div class="p-4 md:p-6">
  @php
    $statusBadges = [
      'draft' => 'bg-amber-100 text-amber-700',
      'active' => 'bg-emerald-100 text-emerald-700',
    ];
  @endphp
  {{-- Filtros --}}
  <div class="bg-white rounded-xl border border-slate-200 shadow p-4 mb-4">
    <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
      <div class="md:col-span-2">
        <input type="text" wire:model.live.debounce.400ms="search"
               class="w-full rounded-lg border-slate-300" placeholder="Buscar por nombre, código o descripción">
      </div>
      <div>
        <select wire:model.live="status" class="w-full rounded-lg border-slate-300">
          <option value="">Estado</option>
          @foreach($statusOptions as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <select wire:model.live="warehouseId" class="w-full rounded-lg border-slate-300">
          <option value="">Almacén</option>
          @foreach($warehouses as $w)
            
            <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
            
          @endforeach
        </select>
      </div>
      <div>
        <input type="number" min="1" wire:model.live="version"
               class="w-full rounded-lg border-slate-300" placeholder="Versión">
      </div>
      <div class="flex items-center justify-end">
        <button type="button" wire:click="openCreate"
                class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700">
          Nuevo Template
        </button>
      </div>
    </div>
  </div>

  {{-- Grid de tarjetas --}}
  <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
    @forelse($items as $t)
      <div class="bg-white rounded-xl border border-slate-200 shadow p-4 flex flex-col gap-3">
        <div class="flex items-start justify-between gap-3">
          <div>
            <div class="text-sm text-slate-500">Código: <span class="font-mono">{{ $t->code }}</span></div>
            <h2 class="text-lg font-semibold text-slate-800">{{ $t->name }}</h2>
            <div class="text-xs text-slate-500">
              Almacén: <span class="font-medium">{{ optional($t->warehouse)->name }}</span>
              · Versión: <span class="font-medium">{{ $t->version }}</span>
            </div>
          </div>
          <span class="text-xs px-2 py-1 rounded-full {{ $statusBadges[$t->status] ?? 'bg-slate-100 text-slate-700' }}">
            {{ $statusOptions[$t->status] ?? ucfirst($t->status) }}
          </span>
        </div>

        @if($t->description)
          <p class="text-sm text-slate-600 line-clamp-2">{{ $t->description }}</p>
        @endif

        {{-- Progreso del Template --}}
        <div>
          <div class="flex justify-between text-xs text-slate-600">
            <span>Template</span>
            <span>{{ number_format($t->completeness_percentage, 0) }}%</span>
          </div>
          <div class="h-2 rounded bg-slate-100 overflow-hidden">
            <div class="h-2 bg-emerald-500" style="width: {{ max(0,min(100, (float)$t->completeness_percentage)) }}%"></div>
          </div>
        </div>

        {{-- Progreso promedio de Instancias --}}
        <div>
          <div class="flex justify-between text-xs text-slate-600">
            <span>Módulos ({{ (int) ($t->modules_count ?? 0) }})</span>
            <span>{{ number_format(max(0,(float)$t->instances_avg_pct), 0) }}%</span>
          </div>
          <div class="h-2 rounded bg-slate-100 overflow-hidden">
            <div class="h-2 bg-sky-500" style="width: {{ max(0,min(100, (float)$t->instances_avg_pct)) }}%"></div>
          </div>
        </div>

        <div class="flex items-center justify-between text-xs text-slate-500">
          <span>Creado: {{ optional($t->created_at)->format('Y-m-d') }}</span>
          <span>Por: {{ optional($t->creator)->name }}</span>
        </div>

        <div class="flex items-center gap-2 pt-1">
          <button wire:click="openEdit({{ $t->id }})"
                  class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm">
            Editar
          </button>
          <button wire:click="openClone({{ $t->id }})"
                  class="px-3 py-1.5 rounded-lg border border-sky-300 hover:bg-sky-50 text-sky-700 text-sm">
            Copiar
          </button>
          @if($t->warehouse->name != 'Proyectos')
          @role('root|proyectos_ti')
          <button wire:click="confirmDelete({{ $t->id }})"
                  class="px-3 py-1.5 rounded-lg border border-rose-300 hover:bg-rose-50 text-rose-700 text-sm">
            Eliminar
          </button>
          @endrole
          @endif
        </div>
      </div>
    @empty
      <div class="md:col-span-2 xl:col-span-3">
        <div class="bg-white rounded-xl border border-slate-200 shadow p-6 text-slate-600">
          Sin resultados.
        </div>
      </div>
    @endforelse
  </div>

  <div class="mt-4">
    {{ $items->links() }}
  </div>

  {{-- Modal Crear --}}
  <x-dialog-modal wire:model="showCreate" maxWidth="2xl">
    <x-slot name="title">Nuevo Template</x-slot>
    <x-slot name="content">
      <form wire:submit.prevent="save" id="template-create-form" class="space-y-4 text-slate-700">
        @include('templates.partials.form-fields')
      </form>
    </x-slot>
    <x-slot name="footer">
      <x-secondary-button wire:click="$set('showCreate', false)">Cancelar</x-secondary-button>
      <x-button class="ml-2" form="template-create-form">Guardar</x-button>
    </x-slot>
  </x-dialog-modal>

  {{-- Modal Editar --}}
  <x-dialog-modal wire:model="showEdit" maxWidth="2xl">
    <x-slot name="title">Editar Template</x-slot>
    <x-slot name="content">
      <form wire:submit.prevent="update" id="template-edit-form" class="space-y-4 text-slate-700">
        @include('templates.partials.form-fields')
      </form>
    </x-slot>
    <x-slot name="footer">
      <x-secondary-button wire:click="$set('showEdit', false)">Cerrar</x-secondary-button>
      <x-button class="ml-2" form="template-edit-form">Actualizar</x-button>
    </x-slot>
  </x-dialog-modal>

  {{-- Modal Clonar --}}
  <x-dialog-modal wire:model="showClone" maxWidth="lg">
    <x-slot name="title">Copiar Template a Almacén</x-slot>
    <x-slot name="content">
      <div class="space-y-4 text-slate-700">
        <div>
          <label class="text-sm text-slate-600">Almacén destino</label>
          <select wire:model="cloneWarehouseId" class="w-full rounded-lg border-slate-300">
            <option value="">Seleccione…</option>
            @foreach($warehouses as $w)
              @if($w['name'] != 'Proyectos')
                <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
              @endif
            @endforeach
          </select>
          @error('cloneWarehouseId') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
          <label class="text-sm text-slate-600">Nombre del nuevo template</label>
          <input type="text" wire:model.defer="cloneName" class="w-full rounded-lg border-slate-300">
          @error('cloneName') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
        </div>
        <p class="text-xs text-slate-500">La copia generará un <code>code</code> único automáticamente.</p>
      </div>
      <div
        x-data="{
          frames: ['Copiando.', 'Copiando..', 'Copiando...', 'Copiando....', 'Copiando.....'],
          index: 0,
          running: false,
          init() {
            this.$watch('$wire.isCloning', value => {
              this.running = value;
              if (value) {
                this.animate();
              }
            });
          },
          animate() {
            if (!this.running) {
              this.index = 0;
              return;
            }
            this.index = (this.index + 1) % this.frames.length;
            setTimeout(() => this.animate(), 250);
          }
        }"
        x-cloak
        x-show="$wire.isCloning"
        class="mt-4 flex items-center gap-2 text-sm font-semibold text-emerald-600">
        <svg class="w-4 h-4 animate-spin text-emerald-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
        <span x-text="frames[index]"></span>
      </div>
    </x-slot>
    <x-slot name="footer">
      <x-secondary-button wire:click="$set('showClone', false)">Cancelar</x-secondary-button>
      <button class="ml-2 px-4 py-2 bg-emerald-600 text-white rounded"
        type="button"
        wire:click="doClone"
        wire:loading.attr="disabled"
        wire:target="doClone">
  <span wire:loading.remove wire:target="doClone">Copiar</span>
  <span wire:loading wire:target="doClone">Procesando…</span>
</button>
    </x-slot>
  </x-dialog-modal>

  {{-- Modal Eliminar --}}
  <x-confirmation-modal wire:model="showDelete">
    <x-slot name="title">Eliminar Template</x-slot>
    <x-slot name="content">Esta acción no se puede deshacer.</x-slot>
    <x-slot name="footer">
      <x-secondary-button wire:click="$set('showDelete', false)">Cancelar</x-secondary-button>
      <x-danger-button class="ml-2" wire:click="delete">Eliminar</x-danger-button>
    </x-slot>
  </x-confirmation-modal>
</div>

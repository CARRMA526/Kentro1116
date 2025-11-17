<div class="flex h-full flex-col gap-5">
  {{-- Panel del ticket --}}
  <section class="rounded-md border-2 border-slate-600 bg-slate-100 px-4 py-4 shadow-sm">
    <header class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-slate-500 pb-3">
      <div class="flex-1">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">
          @if($isCreating)
            Nuevo caso
          @elseif($ticket)
            Ticket: <span class="text-slate-800">{{ $ticket->code }}</span>
          @endif
        </p>
        <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-slate-700">
          Fecha creación:
          @if($isCreating)
            {{ now()->format('d/m/Y H:i') }}
          @elseif($ticket)
            {{ optional($ticket->created_at)->format('d/m/Y H:i') }}
          @else
            N/D
          @endif
          <span class="ml-4">
            Creador:
            @if($isCreating)
              {{ auth()->user()?->name ?? 'N/D' }}
            @elseif($ticket)
              {{ $ticket->creator?->name ?? 'N/D' }}
            @else
              N/D
            @endif
          </span>
        </p>
      </div>

      @php
        $selectedWarehouse = $warehouses instanceof \Illuminate\Support\Collection
          ? $warehouses->firstWhere('id', $warehouse_id)
          : null;
      @endphp
      <div class="flex flex-col items-end gap-2 min-w-[220px]">
        <dl class="rounded-sm border-2 border-slate-600 bg-white px-3 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-700 shadow-inner space-y-1 w-full">
          <div class="flex justify-between gap-3">
            <dt class="text-[10px] text-slate-500">Almacén</dt>
            <dd>{{ $ticket?->warehouse?->name ?? ($selectedWarehouse->name ?? 'N/D') }}</dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-[10px] text-slate-500">Prioridad</dt>
            <dd>{{ $priority }}</dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="text-[10px] text-slate-500">Estado</dt>
            <dd>{{ $ticket?->status?->name ?? $statuses->firstWhere('id', $status_id)?->name ?? 'N/D' }}</dd>
          </div>
        </dl>

        @if($ticket || $isCreating)
          <button type="button"
                  wire:click="toggleForm"
                  class="inline-flex items-center gap-2 rounded-sm border-2 border-slate-600 bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-slate-600 shadow-inner hover:bg-slate-200 transition">
            <span>{{ $formCollapsed ? 'Mostrar formulario' : 'Ocultar formulario' }}</span>
            <span class="text-xs">{{ $formCollapsed ? '▼' : '▲' }}</span>
          </button>
        @endif
      </div>
    </header>

    @if(!$isCreating && !$ticket)
      <div class="mt-6 rounded-md border-2 border-dashed border-slate-400 bg-white px-4 py-16 text-center text-sm font-semibold uppercase tracking-wide text-slate-500">
        Selecciona un caso del listado o utiliza <span class="text-emerald-600">“Crear Caso”</span> para capturar uno nuevo.
      </div>
    @else
      @if(!$formCollapsed)
      <div class="mt-4 space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-3">
          <div class="relative">
            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Almacén</label>
            <select class="w-full appearance-none rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 pr-8 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    wire:model.defer="warehouse_id"
                    @disabled(!$canManage)>
            <option value="">Selecciona...</option>
            @foreach($warehouses as $w)
              <option value="{{ $w->id }}">{{ $w->name }}</option>
            @endforeach
          </select>
          <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-[10px] text-slate-600">▼</span>
          @error('warehouse_id')
            <div class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</div>
          @enderror
        </div>

        <div class="relative">
          <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Herramienta</label>
          <select class="w-full appearance-none rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 pr-8 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500"
                  wire:model.defer="tool_id"
                  @disabled(!$canManage)>
            <option value="">Sin asignar</option>
            @foreach($tools as $t)
              <option value="{{ $t->id }}">{{ $t->name }}</option>
            @endforeach
          </select>
          <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-[10px] text-slate-600">▼</span>
          @error('tool_id')
            <div class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</div>
          @enderror
        </div>

        <div class="relative">
          <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Prioridad</label>
          <select class="w-full appearance-none rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 pr-8 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500"
                  wire:model.defer="priority"
                  @disabled(!$canManage)>
            @foreach(['Baja','Media','Alta','Crítica'] as $p)
              <option value="{{ $p }}">{{ $p }}</option>
            @endforeach
          </select>
          <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-[10px] text-slate-600">▼</span>
          @error('priority')
            <div class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</div>
          @enderror
        </div>

        @unless($isCreating)
        <div class="relative">
          <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Estado</label>
          <select class="w-full appearance-none rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 pr-8 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500"
                  wire:model.defer="status_id"
                  @disabled(!$canManage)>
            <option value="">Sin estado</option>
            @foreach($statuses as $status)
              <option value="{{ $status->id }}">{{ $status->name }}</option>
            @endforeach
          </select>
          <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-[10px] text-slate-600">▼</span>
          @error('status_id')
            <div class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</div>
          @enderror
        </div>
        @endunless


        <div>
          <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">ETA</label>
          <input type="date"
                 class="w-full rounded-sm border-2 border-slate-600 bg-white px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500"
                 wire:model.defer="eta"
                 @disabled(!$canManage)>
          @error('eta')
            <div class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</div>
          @enderror
        </div>
      </div>

      <div>
        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Título</label>
        <input type="text"
               class="w-full rounded-sm border-2 border-slate-600 bg-white px-3 py-2 text-sm text-slate-800 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500"
               wire:model.defer="title"
               @disabled(!$canManage)>
        @error('title')
          <div class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</div>
        @enderror
      </div>

      <div>
        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Descripción</label>
        <textarea rows="3"
                  class="w-full rounded-sm border-2 border-slate-600 bg-white px-3 py-2 text-sm leading-relaxed text-slate-800 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500"
                  wire:model.defer="description"
                  @disabled(!$canManage)></textarea>
        @error('description')
          <div class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</div>
        @enderror
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-600">Número Ticket</label>
          <input type="text"
                 class="w-full rounded-sm border-2 border-slate-600 bg-white px-3 py-2 text-sm text-slate-800 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500"
                 wire:model.defer="external_ticket"
                 @disabled(!$canManage)>
          @error('external_ticket')
            <div class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</div>
          @enderror
        </div>

      </div>

        @if($canManage)
          <div class="flex justify-end">
            <button class="inline-flex items-center justify-center rounded-sm border-2 border-emerald-700 bg-emerald-600 px-6 py-1.5 text-sm font-semibold uppercase tracking-wide text-white transition hover:bg-emerald-700 hover:border-emerald-800"
                    wire:click="saveTicket"
                    wire:loading.attr="disabled">
              Guardar
            </button>
          </div>
        @endif
      </div>
      @else
        <div class="mt-6 rounded-md border-2 border-dashed border-slate-400 bg-white px-4 py-6 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
          Formulario oculto. Pulsa “Mostrar formulario” para editar los datos del ticket.
        </div>
      @endif
    @endif
  </section>

  {{-- Historial --}}
  <section class="flex flex-col rounded-md border-2 border-slate-600 bg-white px-4 py-4 shadow-sm flex-1 min-h-[700px]">
    <h3 class="text-lg font-semibold uppercase tracking-wide text-slate-800">Historial</h3>

    @if($isCreating)
      <div class="mt-4 rounded-sm border-2 border-dashed border-slate-400 bg-slate-50 px-4 py-6 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
        Guarda el caso para comenzar a registrar interacciones.
      </div>
    @elseif(!$ticket)
      <div class="mt-4 rounded-sm border-2 border-dashed border-slate-400 bg-slate-50 px-4 py-6 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
        Selecciona un caso para ver su historial.
      </div>
    @else
      <div class="mt-3 space-y-3 flex-1 overflow-y-auto pr-1">
        @forelse($interactions as $it)
          <article class="rounded-sm border-2 border-slate-500 bg-slate-50 px-3 py-3 shadow-inner">
            <header class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold uppercase tracking-wide text-slate-600">
              <span>{{ optional($it->interacted_at ?? $it->created_at)->format('d/m/Y H:i') }}</span>
              <span>Usuario: {{ $it->user?->name ?? 'N/D' }}</span>
            </header>

            <div class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $it->body }}</div>

            @if($it->files->count())
              <div class="mt-3 flex flex-wrap gap-2">
                @foreach($it->files as $f)
                  <a href="{{ \Illuminate\Support\Facades\Storage::disk($f->disk ?? 'public')->url($f->path) }}"
                     target="_blank"
                     class="inline-flex items-center justify-center rounded-sm border-2 border-slate-500 bg-sky-700 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-white hover:bg-sky-800">
                    {{ $f->original_name }}
                  </a>
                @endforeach
              </div>
            @endif

            @if($canManage)
              <div class="mt-3 flex justify-end">
                <button class="inline-flex items-center justify-center rounded-sm border-2 border-rose-700 bg-rose-100 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-rose-700 transition hover:bg-rose-200"
                        wire:click="deleteInteraction({{ $it->id }})">
                  Eliminar
                </button>
              </div>
            @endif
          </article>
        @empty
          <div class="rounded-sm border-2 border-dashed border-slate-400 bg-slate-50 px-4 py-6 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
            Sin interacciones todavía.
          </div>
        @endforelse
      </div>

      @if($canManage)
        <div class="mt-5 rounded-md border-2 border-slate-500 bg-slate-50 px-3 py-3 shadow-inner">
          <label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-600">
            Insertar una nueva interacción al historial
          </label>
          <textarea rows="4"
                    class="mt-2 w-full rounded-sm border-2 border-slate-600 bg-white px-3 py-2 text-sm text-slate-800 shadow-inner focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    wire:model.defer="new_body"></textarea>
          @error('new_body')
            <div class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</div>
          @enderror

          <div class="mt-3 flex flex-wrap items-center gap-3">
            <label class="inline-flex items-center justify-center rounded-sm border-2 border-slate-600 bg-slate-200 px-4 py-1 text-xs font-semibold uppercase tracking-wide text-slate-700 shadow cursor-pointer hover:bg-slate-300">
              Adjuntar archivos
              <input type="file" multiple wire:model="new_files" class="sr-only">
            </label>

            <div class="text-xs text-slate-600" wire:loading wire:target="new_files">Subiendo archivos...</div>

            <button class="ml-auto inline-flex items-center justify-center rounded-sm border-2 border-emerald-700 bg-emerald-600 px-5 py-1.5 text-sm font-semibold uppercase tracking-wide text-white transition hover:bg-emerald-700 hover:border-emerald-800"
                    wire:click="addInteraction"
                    wire:loading.attr="disabled">
              Guardar
            </button>
          </div>

          @error('new_files')
            <div class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</div>
          @enderror
          @error('new_files.*')
            <div class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</div>
          @enderror
        </div>
      @endif
    @endif
  </section>
</div>

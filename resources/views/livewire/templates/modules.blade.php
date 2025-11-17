<div class="p-4 md:p-6">
  {{-- Filtros --}}
  <div class="bg-white rounded-xl border border-slate-200 shadow p-4 mb-4">
    <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
      <div class="md:col-span-2">
        <select wire:model.live="warehouseId" class="w-full rounded-lg border-slate-300">
          <option value="">Seleccione almacén</option>
          @foreach($warehouses as $w)
            <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
          @endforeach
        </select>
        @error('warehouseId') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
      </div>

      <div class="md:col-span-2">
        <input type="text" wire:model.live.debounce.400ms="search"
               class="w-full rounded-lg border-slate-300" placeholder="Buscar por código o nombre">
      </div>

      <div>
        <select wire:model.live="status" class="w-full rounded-lg border-slate-300">
          <option value="">Estado</option>
          <option value="Apagado">Apagado</option>
          <option value="Prendido">Prendido</option>
          <option value="Modificado">Modificado</option>
          <option value="No instalado">No instalado</option>
        </select>
      </div>

      <div class="flex items-center justify-end">
        <button type="button" wire:click="openCreate"
                class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700"
                @disabled(!($warehouseId && $templateId))>
          Nuevo Módulo
        </button>
      </div>
    </div>

    @if($warehouseId && !$templateId)
      <div class="mt-3 text-rose-700 bg-rose-50 border border-rose-200 rounded-lg p-3 text-sm">
        No se tiene ningún template para este almacén. Cree el Template primero desde la sección “Template”.
      </div>
    @endif

    @if($template)
      @php
        $templateStatusLabels = [
          'draft' => 'En progreso',
          'active' => 'Completado',
        ];
      @endphp
      <div class="mt-4 border border-slate-200 rounded-xl bg-slate-50/60 p-4 text-sm text-slate-700">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
          <div>
            <p class="text-xs uppercase tracking-wide text-slate-500">Código</p>
            <p class="font-mono text-base">{{ $template->code }}</p>
          </div>
          <div class="md:col-span-2">
            <p class="text-xs uppercase tracking-wide text-slate-500">Nombre</p>
            <p class="font-semibold">{{ $template->name }}</p>
          </div>
          <div>
            <p class="text-xs uppercase tracking-wide text-slate-500">Estado</p>
            <p class="font-semibold">{{ $templateStatusLabels[$template->status] ?? ucfirst($template->status) }}</p>
          </div>
          <div>
            <p class="text-xs uppercase tracking-wide text-slate-500">Versión</p>
            <p class="font-semibold">{{ $template->version }}</p>
          </div>
          <div class="md:col-span-5">
            <p class="text-xs uppercase tracking-wide text-slate-500">Descripción</p>
            <p>{{ $template->description ?: 'Sin descripción.' }}</p>
          </div>
        </div>
      </div>
    @endif
  </div>

  {{-- Tabla --}}
  @if(!$warehouseId)
    <div class="bg-white rounded-xl border border-slate-200 shadow p-6 text-slate-600">
      Seleccione un almacén para ver los módulos.
    </div>
  @else
    <div class="space-y-4">
      <div class="grid gap-4">
        @forelse($items as $m)
          @php
            $statusValue = strtolower($m->status);
            $attachments = $m->attachments ?? [];
            $tests = $m->tests ?? [];
            $notes = $m->notes ?? [];
            $notesPreview = collect($notes)->take(3);
          @endphp
          <div wire:key="module-card-{{ $m->id }}" class="bg-white border border-slate-200 rounded-2xl shadow p-5 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-start gap-4">
              <div class="flex-1 space-y-2">
                <div class="flex flex-wrap items-center gap-3">
                  <span class="text-xs uppercase tracking-wide text-slate-500">Código</span>
                  <span class="font-mono text-base text-slate-700">{{ $m->code }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                  <h3 class="text-xl font-semibold text-slate-800">{{ $m->name }}</h3>
                  <span class="text-xs px-3 py-1 rounded-full
                    @class([
                      'bg-emerald-100 text-emerald-700' => $statusValue === 'prendido',
                      'bg-amber-100 text-amber-700'     => $statusValue === 'modificado',
                      'bg-rose-100 text-rose-700'       => $statusValue === 'no instalado',
                      'bg-slate-100 text-slate-700'     => !in_array($statusValue, ['prendido','modificado','no instalado'], true),
                    ])">
                    {{ $m->status }}
                  </span>
                </div>
                @if($m->description)
                  <p class="text-sm text-slate-600 leading-relaxed">{{ \Illuminate\Support\Str::limit($m->description, 260) }}</p>
                @endif
                <div class="flex flex-wrap gap-3 text-xs text-slate-500">
                  <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                    Adjuntos: <span class="font-semibold text-slate-700">{{ count($attachments) }}</span>
                  </div>
                  <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    Tests: <span class="font-semibold text-slate-700">{{ count($tests) }}</span>
                  </div>
                  <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                    Notas: <span class="font-semibold text-slate-700">{{ count($notes) }}</span>
                  </div>
                </div>
              </div>
              <div class="flex flex-col items-center justify-center gap-3 shrink-0">
                <div class="w-36 h-32 rounded-xl border border-dashed border-slate-200 flex items-center justify-center overflow-hidden bg-slate-50">
                  @if($m->photo_path)
                    <img src="{{ $m->photo_path }}" alt="Foto {{ $m->name }}" class="w-full h-full object-cover">
                  @else
                    <span class="text-xs text-slate-400 text-center px-2">Sin foto</span>
                  @endif
                </div>
                <div class="flex flex-wrap gap-2">
                  @if($m->photo_path)
                    <a href="{{ $m->photo_path }}" class="text-xs text-sky-600 hover:underline" target="_blank">Ver foto</a>
                  @endif
                  <button wire:click="openView({{ $m->id }})"
                          class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Ver</button>
                  <button wire:click="openEdit({{ $m->id }})"
                          class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm hover:bg-slate-50">Editar</button>
                  @if($canDeleteModules)
                    <button wire:click="confirmDelete({{ $m->id }})"
                            class="px-3 py-1.5 rounded-lg border border-rose-300 text-sm text-rose-700 hover:bg-rose-50">Eliminar</button>
                  @endif
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-slate-700">
              <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200">
                <div class="flex items-center justify-between">
                  <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">Adjuntos</p>
                  <span class="text-xs font-semibold text-slate-600">{{ count($attachments) }}</span>
                </div>
                <div class="mt-3 space-y-2 max-h-40 overflow-y-auto pr-1">
                  @forelse($attachments as $attachment)
                    <div>
                      <a href="{{ $attachment['url'] }}" target="_blank" class="text-sky-700 hover:underline font-semibold text-sm">
                        {{ $attachment['filename'] ?? 'Archivo' }}
                      </a>
                      @if(!empty($attachment['version']))
                        <span class="ml-1 text-[10px] uppercase bg-slate-200 text-slate-700 px-1.5 py-0.5 rounded">v{{ $attachment['version'] }}</span>
                      @endif
                      @if(!empty($attachment['description']))
                        <p class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($attachment['description'], 120) }}</p>
                      @endif
                    </div>
                  @empty
                    <p class="text-xs text-slate-400">Sin adjuntos.</p>
                  @endforelse
                </div>
              </div>

              <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200">
                <div class="flex items-center justify-between">
                  <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">Tests</p>
                  <span class="text-xs font-semibold text-slate-600">{{ count($tests) }}</span>
                </div>
                <div class="mt-3 space-y-2 max-h-40 overflow-y-auto pr-1">
                  @forelse($tests as $test)
                    <div>
                      <a href="{{ $test['url'] }}" target="_blank" class="text-emerald-700 hover:underline font-semibold text-sm">
                        {{ $test['filename'] ?? 'Archivo' }}
                      </a>
                      @if(!empty($test['version']))
                        <span class="ml-1 text-[10px] uppercase bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded">v{{ $test['version'] }}</span>
                      @endif
                      @if(!empty($test['description']))
                        <p class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($test['description'], 120) }}</p>
                      @endif
                    </div>
                  @empty
                    <p class="text-xs text-slate-400">Sin tests.</p>
                  @endforelse
                </div>
              </div>

              <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200">
                <div class="flex items-center justify-between">
                  <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">Notas</p>
                  <span class="text-xs font-semibold text-slate-600">{{ count($notes) }}</span>
                </div>
                <div class="mt-3 space-y-2 max-h-40 overflow-y-auto pr-1">
                  @forelse($notesPreview as $note)
                    @php
                      $noteDate = !empty($note['created_at'])
                        ? \Illuminate\Support\Carbon::parse($note['created_at'])->format('d/m/Y H:i')
                        : null;
                    @endphp
                    <div class="text-sm text-slate-700 border border-slate-200 rounded-lg p-2 bg-white">
                      <p class="text-[10px] uppercase text-slate-400 mb-1">{{ $noteDate ?? 'Sin fecha' }}</p>
                      <p>{{ \Illuminate\Support\Str::limit($note['note'], 140) }}</p>
                    </div>
                  @empty
                    <p class="text-xs text-slate-400">Sin notas.</p>
                  @endforelse
                  @if(count($notes) > $notesPreview->count())
                    <p class="text-[11px] text-slate-500">+{{ count($notes) - $notesPreview->count() }} notas adicionales</p>
                  @endif
                </div>
              </div>
            </div>
          </div>
        @empty
          <div class="bg-white border border-slate-200 rounded-xl p-6 text-center text-slate-500">
            Sin resultados.
          </div>
        @endforelse
      </div>

      <div class="flex justify-end">
        {{ $items->links() }}
      </div>
    </div>
  @endif

  {{-- Modales --}}
  {{-- Crear --}}
  <x-dialog-modal wire:model="showCreate" maxWidth="full">
    <x-slot name="title">Nuevo Módulo</x-slot>
    <x-slot name="content">
      <form wire:submit.prevent="save" id="module-create-form" class="space-y-4 text-slate-700">
        @include('templates.partials.module-form')
      </form>
    </x-slot>
    <x-slot name="footer">
      <x-secondary-button wire:click="$set('showCreate', false)">Cancelar</x-secondary-button>
      <x-button class="ml-2" form="module-create-form">Guardar</x-button>
    </x-slot>
  </x-dialog-modal>

  {{-- Editar --}}
  <x-dialog-modal wire:model="showEdit" maxWidth="full">
    <x-slot name="title">Editar Módulo</x-slot>
    <x-slot name="content">
      <form wire:submit.prevent="update" id="module-edit-form" class="space-y-4 text-slate-700">
        @include('templates.partials.module-form')
      </form>
    </x-slot>
    <x-slot name="footer">
      <x-secondary-button wire:click="$set('showEdit', false)">Cerrar</x-secondary-button>
      <x-button class="ml-2" form="module-edit-form">Actualizar</x-button>
    </x-slot>
  </x-dialog-modal>

  {{-- Ver --}}
  <x-dialog-modal wire:model="showView" maxWidth="full">
    <x-slot name="title">Detalle del módulo</x-slot>
    <x-slot name="content">
      @if($viewModule)
        <div class="space-y-6 text-slate-700">
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-3">
              <p class="text-xs uppercase tracking-wide text-slate-500">Código</p>
              <p class="font-mono text-base">{{ $viewModule['code'] }}</p>
              <p class="mt-3 text-xs uppercase tracking-wide text-slate-500">Nombre</p>
              <p class="text-lg font-semibold">{{ $viewModule['name'] }}</p>
            </div>
            <div class="flex flex-col items-center gap-2">
              <p class="text-xs uppercase tracking-wide text-slate-500">Estado</p>
              <span class="px-3 py-1 rounded-full text-sm bg-slate-100 text-slate-700">{{ $viewModule['status'] }}</span>
              @if(!empty($viewModule['photo_path']))
                <img src="{{ $viewModule['photo_path'] }}" alt="Foto módulo" class="w-28 h-28 rounded-lg border border-slate-200 object-cover">
              @else
                <span class="text-xs text-slate-400">Sin foto</span>
              @endif
            </div>
          </div>

          @if(!empty($viewModule['description']))
            <div>
              <p class="text-xs uppercase tracking-wide text-slate-500">Descripción</p>
              <p>{{ $viewModule['description'] }}</p>
            </div>
          @endif

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <div class="flex items-center justify-between">
                <p class="text-sm font-semibold">Adjuntos ({{ count($viewModule['attachments'] ?? []) }})</p>
              </div>
              <div class="mt-3 space-y-2">
                @forelse($viewModule['attachments'] ?? [] as $attachment)
                  <div class="rounded-lg border border-slate-200 p-3">
                    <div class="flex items-center justify-between gap-3">
                      <div>
                        <a href="{{ $attachment['url'] }}" target="_blank" class="text-sm font-semibold text-sky-700 hover:underline">
                          {{ $attachment['filename'] ?? 'Archivo' }}
                        </a>
                        @if(!empty($attachment['version']))
                          <span class="ml-2 text-[10px] uppercase bg-slate-200 text-slate-700 px-1.5 py-0.5 rounded">v{{ $attachment['version'] }}</span>
                        @endif
                      </div>
                    </div>
                    @if(!empty($attachment['description']))
                      <p class="text-xs text-slate-500 mt-1">{{ $attachment['description'] }}</p>
                    @endif
                    @if(!empty($attachment['note']))
                      <p class="text-xs text-amber-600 mt-1">Nota: {{ $attachment['note'] }}</p>
                    @endif
                  </div>
                @empty
                  <p class="text-sm text-slate-500">Sin adjuntos.</p>
                @endforelse
              </div>
            </div>

            <div>
              <div class="flex items-center justify-between">
                <p class="text-sm font-semibold">Tests ({{ count($viewModule['tests'] ?? []) }})</p>
              </div>
              <div class="mt-3 space-y-2">
                @forelse($viewModule['tests'] ?? [] as $test)
                  <div class="rounded-lg border border-slate-200 p-3">
                    <div class="flex items-center justify-between gap-3">
                      <div>
                        <a href="{{ $test['url'] }}" target="_blank" class="text-sm font-semibold text-emerald-700 hover:underline">
                          {{ $test['filename'] ?? 'Archivo' }}
                        </a>
                        @if(!empty($test['version']))
                          <span class="ml-2 text-[10px] uppercase bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded">v{{ $test['version'] }}</span>
                        @endif
                      </div>
                    </div>
                    @if(!empty($test['description']))
                      <p class="text-xs text-slate-500 mt-1">{{ $test['description'] }}</p>
                    @endif
                  </div>
                @empty
                  <p class="text-sm text-slate-500">Sin tests.</p>
                @endforelse
              </div>
            </div>
          </div>

          <div>
            <p class="text-sm font-semibold">Notas rápidas</p>
            <div class="mt-3 space-y-3">
              <div class="space-y-2 max-h-60 overflow-y-auto pr-2">
                @forelse(array_reverse($viewModule['notes'] ?? []) as $note)
                  @php
                    $noteDate = !empty($note['created_at'])
                      ? \Illuminate\Support\Carbon::parse($note['created_at'])->format('d/m/Y H:i')
                      : null;
                  @endphp
                  <div class="border border-slate-200 rounded-lg p-3 text-sm">
                    <p class="text-[10px] uppercase text-slate-400">{{ $noteDate ?? 'Sin fecha' }}</p>
                    <p>{{ $note['note'] }}</p>
                  </div>
                @empty
                  <p class="text-sm text-slate-500">No hay notas registradas.</p>
                @endforelse
              </div>

              <form wire:submit.prevent="addQuickNote" class="space-y-2">
                <label class="text-xs text-slate-500 uppercase">Agregar nota</label>
                <textarea rows="3" wire:model.defer="viewNote" class="w-full rounded-lg border-slate-300"></textarea>
                @error('viewNote') <p class="text-rose-600 text-xs">{{ $message }}</p> @enderror
                <div class="text-right">
                  <x-button type="submit">Guardar nota</x-button>
                </div>
              </form>
            </div>
          </div>
        </div>
      @endif
    </x-slot>
    <x-slot name="footer">
      <x-secondary-button wire:click="$set('showView', false)">Cerrar</x-secondary-button>
    </x-slot>
  </x-dialog-modal>

  {{-- Eliminar --}}
  <x-confirmation-modal wire:model="showDelete">
    <x-slot name="title">Eliminar Módulo</x-slot>
    <x-slot name="content">Esta acción no se puede deshacer.</x-slot>
    <x-slot name="footer">
      <x-secondary-button wire:click="$set('showDelete', false)">Cancelar</x-secondary-button>
      <x-danger-button class="ml-2" wire:click="delete">Eliminar</x-danger-button>
    </x-slot>
  </x-confirmation-modal>
</div>

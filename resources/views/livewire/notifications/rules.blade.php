<div class="p-6 space-y-4">

  @if(session('ok'))
    <div class="rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 p-3">
      {{ session('ok') }}
    </div>
  @endif

  {{-- Filtros --}}
  <div class="bg-white rounded-xl border p-4 flex flex-col md:flex-row gap-3 md:items-end">
    <div>
      <label class="block text-xs text-slate-600">Buscar</label>
      <input type="text" wire:model.live.debounce.300ms="q"
             placeholder="Nombre de la regla"
             class="h-10 w-[260px] px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"/>
    </div>

    <div>
      <label class="block text-xs text-slate-600">Evento</label>
      <select wire:model.live="eventTypeId"
              class="h-10 w-[220px] px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
        <option value="">— Todos —</option>
        @foreach($eventTypes as $et)
          <option value="{{ $et['id'] }}">{{ $et['name'] }}</option>
        @endforeach
      </select>
    </div>

    <div>
      <label class="block text-xs text-slate-600">Estado</label>
      <select wire:model.live="status"
              class="h-10 w-[160px] px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
        <option value="">— Todos —</option>
        <option value="on">Activas</option>
        <option value="off">Inactivas</option>
      </select>
    </div>

    <div class="md:ml-auto">
      <button wire:click="create"
              class="h-10 px-4 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700">
        + Nueva regla
      </button>
    </div>
  </div>

  {{-- Tabla --}}
  <div class="bg-white rounded-xl border">
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-slate-600">
          <tr>
            <th class="text-left p-3">Regla</th>
            <th class="text-left p-3">Evento</th>
            <th class="text-left p-3">Plantilla</th>
            <th class="text-left p-3">Throttle</th>
            <th class="text-left p-3">Estado</th>
            <th class="text-right p-3 w-40">Acciones</th>
          </tr>
        </thead>
        <tbody>
          @forelse($this->rows as $row)
            <tr class="border-t">
              <td class="p-3">
                <div class="font-medium">{{ $row->name }}</div>
                <div class="text-xs text-slate-500">Actualizado: {{ $row->updated_at?->diffForHumans() }}</div>
              </td>
              <td class="p-3">{{ $row->eventType?->name ?? '—' }}</td>
              <td class="p-3">{{ $row->template?->key ?? '—' }}</td>
              <td class="p-3">{{ $row->throttle_minutes }} min</td>
              <td class="p-3">
                @if($row->is_enabled)
                  <span class="px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-700">Activa</span>
                @else
                  <span class="px-2 py-0.5 rounded-full text-xs bg-slate-100 text-slate-600">Inactiva</span>
                @endif
              </td>
              <td class="p-3 text-right space-x-2">
                <button wire:click="edit({{ $row->id }})"
                        class="px-3 py-1.5 rounded-lg border hover:bg-slate-50">Editar</button>
                <button x-data @click="$dispatch('confirm-delete', {id: {{ $row->id }} })"
                        class="px-3 py-1.5 rounded-lg border text-red-600 hover:bg-red-50">Eliminar</button>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="p-6 text-center text-slate-500">Sin resultados…</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="p-3">
      {{ $this->rows->links() }}
    </div>
  </div>

  {{-- Modal CRUD --}}
  @if($showModal)
    <div class="fixed inset-0 bg-black/40 z-40"></div>
    <div class="fixed inset-0 z-50 grid place-items-center p-4">
      <div class="bg-white w-full max-w-2xl rounded-2xl shadow-xl overflow-hidden">
        <div class="px-5 py-3 border-b flex items-center">
          <div class="text-lg font-semibold">{{ $editingId ? 'Editar regla' : 'Nueva regla' }}</div>
          <button class="ml-auto text-slate-500 hover:text-slate-700" wire:click="$set('showModal', false)">✕</button>
        </div>

        <div class="p-5 space-y-4">
          <div class="grid md:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs text-slate-600">Nombre</label>
              <input type="text" wire:model.live="form.name"
                     class="h-10 w-full px-3 rounded-lg border @error('form.name') border-red-500 @else border-slate-300 @enderror">
              @error('form.name') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
              <label class="block text-xs text-slate-600">Evento</label>
              <select wire:model.live="form.event_type_id"
                      class="h-10 w-full px-3 rounded-lg border @error('form.event_type_id') border-red-500 @else border-slate-300 @enderror">
                <option value="">— Seleccionar —</option>
                @foreach($eventTypes as $et)
                  <option value="{{ $et['id'] }}">{{ $et['name'] }}</option>
                @endforeach
              </select>
              @error('form.event_type_id') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
              <label class="block text-xs text-slate-600">Plantilla</label>
              <select wire:model.live="form.template_id"
                      class="h-10 w-full px-3 rounded-lg border border-slate-300">
                <option value="">— (Opcional) —</option>
                @foreach($templates as $tpl)
                  <option value="{{ $tpl['id'] }}">{{ $tpl['key'] }}</option>
                @endforeach
              </select>
            </div>

            <div>
              <label class="block text-xs text-slate-600">Estado</label>
              <select wire:model.live="form.is_enabled"
                      class="h-10 w-full px-3 rounded-lg border border-slate-300">
                <option value="1">Activa</option>
                <option value="0">Inactiva</option>
              </select>
            </div>

            <div>
              <label class="block text-xs text-slate-600">Entrega</label>
              <select wire:model.live="form.delivery_mode"
                      class="h-10 w-full px-3 rounded-lg border border-slate-300">
                <option value="instant">Inmediata</option>
                <option value="digest" disabled>Digest (próx.)</option>
              </select>
            </div>

            <div>
              <label class="block text-xs text-slate-600">Eventos maximos en x periodo de tiempo (min)</label>
              <input type="number" min="0" wire:model.live="form.throttle_minutes"
                     class="h-10 w-full px-3 rounded-lg border border-slate-300" >
            </div>
          </div>

          <div class="grid md:grid-cols-3 gap-3">
            <div>
              <label class="block text-xs text-slate-600">Silencio desde</label>
              <input type="time" wire:model.live="form.quiet_from"
                     class="h-10 w-full px-3 rounded-lg border border-slate-300">
            </div>
            <div>
              <label class="block text-xs text-slate-600">Silencio hasta</label>
              <input type="time" wire:model.live="form.quiet_to"
                     class="h-10 w-full px-3 rounded-lg border border-slate-300">
            </div>
            <div>
              <label class="block text-xs text-slate-600">Zona horaria</label>
              <input type="text" wire:model.live="form.quiet_tz"
                     class="h-10 w-full px-3 rounded-lg border border-slate-300" placeholder="America/Santiago">
            </div>
          </div>

          <div>
            <label class="block text-xs text-slate-600">Destinatarios (emails, separados por coma)</label>
            <textarea wire:model.live="form.emails"
                      class="w-full min-h-[80px] px-3 py-2 rounded-lg border border-slate-300"
                      placeholder="persona@empresa.com, equipo@empresa.com"></textarea>
            <div class="text-xs text-slate-500 mt-1">MVP: guarda como destinatarios tipo “email”.</div>
          </div>

        </div>

        <div class="px-5 py-3 border-t flex items-center gap-2">
          <button wire:click="save"
                  class="px-4 h-10 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700">Guardar</button>
          <button wire:click="$set('showModal', false)"
                  class="px-4 h-10 rounded-xl border hover:bg-slate-50">Cancelar</button>
        </div>
      </div>
    </div>
  @endif

  {{-- Confirmación eliminar (simple) --}}
  <script>
    document.addEventListener('alpine:init', () => {});
    window.addEventListener('confirm-delete', (e) => {
      const id = e.detail?.id || @js($editingId);
      if (!id) return;
      if (confirm('¿Eliminar esta regla? Esta acción no se puede deshacer.')) {
        @this.delete();
      }
    });
  </script>

</div>
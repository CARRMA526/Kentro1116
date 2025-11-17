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
             placeholder="key o asunto"
             class="h-10 w-[260px] px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"/>
    </div>

    <div>
      <label class="block text-xs text-slate-600">Locale</label>
      <input type="text" wire:model.live="locale" placeholder="es"
             class="h-10 w-[120px] px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500"/>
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
        + Nueva plantilla
      </button>
    </div>
  </div>

  {{-- Tabla --}}
  <div class="bg-white rounded-xl border">
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-slate-600">
          <tr>
            <th class="text-left p-3">Key</th>
            <th class="text-left p-3">Asunto</th>
            <th class="text-left p-3">Locale</th>
            <th class="text-left p-3">Estado</th>
            <th class="text-left p-3">Remitente</th>
            <th class="text-right p-3 w-56">Acciones</th>
          </tr>
        </thead>
        <tbody>
          @forelse($this->rows as $row)
            <tr class="border-t">
              <td class="p-3 font-mono">{{ $row->key }}</td>
              <td class="p-3">{{ $row->subject }}</td>
              <td class="p-3">{{ $row->locale }}</td>
              <td class="p-3">
                @if($row->is_active)
                  <span class="px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-700">Activa</span>
                @else
                  <span class="px-2 py-0.5 rounded-full text-xs bg-slate-100 text-slate-600">Inactiva</span>
                @endif
              </td>
              <td class="p-3 text-slate-600">
                {{ $row->from_name ?? '—' }} <span class="text-xs text-slate-400">{{ $row->from_email }}</span>
              </td>
              <td class="p-3 text-right space-x-2">
                <button wire:click="edit({{ $row->id }})" class="px-3 py-1.5 rounded-lg border hover:bg-slate-50">Editar</button>
                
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
      <div class="bg-white w-full max-w-3xl rounded-2xl shadow-xl overflow-hidden">
        <div class="px-5 py-3 border-b flex items-center">
          <div class="text-lg font-semibold">{{ $editingId ? 'Editar plantilla' : 'Nueva plantilla' }}</div>
          <button class="ml-auto text-slate-500 hover:text-slate-700" wire:click="$set('showModal', false)">✕</button>
        </div>

        <div class="p-5 space-y-4">
          <div class="grid md:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs text-slate-600">Key</label>
              <input type="text" wire:model.live="form.key"
                     class="h-10 w-full px-3 rounded-lg border @error('form.key') border-red-500 @else border-slate-300 @enderror">
              @error('form.key') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
            </div>
            <div>
              <label class="block text-xs text-slate-600">Locale</label>
              <input type="text" wire:model.live="form.locale" placeholder="es"
                     class="h-10 w-full px-3 rounded-lg border @error('form.locale') border-red-500 @else border-slate-300 @enderror">
              @error('form.locale') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
            </div>
          </div>

          <div class="grid md:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs text-slate-600">Asunto</label>
              <input type="text" wire:model.live="form.subject"
                     class="h-10 w-full px-3 rounded-lg border @error('form.subject') border-red-500 @else border-slate-300 @enderror">
              @error('form.subject') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
            </div>
            <div>
              <label class="block text-xs text-slate-600">Estado</label>
              <select wire:model.live="form.is_active"
                      class="h-10 w-full px-3 rounded-lg border border-slate-300">
                <option value="1">Activa</option>
                <option value="0">Inactiva</option>
              </select>
            </div>
          </div>

          <div class="grid md:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs text-slate-600">Remitente nombre</label>
              <input type="text" wire:model.live="form.from_name"
                     class="h-10 w-full px-3 rounded-lg border border-slate-300">
            </div>
            <div>
              <label class="block text-xs text-slate-600">Remitente email</label>
              <input type="email" wire:model.live="form.from_email"
                     class="h-10 w-full px-3 rounded-lg border border-slate-300">
            </div>
          </div>

          <div>
            <label class="block text-xs text-slate-600">Variables (opcional, separadas por coma)</label>
            <input type="text" wire:model.live="form.variables" placeholder="ticket,title,url,severity"
                   class="h-10 w-full px-3 rounded-lg border border-slate-300">
            <div class="text-xs text-slate-500 mt-1">Solo informativo; el render usa lo que pases en el contexto.</div>
          </div>

          <div>
            <label class="block text-xs text-slate-600">Cuerpo (Blade)</label>
            <textarea wire:model.live="form.body_blade"
                      class="w-full min-h-[220px] px-3 py-2 rounded-lg border border-slate-300 font-mono text-[13px]"
                      placeholder="Blade soporta @{{ $payload['ticket'] }} y componentes de mail Markdown"></textarea>
            @error('form.body_blade') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
            <div class="text-xs text-slate-500 mt-1">
              Ej: <code>&lt;x-mail::message&gt;</code>, <code>@{{ $payload['ticket'] }}</code>, etc.
            </div>
          </div>
        </div>

        <div class="px-5 py-3 border-t flex items-center gap-2">
          <button wire:click="preview"
                  class="px-4 h-10 rounded-xl border hover:bg-slate-50">Previsualizar</button>
          <button wire:click="save"
                  class="px-4 h-10 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700">Guardar</button>
          <button wire:click="$set('showModal', false)"
                  class="px-4 h-10 rounded-xl border hover:bg-slate-50">Cancelar</button>
        </div>
      </div>
    </div>
  @endif

  {{-- Modal de Previsualización --}}
  @if($showPreview)
    <div class="fixed inset-0 bg-black/40 z-40"></div>
    <div class="fixed inset-0 z-50 grid place-items-center p-4">
      <div class="bg-white w-full max-w-3xl rounded-2xl shadow-xl overflow-hidden">
        <div class="px-5 py-3 border-b flex items-center">
          <div class="text-lg font-semibold">Previsualización</div>
          <button class="ml-auto text-slate-500 hover:text-slate-700" wire:click="$set('showPreview', false)">✕</button>
        </div>
        <div class="p-5">
          <div class="border rounded-lg p-4 prose max-w-none">
            {!! $previewHtml !!}
          </div>
          <div class="text-xs text-slate-500 mt-3">
            *La vista previa usa un payload de ejemplo. En producción, el contenido final dependerá del evento.
          </div>
        </div>
      </div>
    </div>
  @endif

  {{-- Confirmación eliminar --}}
  <script>
    window.addEventListener('confirm-delete', (e) => {
      const id = e.detail?.id || @js($editingId);
      if (!id) return;
      if (confirm('¿Eliminar esta plantilla?')) {
        @this.delete();
      }
    });
  </script>

</div>
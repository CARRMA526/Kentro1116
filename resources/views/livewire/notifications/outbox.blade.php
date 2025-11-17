<div class="p-6 space-y-4">

  {{-- Barra de filtros --}}
  <div class="bg-white rounded-xl border p-4 flex flex-col md:flex-row gap-3 md:items-end">
    <div class="w-full md:w-[420px]">
      <label class="block text-xs text-slate-600">Buscar</label>
      <input type="text"
             wire:model.live.debounce.350ms="q"
             placeholder="Asunto o correo (para, cc, bcc)"
             class="h-10 w-full px-3 rounded-lg border border-slate-300 focus:border-primary-500 focus:ring-1 focus:ring-primary-500" />
      <div class="text-xs text-slate-500 mt-1">Búsqueda en asunto, para, cc y bcc.</div>
    </div>
  </div>

  {{-- Tabla --}}
  <div class="bg-white rounded-xl border">
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-slate-600">
          <tr>
            <th class="text-left p-3 w-40">Fecha</th>
            <th class="text-left p-3">Asunto</th>
            <th class="text-left p-3">Para</th>
            <th class="text-left p-3">Evento</th>
            <th class="text-left p-3">Regla</th>
            <th class="text-left p-3">Estado</th>
            <th class="text-right p-3 w-32">Acciones</th>
          </tr>
        </thead>
        <tbody>
          @forelse($this->rows as $row)
            <tr class="border-t">
              <td class="p-3 text-slate-600">
                <div>{{ $row->created_at?->format('Y-m-d H:i') }}</div>
                <div class="text-xs text-slate-400">Intentos: {{ $row->attempts }}</div>
              </td>
              <td class="p-3">
                <div class="font-medium line-clamp-2">{{ $row->subject }}</div>
                <div class="text-xs text-slate-500">{{ $row->template?->key ?? '—' }}</div>
              </td>
              <td class="p-3">
                <div class="truncate max-w-[280px]" title="{{ $row->to_email }}">{{ $row->to_email }}</div>
              </td>
              <td class="p-3">{{ $row->eventType?->name ?? '—' }}</td>
              <td class="p-3">{{ $row->rule?->name ?? '—' }}</td>
              <td class="p-3">
                @php $st = $row->status; @endphp
                <span class="px-2 py-0.5 rounded-full text-xs
                  @if($st==='sent'||$st==='delivered') bg-emerald-100 text-emerald-700
                  @elseif($st==='failed'||$st==='bounced') bg-rose-100 text-rose-700
                  @elseif($st==='sending'||$st==='queued') bg-amber-100 text-amber-700
                  @else bg-slate-100 text-slate-700 @endif">
                  {{ strtoupper($st) }}
                </span>
              </td>
              <td class="p-3 text-right">
                <button wire:click="openDetail({{ $row->id }})"
                        class="px-3 py-1.5 rounded-lg border hover:bg-slate-50">Ver detalle</button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="p-6 text-center text-slate-500">No hay correos que coincidan con la búsqueda…</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="p-3">
      {{ $this->rows->links() }}
    </div>
  </div>

  {{-- Modal Detalle --}}
  @if($showModal && $selected)
    <div class="fixed inset-0 bg-black/40 z-40"></div>
    <div class="fixed inset-0 z-50 grid place-items-center p-4">
      <div class="bg-white w-full max-w-4xl rounded-2xl shadow-xl overflow-hidden">
        <div class="px-5 py-3 border-b flex items-center">
          <div class="text-lg font-semibold">Detalle de correo</div>
          <button class="ml-auto text-slate-500 hover:text-slate-700" wire:click="closeDetail">✕</button>
        </div>

        <div class="p-5 space-y-4 max-h-[80vh] overflow-y-auto">
          <div class="grid md:grid-cols-2 gap-3">
            <div>
              <div class="text-xs text-slate-500">Asunto</div>
              <div class="font-medium">{{ $selected->subject }}</div>
            </div>
            <div>
              <div class="text-xs text-slate-500">Estado</div>
              <div class="font-medium">{{ strtoupper($selected->status) }}</div>
            </div>
            <div>
              <div class="text-xs text-slate-500">Para</div>
              <div class="font-medium break-all">{{ $selected->to_email }}</div>
            </div>
            <div>
              <div class="text-xs text-slate-500">CC</div>
              <div class="break-all">{{ $this->emailsList($selected->cc) ?: '—' }}</div>
            </div>
            <div>
              <div class="text-xs text-slate-500">BCC</div>
              <div class="break-all">{{ $this->emailsList($selected->bcc) ?: '—' }}</div>
            </div>
            <div>
              <div class="text-xs text-slate-500">Evento / Regla / Plantilla</div>
              <div class="break-all">
                {{ $selected->eventType?->name ?? '—' }} /
                {{ $selected->rule?->name ?? '—' }} /
                {{ $selected->template?->key ?? '—' }}
              </div>
            </div>
            <div>
              <div class="text-xs text-slate-500">Proveedor</div>
              <div class="break-all">
                {{ $selected->provider ?? 'smtp' }}
                @if($selected->provider_message_id)
                  <span class="text-xs text-slate-500">({{ $selected->provider_message_id }})</span>
                @endif
              </div>
            </div>
            <div>
              <div class="text-xs text-slate-500">Fechas</div>
              <div class="text-sm text-slate-700">
                Creado: {{ $selected->created_at?->format('Y-m-d H:i') }}<br>
                En cola: {{ $selected->queued_at?->format('Y-m-d H:i') ?? '—' }}<br>
                Enviado: {{ $selected->sent_at?->format('Y-m-d H:i') ?? '—' }}<br>
                Entregado: {{ $selected->delivered_at?->format('Y-m-d H:i') ?? '—' }}
              </div>
            </div>
          </div>

          @if($selected->last_error)
            <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-rose-800">
              <div class="text-xs font-semibold mb-1">Último error</div>
              <div class="text-sm whitespace-pre-line">{{ $selected->last_error }}</div>
            </div>
          @endif

          <div>
            <div class="text-xs text-slate-500 mb-1">Contenido (HTML)</div>
            <div class="border rounded-xl p-4 max-h-[50vh] overflow-auto">
              {!! $selected->body_html !!}
            </div>
          </div>
        </div>

        <div class="px-5 py-3 border-t flex items-center gap-2">
          <button wire:click="closeDetail" class="px-4 h-10 rounded-xl border hover:bg-slate-50">Cerrar</button>
        </div>
      </div>
    </div>
  @endif

</div>
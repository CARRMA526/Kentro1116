<div class="flex h-full flex-col rounded-md border-2 border-slate-600 bg-white shadow-sm">
  <div class="flex-1 space-y-3 overflow-y-auto bg-slate-50 px-3 py-4">
    @forelse($rows as $c)
      <article class="rounded-sm border-2 border-slate-600 bg-white px-3 py-3 shadow-sm transition hover:border-emerald-600">
        <header class="flex items-center justify-between text-[11px] font-semibold uppercase tracking-wide text-slate-700">
          <span>Ticket: {{ $c->code }}</span>
          <span>Fecha: {{ optional($c->created_at)?->format('d/m/Y') }}</span>
        </header>

        <h3 class="mt-2 text-sm font-semibold uppercase tracking-wide text-slate-800">{{ $c->title }}</h3>

        <p class="mt-2 text-xs leading-relaxed text-slate-700">{{ $c->description }}</p>

        <dl class="mt-3 space-y-1 text-xs uppercase tracking-wide text-slate-700">
          <div class="flex justify-between gap-2">
            <dt class="font-semibold">Número Ticket:</dt>
            <dd class="text-right font-normal">{{ $c->external_ticket ?? 'N/D' }}</dd>
          </div>
          <div class="flex justify-between gap-2">
            <dt class="font-semibold">Almacén:</dt>
            <dd class="text-right font-normal">{{ $c->warehouse?->name ?? 'N/D' }}</dd>
          </div>
          <div class="flex justify-between gap-2">
            <dt class="font-semibold">Herramienta:</dt>
            <dd class="text-right font-normal">{{ $c->tool?->name ?? 'N/D' }}</dd>
          </div>
          <div class="flex justify-between gap-2">
            <dt class="font-semibold">Prioridad:</dt>
            <dd class="text-right font-normal">{{ $c->priority }}</dd>
          </div>
          <div class="flex justify-between gap-2">
            <dt class="font-semibold">Estado:</dt>
            <dd class="text-right font-normal">{{ $c->status?->name ?? 'N/D' }}</dd>
          </div>
          <div class="flex justify-between gap-2">
            <dt class="font-semibold">Creador:</dt>
            <dd class="text-right font-normal">{{ $c->creator?->name ?? 'N/D' }}</dd>
          </div>
          <div class="flex justify-between gap-2">
            <dt class="font-semibold">ETA:</dt>
            <dd class="text-right font-normal">{{ optional($c->eta)?->format('d/m/Y') ?? 'N/D' }}</dd>
          </div>
        </dl>

        @php
          $linkParams = array_merge(['code' => $c->code], $queryParams);
        @endphp
        <div class="mt-4 flex justify-end">
          <a href="{{ route('cases.show', $linkParams) }}"
             class="inline-flex items-center justify-center rounded-sm border-2 border-emerald-700 bg-emerald-600 px-4 py-1 text-xs font-semibold uppercase tracking-wide text-white transition hover:bg-emerald-700 hover:border-emerald-800">
            Ver
          </a>
        </div>
      </article>
    @empty
      <div class="rounded-sm border-2 border-dashed border-slate-400 bg-white px-3 py-6 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
        No hay casos con los filtros seleccionados.
      </div>
    @endforelse

    <div class="pt-2">{{ $rows->links() }}</div>
  </div>
</div>

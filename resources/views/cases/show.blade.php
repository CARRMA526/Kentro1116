
<x-app-layout>
  <div class="p-4 md:p-6 space-y-6">
    <div class="rounded-md border-2 border-slate-600 bg-slate-100 px-4 py-3 shadow-sm">
  <div class="flex items-center gap-4 flex-nowrap w-full">
    <h1 class="text-xl font-semibold tracking-wide text-slate-800 uppercase">
      Seguimiento de casos
    </h1>

    <div>
      @livewire('cases.tickets-filter-bar')
    </div>

    <div class="ml-auto">
      <button type="button"
              onclick="Livewire.dispatch('cases:start-create')"
              class="inline-flex items-center gap-2 rounded-sm border-2 border-emerald-700 bg-emerald-600 px-4 py-1.5 text-sm font-semibold uppercase tracking-tight text-white transition hover:bg-emerald-700 hover:border-emerald-800">
        <span class="text-base leading-none">+</span>
        Crear Caso
      </button>
    </div>
  </div>
</div>

    <div class="grid grid-cols-1 xl:grid-cols-[360px_minmax(0,1fr)] gap-5">
      <div class="h-[calc(100vh-260px)] overflow-hidden">
        @livewire('cases.tickets-sidebar')
      </div>

      <div class="h-[calc(100vh-260px)]">
        @livewire('cases.ticket-show', ['code' => $code])
      </div>
    </div>
  </div>
</x-app-layout>

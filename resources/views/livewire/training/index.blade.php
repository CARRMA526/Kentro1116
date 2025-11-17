<div class="space-y-6">
  {{-- Filtros --}}
  <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
    <div class="relative w-full sm:w-96">
      <input
        type="text"
        placeholder="Buscar por nombre o descripción…"
        wire:model.live.debounce.300ms="q"
        class="h-10 w-full rounded-lg border border-slate-300 pl-10 pr-3 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
      />
      <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M12.9 14.32a8 8 0 111.414-1.414l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387zM14 8a6 6 0 11-12 0 6 6 0 0112 0z" clip-rule="evenodd"/>
      </svg>
    </div>

    <div class="sm:ml-auto">
      @role('key_user|root|proyectos|proyectos_ti')
        <a href="{{ route('trainings.create') }}"
           class="inline-flex items-center justify-center h-10 px-4 rounded-lg text-white shadow-md hover:shadow-lg transition"
           style="background:linear-gradient(135deg,#176300,#005a0f)">
          + Nuevo curso
        </a>
      @endrole
    </div>
  </div>

  {{-- Cards --}}
  <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    @forelse($trainings as $c)
      <div class="group border border-slate-200 rounded-xl bg-white overflow-hidden hover:shadow-md transition flex flex-col relative">

        {{-- Actions (solo para roles con permisos) --}}
        @role('key_user|root|proyectos|proyectos_ti')

          <div class="absolute right-2 top-2 z-10 flex gap-2 opacity-0 group-hover:opacity-100 transition">
            @if(auth()->user()->id == $c->created_by || auth()->user()->hasRole('root'))
            <a href="{{ route('trainings.edit', $c) }}"
               class="h-8 px-3 rounded-lg text-xs font-semibold bg-white/90 border hover:bg-emerald-50 hover:border-emerald-500">
              Editar
            </a>
            
            <button type="button"
                    wire:click="confirmDelete({{ $c->id }})"
                    class="h-8 px-3 rounded-lg text-xs font-semibold bg-white/90 border hover:bg-rose-50 hover:border-rose-500 text-rose-600">
              Eliminar
            </button>
            @endif
          </div>
        @endrole

        {{-- Portada (click abre el player) --}}
        <a href="{{ route('trainings.play', ['training' => $c->slug]) }}" class="aspect-[16/9] bg-slate-100 overflow-hidden block">
          @if($c->cover_url)
            <img src="{{ $c->cover_url }}" alt=""
                 class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300">
          @else
            <div class="w-full h-full grid place-content-center text-slate-400">
              <svg class="h-10 w-10" viewBox="0 0 24 24" fill="currentColor">
                <path d="M21 19V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14h18Zm0 2H3a1 1 0 0 1-1-1V5a4 4 0 0 1 4-4h12a4 4 0 0 1 4 4v15a1 1 0 0 1-1 1ZM7 9h10v2H7V9Zm0 4h7v2H7v-2Z"/>
              </svg>
            </div>
          @endif
        </a>

        <div class="p-3 flex-1 flex flex-col">
          {{-- Título (click abre el player) --}}
          <a href="{{ route('trainings.play', ['training' => $c->slug]) }}" class="font-semibold text-slate-800 line-clamp-2 hover:underline">
            {{ $c->title }}
          </a>
          <div class="text-xs text-slate-500 mt-1">{{ $c->lessons_count }} lecciones</div>

          @if($c->description)
            <p class="text-sm text-slate-700 mt-2 line-clamp-3">{{ $c->description }}</p>
          @endif

          {{-- Progreso + CTA --}}
          @php($p = isset($progress) ? (int)($progress[$c->id] ?? 0) : 0)
          <div class="mt-3">
            <div class="h-2 bg-slate-200 rounded-full overflow-hidden">
              <div class="h-full bg-emerald-600 transition-all" style="width: {{ $p }}%"></div>
            </div>
            <div class="mt-1 text-xs flex items-center justify-between text-slate-600">
              <span>{{ $p }}% completado</span>
         
              <a href="{{ route('trainings.play', $c->slug) }}"
   class="h-9 px-3 rounded-lg text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700">
  {{ (($progress[$c->id] ?? 0) > 0) ? 'Continuar' : 'Empezar' }}
</a>
              
            </div>
          </div>

          {{-- Meta --}}
          <div class="mt-auto pt-3 text-xs text-slate-500 flex items-center justify-between">
            <span>Creado {{ $c->created_at?->diffForHumans() }}</span>
            <span>por {{ $c->creator?->name ?? '—' }}</span>
          </div>
        </div>
      </div>
    @empty
      <div class="col-span-full border border-dashed rounded-xl p-10 text-center text-slate-500">
        No se encontraron cursos.
      </div>
    @endforelse
  </div>

  {{-- Paginación --}}
  <div>
    {{ $trainings->links() }}
  </div>

  {{-- Modal simple de confirmación --}}
  @if($confirmDeleteId)
    <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
      <div class="bg-white rounded-xl p-6 w-full max-w-md">
        <div class="text-lg font-semibold text-slate-800">Eliminar curso</div>
        <p class="text-slate-600 mt-2">
          Esta acción eliminará el curso y sus lecciones (incluyendo archivos). ¿Deseas continuar?
        </p>
        <div class="mt-6 flex justify-end gap-3">
          <button class="px-4 py-2 rounded-lg border" wire:click="cancelDelete">Cancelar</button>
          <button class="px-4 py-2 rounded-lg text-white bg-rose-600 hover:bg-rose-700" wire:click="deleteTraining">
            Sí, eliminar
          </button>
        </div>
      </div>
    </div>
  @endif
</div>

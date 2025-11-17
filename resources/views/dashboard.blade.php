{{-- resources/views/dashboard.blade.php --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <span class="text-xl font-semibold">Dashboard</span>
   
            @role('root', 'web')
                <!-- Botón crear abre modal -->
                <button
                    x-data
                    @click="$dispatch('open-create')"
                    class="btn-primary rounded-xl px-4 py-2 text-sm">
                    CREAR NUEVA NOTIFICACIÓN
                </button>
            @endrole
        </div>
    </x-slot>

    <div class="p-6">
        @if (session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 text-emerald-800 px-4 py-2 border border-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <div class="space-y-4">
           @if (!Auth::user()->is_active)
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-slate-500">
                    Un administrador te otorgara los roles necesarios y permisos para que puedas navegar libremente en nuestra plataforma.
                
                </div>
           @else

            @forelse ($notifications as $n)
                <div class="rounded-2xl border border-emerald-300/60 bg-white px-5 py-4 shadow-soft">
                    <div class="grid grid-cols-12 gap-4 items-center">
                        {{-- Imagen --}}
                        {{-- dentro del @foreach ($notifications as $n) --}}
<div class="col-span-12 md:col-span-2">
  <div class="w-44 h-28 rounded-xl border border-slate-300 overflow-hidden bg-slate-100 grid place-items-center">
    @if ($n->image_path)
      <img
        src="{{ asset('storage/'.$n->image_path) }}"
        alt="imagen"
        class="object-cover w-full h-full cursor-zoom-in"
        @click="$dispatch('img-preview', { src: '{{ asset('storage/'.$n->image_path) }}' })"
      />
    @else
      <span class="text-slate-500 text-sm">foto</span>
    @endif
  </div>
</div>

{{-- Modal de previsualización de imagen --}}
<div
  x-data="{ open:false, src:null }"
  @img-preview.window="src = $event.detail.src; open = true"
  x-show="open"
  x-cloak
  class="fixed inset-0 z-50 flex items-center justify-center"
  @keydown.escape.window="open=false"
>
  {{-- Fondo --}}
  <div class="absolute inset-0 bg-black/70" @click="open=false"></div>

  {{-- Contenido --}}
  <div
    class="relative z-10 max-w-5xl w-[92vw] max-h-[88vh] p-2"
    x-transition.opacity
  >
    {{-- Botón cerrar --}}
    <button
      class="absolute -top-3 -right-3 md:top-0 md:right-0 rounded-full bg-white/90 text-slate-800
             hover:bg-white p-2 shadow"
      @click="open=false"
      aria-label="Cerrar"
    >
      &times;
    </button>

    {{-- Imagen grande --}}
    <img
      :src="src"
      alt="preview"
      class="block w-full max-h-[84vh] object-contain rounded-xl bg-black/10"
    />
  </div>
</div>

                        {{-- Texto --}}
                        <div class="col-span-12 md:col-span-8 text-center md:text-left">
                            <h3 class="font-semibold text-slate-800">{{ $n->title }}</h3>
                            <p class="text-lg md:text-xl leading-snug text-slate-700 mt-1">
                                {{ $n->body }}
                            </p>
                        </div>

                        {{-- Fecha + acciones --}}
                        <div class="col-span-12 md:col-span-2 flex md:flex-col items-center md:items-end justify-between gap-2">
                            <div class="text-slate-500">
                                {{ optional($n->published_at)->format('d/m/Y') }}
                            </div>

                            @role('root')
                                <form method="POST" action="{{ route('notifications.destroy', $n) }}"
                                      onsubmit="return confirm('¿Eliminar esta notificación?')">
                                    @csrf @method('DELETE')
                                    <button class="rounded-xl px-4 py-2 text-white"
                                            style="background: linear-gradient(135deg,#f97316,#fb923c);">
                                        Eliminar
                                    </button>
                                </form>
                            @endrole
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-slate-500">
                    No hay notificaciones todavía. 
                
                </div>
            @endforelse

           @endif
        </div>
    </div>

    {{-- === Modal Crear (solo root) === --}}
    @role('root')
    <div x-data="{ open:false }"
         x-on:open-create.window="open=true"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50" @click="open=false"></div>

        <div class="relative z-10 w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold">Crear notificación</h2>
                <button class="text-slate-500 hover:text-slate-700" @click="open=false">✕</button>
            </div>

            <form action="{{ route('notifications.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700">Título</label>
                    <input name="title" type="text" required
                           class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700">Descripción</label>
                    <textarea name="body" rows="4" required
                              class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Fecha</label>
                        <input name="published_at" type="date"
                               class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Imagen (opcional)</label>
                        <input name="image" type="file" accept="image/*"
                               class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="open=false"
                            class="rounded-xl px-4 py-2 border border-slate-300 text-slate-700">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-primary rounded-xl px-4 py-2">
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endrole
</x-app-layout>
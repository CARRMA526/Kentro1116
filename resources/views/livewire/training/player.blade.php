
<x-slot name="header">
  <div class="flex items-center gap-3">
   
    
    <span class="font-semibold">Nuevo curso</span>
    <span class="opacity-60">—</span>
     <a href="{{ route('trainings.index') }}" style="border: 1px solid white; border-radius: 8px;" >
      <span class="text-xl">&nbsp;←</span> Volver &nbsp;
    </a>
     <div class="text-xl">Progreso:</div>
      <div class="w-48 h-2 bg-slate-200 rounded-full overflow-hidden">
        <div class="h-full bg-emerald-600" style="width: {{ $this->percent }}%"></div>
      </div>
      <div class="text-xl">{{ $this->percent }}%</div>
  </div>
</x-slot>


  <div class="p-6">
    <div class="grid lg:grid-cols-[320px,1fr] gap-6">
      {{-- Sidebar: lecciones --}}
      <aside class="bg-white rounded-xl border p-4 h-max">
        <div class="font-semibold text-slate-800 mb-3">Contenido</div>
        <ul class="space-y-2">
          @foreach($lessons as $l)
            @php
              $pg = $progressMap[$l->id] ?? ['completed'=>false,'position'=>0,'duration'=>0];
            @endphp
            <li>
              <button
                class="w-full text-left px-3 py-2 rounded-lg border hover:bg-slate-50 {{ $current->id === $l->id ? 'border-emerald-600' : 'border-slate-200' }}"
                wire:click="goToLesson({{ $l->id }})">
                <div class="flex items-start gap-2">
                  <span class="mt-0.5">
                    @if($pg['completed'])
                      ✅
                    @else
                      ⭕
                    @endif
                  </span>
                  <div>
                    <div class="font-medium text-slate-800">{{ $l->title }}</div>
                    <div class="text-xs text-slate-500 capitalize">{{ $l->kind }}</div>
                  </div>
                </div>
              </button>
            </li>
          @endforeach
        </ul>
      </aside>

      {{-- Reproductor / Visor --}}
      <main class="space-y-6">
        <div class="bg-white rounded-xl border p-4">
          <div class="text-lg font-semibold text-slate-800">{{ $current->title }}</div>
          @if($current->description)
            <p class="text-slate-600 mt-2">{{ $current->description }}</p>
          @endif

          <div class="mt-4">
            @if($current->kind === 'pdf')
              {{-- PDF embed --}}
              @if($current->media_path)
                <iframe
                  src="{{ Storage::disk('public')->url($current->media_path) }}"
                  class="w-full h-[70vh] rounded-lg border"
                ></iframe>
                <div class="mt-3">
                  <button class="px-3 py-2 rounded-lg text-white bg-emerald-600 hover:bg-emerald-700"
                          wire:click="markCompleted({{ $current->id }})">
                    Marcar lección como completada
                  </button>
                </div>
              @else
                <div class="p-4 border rounded-lg text-slate-500">No hay archivo PDF.</div>
              @endif
            @else
              {{-- VIDEO --}}
              @if($current->source === 'url' && $current->media_url)
                <div class="aspect-video">
                  <iframe src="{{ $current->media_url }}" class="w-full h-full rounded-lg border" allowfullscreen></iframe>
                </div>
                <div class="mt-3">
                  <button class="px-3 py-2 rounded-lg text-white bg-emerald-600 hover:bg-emerald-700"
                          wire:click="markCompleted({{ $current->id }})">
                    Marcar como visto
                  </button>
                </div>
              @elseif($current->media_path)
                <div
                  x-data="{
                    init(){
                      const v = this.$refs.v;
                      // cada 2s reporta avance
                      let t=null;
                      const tick = () => {
                        if (v.duration && !isNaN(v.duration)) {
                          $wire.updateVideoProgress({{ $current->id }}, v.currentTime, v.duration, v.ended);
                        }
                        t = setTimeout(tick, 2000);
                      };
                      v.addEventListener('play', tick);
                      v.addEventListener('pause', () => { if(t) clearTimeout(t); });
                      v.addEventListener('ended', () => $wire.updateVideoProgress({{ $current->id }}, v.currentTime, v.duration, true));
                    }
                  }"
                  class="space-y-2"
                >
                  <video x-ref="v" controls class="w-full rounded-lg border aspect-video">
                    <source src="{{ Storage::disk('public')->url($current->media_path) }}" type="video/mp4">
                    Tu navegador no soporta el elemento <code>video</code>.
                  </video>
                </div>
              @else
                <div class="p-4 border rounded-lg text-slate-500">No hay video para esta lección.</div>
              @endif
            @endif
          </div>
        </div>

        {{-- Comentarios --}}
        <div class="bg-white rounded-xl border">
          <div class="p-4 border-b font-semibold text-slate-800">Comentarios del curso</div>
          <div class="p-4 space-y-4">
            <form wire:submit.prevent="postComment" class="space-y-2">
              <textarea class="w-full rounded-lg border-slate-300" rows="3" wire:model.defer="comment" placeholder="Escribe un comentario…"></textarea>
              @error('comment') <p class="text-rose-600 text-sm">{{ $message }}</p> @enderror
              <div class="text-right">
                <button class="px-3 py-2 rounded-lg text-white bg-emerald-600 hover:bg-emerald-700">Publicar</button>
              </div>
            </form>

            @forelse($comments as $cm)
              <div class="border rounded-lg p-3">
                <div class="text-sm text-slate-700">{{ $cm->user?->name ?? 'Usuario' }}</div>
                <div class="text-xs text-slate-500">{{ $cm->created_at->diffForHumans() }}</div>
                <p class="mt-2 text-slate-800">{{ $cm->body }}</p>
              </div>
            @empty
              <div class="text-slate-500">Aún no hay comentarios.</div>
            @endforelse

            <div>
              {{ $comments->links() }}
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>
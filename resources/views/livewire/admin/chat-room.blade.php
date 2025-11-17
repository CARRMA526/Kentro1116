<div
  x-data="chatPage()"
  x-init="init()"
  class="h-[calc(100vh-9rem)] flex flex-col gap-3"
>
  {{-- LISTA DE MENSAJES --}}
  <div class="flex-1 rounded-2xl bg-white shadow-soft border p-3 overflow-auto"
       x-ref="scrollBox"
       @click.stop
  >
    <template x-if="$wire.messages && $wire.messages.length === 0">
      <div class="text-center text-slate-500 py-10">No hay mensajes (últimas 24 h).</div>
    </template>

    <template x-for="m in $wire.messages" :key="m.id">
      <div class="py-2">
        <div class="text-xs text-slate-500">
          <span x-text="m.user?.name || '—'"></span>
          ·
          <span x-text="new Date(m.created_at_iso).toLocaleString()"></span>
  <template x-if="m.tagged_user">
    <span class="ml-2 px-2 py-0.5 text-xs rounded-full bg-amber-100 text-amber-700">
      etiquetó a <span x-text="m.tagged_user.name"></span>
    </span>
  </template>
        </div>
        <div class="text-slate-800">
          {{-- el mensaje viene formateado en formatted_body --}}
          <span x-html="m.formatted_body ?? $sanitize(m.body)"></span>
        </div>
        <hr class="mt-2 opacity-20">
      </div>
    </template>
  </div>

  {{-- FORMULARIO: MENSAJE (70%) + ETIQUETAR (30%) --}}
  <div class="rounded-2xl bg-white shadow-soft border p-3">
    <div class="flex gap-3 items-start">
      {{-- MENSAJE --}}
      <div class="w-[70%]">
        <label class="block text-sm font-medium text-slate-700">Mensaje</label>
        <textarea
          rows="3"
          class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500"
          placeholder="Escribe tu mensaje… p. ej. Revisar -INC00002-"
          wire:model.defer="message"
          @keydown.ctrl.enter.prevent="$wire.send()"
        ></textarea>
        @error('message') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        <p class="text-xs text-slate-500 mt-1">Tip: con <kbd>Ctrl</kbd>+<kbd>Enter</kbd> envías.</p>
      </div>

      {{-- ETIQUETAR --}}
      <div class="w-[30%]" @click.outside="$wire.suggestions = []">
        <label class="block text-sm font-medium text-slate-700">Etiquetar</label>
        <div class="relative">
          <input type="text"
                 class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500"
                 placeholder="Escribe 3+ letras…"
                 wire:model.live.debounce.300ms="tagQuery"
                 @input="$wire.tagged_user_id = null; $wire.tagged_name = null"
          >

          {{-- sugerencias --}}
          @if(!empty($suggestions))
            <div class="absolute z-20 mt-1 w-full bg-white border rounded-xl shadow">
              @foreach($suggestions as $s)
                <button type="button"
                        class="block w-full text-left px-3 py-2 hover:bg-slate-50"
                        wire:click="selectTag({{ $s['id'] }})">
                  {{ $s['name'] }} <span class="text-slate-500 text-xs">({{ $s['email'] }})</span>
                </button>
              @endforeach
            </div>
          @endif
        </div>

        @if($tagged_user_id)
          <div class="mt-2 text-xs">
            Etiquetado: <span class="font-medium">{{ $tagged_name }}</span>
            <button class="ml-1 text-slate-500 hover:text-slate-700" wire:click="clearTag">✕</button>
          </div>
        @endif
      </div>
    </div>

    <div class="mt-3 flex justify-end">
      <button class="btn-primary rounded-xl px-4 py-2" wire:click="send" wire:loading.attr="disabled">
        Enviar
      </button>
    </div>
  </div>

  {{-- Modal VER incidente --}}
<div
  x-data="{
    open: @entangle('viewOpen').live,
    // Archivos (horizontal)
    filesCanLeft: false,
    filesCanRight: false,
    updateFilesBounds() {
      const el = this.$refs.filesWrap;
      if (!el) { this.filesCanLeft = false; this.filesCanRight = false; return; }
      this.filesCanLeft  = el.scrollLeft > 0;
      this.filesCanRight = (el.scrollLeft + el.offsetWidth) < (el.scrollWidth - 4);
    },
    scrollH(el, px) { el?.scrollBy({ left: px, behavior: 'smooth' }); this.$nextTick(()=>this.updateFilesBounds()); },
    // Comentarios (vertical)
    commentsCanUp: false,
    commentsCanDown: false,
    updateCommentsBounds() {
      const el = this.$refs.commentsWrap;
      if (!el) { this.commentsCanUp = false; this.commentsCanDown = false; return; }
      this.commentsCanUp   = el.scrollTop > 0;
      this.commentsCanDown = (el.scrollTop + el.offsetHeight) < (el.scrollHeight - 4);
    },
    scrollV(el, px) { el?.scrollBy({ top:  px, behavior: 'smooth' }); this.$nextTick(()=>this.updateCommentsBounds()); },
  }"
  x-cloak
  wire:key="incident-view-modal-{{ $view['id'] ?? 'x' }}"
>
  <template x-teleport="body">
    <div
      x-show="open"
      x-transition.opacity
      class="fixed inset-0 z-[9999] flex items-center justify-center p-4"
    >
      <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="open=false; $wire.closeView()"></div>

      <div
        @click.stop
        x-trap.noscroll="open"
        class="relative w-full max-w-5xl rounded-xl bg-white shadow-2xl ring-1 ring-black/5
               max-h-[90vh] overflow-hidden flex flex-col"
      >

        {{-- Header --}}
        <div class="sticky top-0 z-10 bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-slate-200/80 backdrop-blur-sm">
          <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 px-6 py-4">
            <div class="flex-1 min-w-0">
              <h3 class="text-xl sm:text-2xl font-bold text-slate-800 truncate">Incidente: {{ $view['code'] ?? '' }}</h3>
            </div>

            @php
              $prio = $view['priority'] ?? null;
              $prioClass = match($prio) {
                'Crítica' => 'bg-red-100 text-red-800 border-red-200',
                'Alta'    => 'bg-orange-100 text-orange-800 border-orange-200',
                'Media'   => 'bg-amber-100 text-amber-800 border-amber-200',
                default   => 'bg-slate-100 text-slate-800 border-slate-200',
              };

              $etaDate  = $view['eta_date'] ?? null;
              $etaAgo   = $view['eta_ago']  ?? null;
              $etaClass = 'bg-slate-100 text-slate-800 border-slate-200';
              if ($etaDate) {
                $etaPast  = \Carbon\Carbon::parse($etaDate)->endOfDay()->isPast();
                $etaClass = $etaPast ? 'bg-red-100 text-red-800 border-red-200' : 'bg-sky-100 text-sky-800 border-sky-200';
              }
            @endphp

            <div class="flex flex-wrap items-center gap-2 text-sm shrink-0">
              @if(!empty($view['status']))
                <span class="rounded-full px-3 py-1 text-xs font-medium bg-emerald-100 text-emerald-800 border border-emerald-200">
                  {{ $view['status'] }}
                </span>
              @endif

              @if(!empty($view['priority']))
                <span class="rounded-full px-3 py-1 text-xs font-medium {{ $prioClass }}">
                  {{ $view['priority'] }}
                </span>
              @endif

              @if(!empty($view['flow']))
                <span class="rounded-full px-3 py-1 text-xs font-medium bg-indigo-100 text-indigo-800 border border-indigo-200">
                  {{ $view['flow'] }}
                </span>
              @endif

            @isset($view['golive'])

                @if($view['golive'] == '0')
                  <span class="rounded-full px-3 py-1 text-xs font-medium bg-slate-100 text-slate-800 border border-slate-200">
                    Pruebas
                  </span>
                @else
                  <span class="rounded-full px-3 py-1 text-xs font-medium bg-green-100 text-green-800 border border-green-200">
                    GoLive
                  </span>
                @endif
                @endisset
              

              @if(!empty($etaDate))
                <span class="rounded-full px-3 py-1 text-xs font-medium {{ $etaClass }}">
                  ETA: {{ $etaDate }}
                  @if(!empty($etaAgo)) <span class="opacity-70">({{ $etaAgo }})</span> @endif
                </span>
              @endif
            </div>

            <button class="text-slate-500 hover:text-slate-700 transition-colors p-1 rounded-full hover:bg-slate-100" @click="open=false; $wire.closeView()">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>

        {{-- Body --}}
        <div class="overflow-y-auto flex-1 px-4 sm:px-6 py-5">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-slate-50 rounded-lg p-4">
              <div class="text-center text-lg font-semibold text-slate-700 mb-2">Título</div>
              <div class="mt-1 text-lg font-medium leading-snug whitespace-pre-line text-slate-800">
                {{ $view['title'] ?? '—' }}
              </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div class="bg-slate-50 rounded-lg p-3 text-center">
                <div class="text-xs uppercase tracking-wide text-slate-500">Almacén</div>
                <div class="font-medium text-slate-800 mt-1">{{ $view['warehouse'] ?? '—' }}</div>
              </div>
              <div class="bg-slate-50 rounded-lg p-3 text-center">
                <div class="text-xs uppercase tracking-wide text-slate-500">Tipo</div>
                <div class="font-medium text-slate-800 mt-1">{{ $view['type'] ?? '—' }}</div>
              </div>
              <div class="bg-slate-50 rounded-lg p-3 text-center">
                <div class="text-xs uppercase tracking-wide text-slate-500">Flujo</div>
                <div class="font-medium text-slate-800 mt-1">{{ $view['flow'] ?? '—' }}</div>
              </div>
              <div class="bg-slate-50 rounded-lg p-3 text-center">
                <div class="text-xs uppercase tracking-wide text-slate-500">Responsable</div>
                <div class="font-medium text-slate-800 mt-1">{{ $view['responsible'] ?? '—' }}</div>
              </div>
            </div>
          </div>

          <hr class="my-6 border-slate-200">

          <div class="bg-slate-50 rounded-lg p-4">
            <div class="text-center text-xl font-semibold text-slate-700 mb-2">Descripción</div>
            <div class="mt-2 text-base leading-relaxed whitespace-pre-line text-slate-800">
              {{ $view['description'] ?? '—' }}
            </div>
          </div>

          <hr class="my-6 border-slate-200">

          <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-slate-50 rounded-lg p-3 text-center">
              <div class="text-xs uppercase tracking-wide text-slate-500">Fecha creación</div>
              <div class="font-medium text-slate-800 mt-1">{{ $view['opened_date'] ?? '—' }}</div>
            </div>
            <div class="bg-slate-50 rounded-lg p-3 text-center">
              <div class="text-xs uppercase tracking-wide text-slate-500">Creador</div>
              <div class="font-medium text-slate-800 mt-1">{{ $view['opened_by'] ?? '—' }}</div>
            </div>
            <div class="bg-slate-50 rounded-lg p-3 text-center">
              <div class="text-xs uppercase tracking-wide text-slate-500">Fecha cierre</div>
              <div class="font-medium text-slate-800 mt-1">{{ $view['closed_date'] ?? '—' }}</div>
            </div>
            <div class="bg-slate-50 rounded-lg p-3 text-center">
              <div class="text-xs uppercase tracking-wide text-slate-500">Cerrado por</div>
              <div class="font-medium text-slate-800 mt-1">{{ $view['closed_by'] ?? '—' }}</div>
            </div>
          </div>

          @if(!empty($view['closed_reason']))
          <div class="mt-6 bg-slate-50 rounded-lg p-4">
            <div class="text-center text-xl font-semibold text-slate-700 mb-2">Motivo de cierre</div>
            <div class="mt-2 text-base whitespace-pre-line text-slate-800">{{ $view['closed_reason'] ?? '—' }}</div>
          </div>
          @endif

          <hr class="my-6 border-slate-200">

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Archivos --}}
            <div class="border border-slate-200 rounded-xl p-4 relative" wire:key="files-{{ $view['id'] ?? 'x' }}">
              <div class="text-center text-lg font-semibold mb-3 text-slate-700">Archivos</div>

              <div class="relative">
                <button type="button"
                        class="absolute left-0 top-1/2 -translate-y-1/2 z-10 rounded-full p-2 bg-white/90 shadow-md hover:bg-white border border-slate-200 text-slate-600 hover:text-slate-800 disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="!filesCanLeft"
                        @click="scrollH($refs.filesWrap, -280)">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                  </svg>
                </button>

                <div x-ref="filesWrap" x-init="updateFilesBounds(); $nextTick(()=>updateFilesBounds());"
                     @scroll.debounce.50ms="updateFilesBounds()" @resize.window="updateFilesBounds()"
                     class="flex gap-4 overflow-x-auto scroll-smooth px-2 py-1 hide-scrollbar">
                  @forelse(($view['files'] ?? []) as $idx => $f)
                    @php
                      $url  = \Illuminate\Support\Facades\Storage::disk('public')->url($f['path'] ?? '');
                      $name = $f['original_name'] ?? basename($f['path'] ?? '');
                      $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                      $isImg = in_array($ext, ['jpg','jpeg','png','gif','webp','bmp','svg']);
                    @endphp

                    <a wire:key="view-file-{{ $view['id'] ?? 0 }}-{{ $idx }}"
                       href="{{ $url }}" target="_blank"
                       class="shrink-0 w-36 rounded-lg border border-slate-200 bg-white hover:shadow-md transition-all p-3 block">
                      <div class="h-24 w-full overflow-hidden rounded mb-2 flex items-center justify-center bg-slate-50">
                        @if($isImg)
                          <img src="{{ $url }}" alt="{{ $name }}" class="max-h-full max-w-full object-contain">
                        @else
                          <div class="text-4xl text-slate-400">📄</div>
                        @endif
                      </div>
                      <div class="text-xs font-medium text-slate-700 truncate" title="{{ $name }}">{{ $name }}</div>
                      <div class="text-xs text-slate-500 mt-1 uppercase">{{ $ext }}</div>
                    </a>
                  @empty
                    <div class="text-slate-500 text-sm py-8 text-center w-full">No hay archivos adjuntos</div>
                  @endforelse
                </div>

                <button type="button"
                        class="absolute right-0 top-1/2 -translate-y-1/2 z-10 rounded-full p-2 bg-white/90 shadow-md hover:bg-white border border-slate-200 text-slate-600 hover:text-slate-800 disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="!filesCanRight"
                        @click="scrollH($refs.filesWrap, 280)">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                  </svg>
                </button>
              </div>
            </div>

            {{-- Comentarios --}}
            <div class="border border-slate-200 rounded-xl p-4 relative" wire:key="comments-{{ $view['id'] ?? 'x' }}">
              <div class="text-center text-lg font-semibold mb-3 text-slate-700">Comentarios</div>

              <button type="button"
                      class="absolute right-3 top-12 rounded-full p-2 bg-white/90 shadow-md hover:bg-white border border-slate-200 text-slate-600 hover:text-slate-800 disabled:opacity-50 disabled:cursor-not-allowed"
                      :disabled="!commentsCanUp"
                      @click="scrollV($refs.commentsWrap, -140)">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                </svg>
              </button>

              <div x-ref="commentsWrap"
                   x-init="updateCommentsBounds(); $nextTick(()=>updateCommentsBounds());"
                   @scroll.debounce.50ms="updateCommentsBounds()" @resize.window="updateCommentsBounds()"
                   class="max-h-64 overflow-y-auto pr-1 space-y-3 py-1 hide-scrollbar">
                @forelse(($view['comments'] ?? []) as $idx => $c)
                  @php
                    $u = optional(\App\Models\User::find($c['user_id'] ?? null))->name ?? 'Usuario';
                    $when = \Carbon\Carbon::parse($c['created_at'] ?? now())->diffForHumans();
                  @endphp
                  <div wire:key="view-comment-{{ $view['id'] ?? 0 }}-{{ $idx }}"
                       class="rounded-lg border border-slate-200 bg-white p-3">
                    <div class="flex justify-between items-center">
                      <span class="text-xs font-medium text-slate-700">{{ $u }}</span>
                      <span class="text-xs text-slate-500">{{ $when }}</span>
                    </div>
                    <div class="text-sm mt-2 whitespace-pre-line text-slate-800">{{ $c['body'] ?? '' }}</div>
                  </div>
                @empty
                  <div class="text-slate-500 text-sm py-8 text-center">No hay comentarios</div>
                @endforelse
              </div>

              <button type="button"
                      class="absolute right-3 bottom-12 rounded-full p-2 bg-white/90 shadow-md hover:bg-white border border-slate-200 text-slate-600 hover:text-slate-800 disabled:opacity-50 disabled:cursor-not-allowed"
                      :disabled="!commentsCanDown"
                      @click="scrollV($refs.commentsWrap, 140)">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
              </button>
            </div>
          </div>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-4 border-t border-slate-200 flex justify-center bg-slate-50">
          <button class="rounded-xl px-8 py-3 text-white text-base font-medium shadow-md hover:shadow-lg transition-all"
                  style="background:linear-gradient(135deg,#176300,#005a0f)"
                  @click="open=false; $wire.closeView()">Cerrar</button>
        </div>
      </div>
    </div>
  </template>

  <style>
    .hide-scrollbar {
      -ms-overflow-style: none;
      scrollbar-width: none;
    }
    .hide-scrollbar::-webkit-scrollbar {
      display: none;
    }
    @media (max-width: 640px) {
      .fixed.inset-0 { padding: 1rem; }
      .max-w-5xl { width: 100%; max-height: 95vh; }
      .grid-cols-2 { grid-template-columns: 1fr; }
      .px-4 { padding-left: 1rem; padding-right: 1rem; }
      .px-6 { padding-left: 1.25rem; padding-right: 1.25rem; }
    }
  </style>
</div>

  {{-- JS helpers --}}
  @push('scripts')
  <script>
  function chatPage(){
    return {
      lastHeight: 0,
      shouldStick: true,
      _incHandler: null,

      init(){
        const box = this.$refs.scrollBox;

        this.$nextTick(() => this.scrollToBottom(true));

        box.addEventListener('scroll', () => {
          const nearBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 60;
          this.shouldStick = nearBottom;
        });

        setInterval(() => {
          if (document.visibilityState === 'visible') {
            this.$wire.loadMessages();
          }
        }, 5000);

        Livewire.hook('message.processed', () => {
          if (this.shouldStick) this.scrollToBottom(false);
          this.installIncidentHandlers();
        });

        this.installIncidentHandlers();

        // Ya lo tenías: recibe el código y llama al método Livewire
        window.addEventListener('open-incident', (e) => {
          const code = e?.detail?.code || '';
          this.$wire.openIncidentFromCode(code);
        });
      },

      scrollToBottom(force){
        const box = this.$refs.scrollBox;
        if (force) {
          box.scrollTop = box.scrollHeight;
        } else {
          box.scrollTo({ top: box.scrollHeight, behavior: 'smooth' });
        }
      },

      // ====== NUEVO: delegación de clicks dentro del chat ======
      installIncidentHandlers(){
        const box = this.$refs.scrollBox;

        // evita múltiples handlers
        if (this._incHandler) box.removeEventListener('click', this._incHandler);

        this._incHandler = (e) => {
          // busca el elemento clickeado más cercano con enlace/texto
          const t = e.target.closest('a, button, span, div');
          if (!t || !box.contains(t)) return;

          // 1) si trae data-*, úsalo
          let code = t.getAttribute('data-code') || t.getAttribute('data-inc') || '';

          // 2) si trae href especial (#inc:INC000123), úsalo
          if (!code) {
            const href = t.getAttribute('href') || '';
            const mh = href.match(/#inc:([A-Za-z]+-?\d{3,})/);
            if (mh) code = mh[1];
          }

          // 3) si no, intenta extraer del texto del enlace
          if (!code) {
            const txt = (t.textContent || '').toUpperCase();
            const m = txt.match(/INC-?\d{3,}/); // acepta INC000123 o INC-000123
            if (m) code = m[0];
          }

          if (code) {
            e.preventDefault();
            // dispara el evento global que ya escuchamos arriba
            window.dispatchEvent(new CustomEvent('open-incident', { detail: { code } }));
          }
        };

        box.addEventListener('click', this._incHandler);
      },
    }
  }
</script>
  @endpush
</div>
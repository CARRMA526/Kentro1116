<div class="space-y-4">
    {{-- Controles --}}
    <div class="flex flex-col md:flex-row md:items-center gap-3">
        <div class="flex-1">
            <input type="text"
                   placeholder="Buscar por pregunta o respuesta…"
                   wire:model.live.debounce.300ms="search"
                   class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500" />
        </div>

        <div class="flex items-center gap-2">
            <select wire:model.live="flow_id"
                    class="rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                <option value="">Todos los procesos</option>
                @foreach($flows as $f)
                    <option value="{{ $f['id'] }}">{{ $f['name'] }}</option>
                @endforeach
            </select>

            <select wire:model.live="warehouse_id"
                    class="rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                <option value="">Todos los almacenes</option>
                @foreach($warehouses as $w)
                    @if(strpos($w['name'], 'Proyectos') === false)
                    <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
                    @endif
                @endforeach
            </select>

            <select wire:model="perPage"
                    class="rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                <option value="10">10 por página</option>
                <option value="25">25 por página</option>
                <option value="50">50 por página</option>
            </select>

           
                <button type="button" class="btn-primary rounded-xl px-4 py-2"
                        wire:click="openCreate">
                    Nueva FAQ
                </button>
            
        </div>
    </div>

    {{-- Grid de tarjetas --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($rows as $faq)
            <div class="border rounded-lg shadow-sm bg-white p-4 flex flex-col">
                <div class="flex items-center justify-between mb-2">
                    <div class="flex flex-wrap gap-2">
                        <span class="text-xs font-semibold px-2 py-1 rounded-full bg-gray-100 text-gray-700">
                            {{ $faq->process?->name ?? '—' }}
                        </span>
                        @if($faq->warehouse)
                            <span class="text-xs px-2 py-1 rounded-full bg-gray-100 text-gray-700">
                                {{ $faq->warehouse->name }}
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 text-gray-500">
                        <button class="text-emerald-700 hover:opacity-80"
                                wire:click="openView({{ $faq->id }})" title="Ver">👁</button>

                        @if(auth()->user()->id == $faq->created_by || auth()->user()->hasRole('root'))
                            <button class="hover:text-emerald-700"
                                    wire:click="openEdit({{ $faq->id }})" title="Editar">✎</button>
                        @endif

                        @role('root')
                            <button class="text-red-600 hover:text-red-700"
                                    onclick="confirm('¿Eliminar esta FAQ?') || event.stopImmediatePropagation()"
                                    wire:click="delete({{ $faq->id }})" title="Eliminar">🗑</button>
                        @endrole
                    </div>
                </div>

                <h3 class="font-bold text-lg text-gray-800 mb-1">{{ $faq->question }}</h3>
                <p class="text-gray-700 line-clamp-3">{{ $faq->answer }}</p>
            </div>
        @empty
            <div class="col-span-full text-center p-10 border rounded-lg text-slate-500">
                No hay resultados
            </div>
        @endforelse
    </div>

    {{-- Paginación --}}
    <div>
        {{ $rows->onEachSide(1)->links() }}
    </div>

    {{-- ===== Modal Crear/Editar ===== --}}
    <div x-data="{ open: @entangle('modalOpen').live }" x-cloak>
    <template x-teleport="body">
        <div x-show="open" x-transition.opacity class="fixed inset-0 z-[9999]">
            <div class="absolute inset-0 bg-black/50" @click="open=false"></div>

            <div class="relative mx-auto mt-16 w-full max-w-3xl rounded-2xl bg-white p-6 shadow-xl
                        max-h-[85vh] overflow-y-auto"
                 @click.stop x-trap.noscroll="open" style="z-index:100000;">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">
                        {{ $editingId ? 'Editar FAQ' : 'Nueva FAQ' }}
                    </h3>
                    <button class="text-slate-500 hover:text-slate-700" @click="open=false">✕</button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Pregunta</label>
                        <input type="text" wire:model.defer="question"
                               class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                        @error('question') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Proceso</label>
                        <select wire:model.defer="form_flow_id"
                                class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Seleccione un proceso…</option>
                            @foreach($flows as $f)
                                <option value="{{ $f['id'] }}">{{ $f['name'] }}</option>
                            @endforeach
                        </select>
                        @error('form_flow_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Almacén</label>
                        <select wire:model.defer="form_warehouse_id"
                                class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Seleccione almacén…</option>
                            @foreach($warehouses as $w)
                                @if(strpos($w['name'], 'Edificio') === false)
                                <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
                                @endif
                            @endforeach
                        </select>
                        @error('form_warehouse_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-700">Respuesta</label>
                        <textarea rows="6" wire:model.defer="answer"
                                  class="mt-1 w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500"></textarea>
                        @error('answer') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Imágenes Pregunta --}}
                    <div class="md:col-span-2 border-t pt-4">
                        <p class="font-semibold mb-2">Fotos de la <span class="text-emerald-700">Pregunta</span> (hasta 3)</p>
                        <input type="file" multiple accept="image/*" wire:model="qImages"
                               class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                        @error('qImages') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        @error('qImages.*') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        <div wire:loading wire:target="qImages" class="text-xs text-slate-500 mt-1">Subiendo…</div>
                    </div>

                    {{-- Imágenes Respuesta --}}
                    <div class="md:col-span-2">
                        <p class="font-semibold mb-2">Fotos de la <span class="text-emerald-700">Respuesta</span> (hasta 3)</p>
                        <input type="file" multiple accept="image/*" wire:model="aImages"
                               class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                        @error('aImages') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        @error('aImages.*') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        <div wire:loading wire:target="aImages" class="text-xs text-slate-500 mt-1">Subiendo…</div>
                    </div>
                    <div class="md:col-span-2">
  <p class="font-semibold mb-2">Documento (opcional)</p>
  <input type="file"
         accept=".pdf,.doc,.docx,.xls,.xlsx,.txt"
         wire:model="docFile"
         class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
  <p class="text-xs text-slate-500 mt-1">Máx 20 MB. Formatos: PDF, DOC(X), XLS(X), TXT.</p>
  @error('docFile') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
  <div wire:loading wire:target="docFile" class="text-xs text-slate-500 mt-1">Subiendo…</div>
</div>
                </div>

                <div class="mt-5 flex items-center justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="open=false">Cancelar</button>
                    <button type="button" class="btn-primary rounded-xl px-4 py-2"
                            wire:click="save" wire:loading.attr="disabled">
                        Guardar
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
   

    {{-- ===== Modal Ver (detalle + comentarios) ===== --}}

    <div x-data="{ open: @entangle('viewOpen').live }" x-cloak>
    <template x-teleport="body">
        <div x-show="open" x-transition.opacity class="fixed inset-0 z-[9999]">
            <div class="absolute inset-0 bg-black/50" @click="open=false"></div>

            <div class="relative mx-auto mt-12 w-full max-w-4xl rounded-2xl bg-white p-6 shadow-xl
                        max-h-[85vh] overflow-y-auto"
                 @click.stop x-trap.noscroll="open" style="z-index:100000;">
                <!-- ...contenido del modal... -->
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h2 class="text-2xl font-bold text-emerald-800">
                            {{ $viewing?->question }}
                        </h2>
                        <div class="flex flex-wrap gap-2 mt-2 text-xs">
                            <span class="px-2 py-1 rounded-full bg-gray-100 text-gray-700">
                                {{ $viewing?->process?->name ?? '—' }}
                            </span>
                            @if($viewing?->warehouse)
                                <span class="px-2 py-1 rounded-full bg-gray-100 text-gray-700">
                                    {{ $viewing?->warehouse?->name }}
                                </span>
                            @endif
                            @if($viewing?->author)
                                <span class="px-2 py-1 rounded-full bg-gray-100 text-gray-700">
                                    Autor: {{ $viewing?->author?->name }}
                                </span>
                            @endif
                            <span class="px-2 py-1 rounded-full bg-gray-100 text-gray-700">
                                {{ optional($viewing?->created_at)->format('d/m/Y H:i') }}
                            </span>
                        </div>
                    </div>

                    <button class="text-slate-500 hover:text-slate-700" @click="open=false">✕</button>
                </div>

                <div class="grid md:grid-cols-2 gap-6">
                    <section>
                        <h3 class="font-semibold text-lg mb-2">Pregunta</h3>
                        <p class="text-gray-800">{{ $viewing?->answer ? $viewing?->question : '' }}</p>
                        <div class="grid grid-cols-3 gap-2 mt-3">
  @foreach(($viewing?->question_images ?? []) as $src)
    <img
      src="{{ asset('storage/'.$src) }}"
      class="w-full h-24 object-cover rounded cursor-zoom-in"
      @click="$dispatch('img-preview', { src: '{{ asset('storage/'.$src) }}' })"
    />
  @endforeach
</div>
                    </section>

                    <section>
                        <h3 class="font-semibold text-lg mb-2">Respuesta</h3>
                        <p class="text-gray-800 whitespace-pre-line">{{ $viewing?->answer }}</p>
                        <div class="grid grid-cols-3 gap-2 mt-3">
  @foreach(($viewing?->answer_images ?? []) as $src)
    <img
      src="{{ asset('storage/'.$src) }}"
      class="w-full h-24 object-cover rounded cursor-zoom-in"
      @click="$dispatch('img-preview', { src: '{{ asset('storage/'.$src) }}' })"
    />
  @endforeach
</div>
                    </section>
                </div>
                @if(!empty($viewing?->document_path))
  <div class="mt-4">
    <a href="{{ asset('storage/'.$viewing->document_path) }}"
       class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-slate-700 hover:bg-slate-50"
       target="_blank" rel="noopener">
      📎 Descargar documento
    </a>
  </div>
@endif

                <hr class="my-6">

                <section>
  <h3 class="font-semibold text-lg mb-3">Comentarios</h3>

  {{-- LISTA con scroll --}}
  <div class="space-y-3 mb-4 max-h-[20vh] overflow-y-auto pr-1">
    @php $cmts = $viewing?->comments ?? []; @endphp
    @forelse($cmts as $c)
      <div class="border rounded p-3">
        <div class="text-sm text-gray-600 mb-1">
          {{ $c['user_name'] ?? 'Usuario' }}
          <span class="opacity-70">• {{ \Carbon\Carbon::parse($c['created_at'] ?? now())->format('d/m/Y H:i') }}</span>
        </div>
        <div class="text-gray-800 whitespace-pre-line">{{ $c['text'] ?? '' }}</div>
      </div>
    @empty
      <div class="text-gray-500 text-sm">Sin comentarios aún.</div>
    @endforelse
  </div>

  {{-- caja de comentario “pegada” abajo --}}
  <div class="sticky bottom-0 flex gap-2 bg-white pt-2">
    <input type="text" wire:model.defer="newComment"
           class="flex-1 rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500"
           placeholder="Escribe un comentario…">
    <button class="btn-primary rounded-xl px-4 py-2"
            wire:click="addComment({{ $viewing?->id ?? 0 }})">
      Comentar
    </button>
  </div>
</section>
            </div>
        </div>
    </template>
</div>
   {{-- Modal global de previsualización de imagen --}}
<div x-data="{ open:false, src:null }" @img-preview.window="src = $event.detail.src; open = true" x-cloak>
  <template x-teleport="body">
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-[10000] flex items-center justify-center">
      <div class="absolute inset-0 bg-black/70" @click="open=false"></div>

      <div class="relative z-10 max-w-5xl w-[92vw] max-h-[88vh] p-2">
        <button
          class="absolute -top-3 -right-3 md:top-0 md:right-0 rounded-full bg-white/90 text-slate-800 hover:bg-white p-2 shadow"
          @click="open=false" aria-label="Cerrar">✕</button>

        <img :src="src" alt="preview" class="block w-full max-h-[84vh] object-contain rounded-xl bg-black/10"/>
      </div>
    </div>
  </template>
</div>
</div>

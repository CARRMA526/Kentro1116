

<x-slot name="header">
  <div class="flex items-center gap-3">
   
    
    <span class="font-semibold">Nuevo curso</span>
    <span class="opacity-60">—</span>
     <a href="{{ route('trainings.index') }}" style="border: 1px solid white; border-radius: 8px;" >
      <span class="text-xl">&nbsp;←</span> Volver &nbsp;
    </a>
  </div>
</x-slot>

<div class="px-4 sm:px-6 lg:px-8 py-6">
  @if (session('error'))
    <div class="mb-4 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 p-3">
      {{ session('error') }}
    </div>
  @endif


  <div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-2xl border shadow-soft p-6">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        {{-- Columna izquierda (datos curso) --}}
        <div class="lg:col-span-5">
          <div class="space-y-5">
            <div>
              <label class="block text-sm font-medium text-slate-700">Título</label>
              <input type="text" class="mt-1 w-full rounded-lg border-slate-300"
                     wire:model.defer="title">
              @error('title') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="block text-sm font-medium text-slate-700">Descripción</label>
              <textarea rows="7" class="mt-1 w-full rounded-lg border-slate-300"
                        wire:model.defer="description"></textarea>
              @error('description') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
              <label class="block text-sm font-medium text-slate-700">Portada (opcional)</label>
              <input type="file" class="mt-1 w-full" wire:model="cover" accept="image/*">
              @error('cover') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror>

              @if($cover)
                <div class="mt-3">
                  <img src="{{ $cover->temporaryUrl() }}" class="max-h-64 w-full object-cover rounded-lg border">
                </div>
              @endif
            </div>

            <div>
              <label class="block text-sm font-medium text-slate-700">¿Quiénes pueden ver este curso?</label>
              <select multiple class="mt-1 w-full rounded-lg border-slate-300" wire:model="visible_roles" size="8">
                @foreach(\Spatie\Permission\Models\Role::query()->orderBy('name')->pluck('name') as $r)
                  @if($r !== 'root')
                    <option value="{{ $r }}">{{ $r }}</option>
                  @endif
                @endforeach
              </select>
              <p class="text-xs text-slate-500 mt-1">Déjalo vacío para que sea público (todos los roles).</p>
              @error('visible_roles') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
            </div>
          </div>
        </div>

        {{-- Columna derecha (lecciones) --}}
        <div class="lg:col-span-7">
          <div class="flex items-center justify-between">
            <h3 class="font-semibold text-slate-800">Lecciones del curso</h3>
            <button type="button" class="px-3 py-2 rounded-lg text-white"
                    style="background:linear-gradient(135deg,#176300,#005a0f)"
                    wire:click="addLesson">
              + Agregar lección
            </button>
          </div>

          <div class="mt-5 space-y-5">
            @foreach($lessons as $i => $row)
              <div class="rounded-xl border p-5 bg-slate-50">
                <div class="flex items-center justify-between mb-3">
                  <div class="text-slate-700 font-medium">
                    Lección #{{ $row['position'] }}
                  </div>
                  <div class="flex gap-2">
                    <button type="button" class="px-2 py-1 rounded border" wire:click="moveUp({{ $i }})">↑</button>
                    <button type="button" class="px-2 py-1 rounded border" wire:click="moveDown({{ $i }})">↓</button>
                    <button type="button" class="px-2 py-1 rounded border text-rose-600" wire:click="removeLesson({{ $i }})">Eliminar</button>
                  </div>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                  <div>
                    <label class="block text-xs text-slate-600">Título</label>
                    <input type="text" class="w-full rounded-lg border-slate-300"
                           wire:model.defer="lessons.{{ $i }}.title">
                    @error("lessons.$i.title") <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
                  </div>
                  <div>
                    <label class="block text-xs text-slate-600">Tipo</label>
                    <select class="w-full rounded-lg border-slate-300"
                            wire:model.live="lessons.{{ $i }}.kind">
                      <option value="video">Video</option>
                      <option value="pdf">PDF</option>
                    </select>
                  </div>

                  <div class="md:col-span-2">
                    <label class="block text-xs text-slate-600">Descripción (opcional)</label>
                    <textarea rows="3" class="w-full rounded-lg border-slate-300"
                              wire:model.defer="lessons.{{ $i }}.description"></textarea>
                    @error("lessons.$i.description") <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
                  </div>

                  {{-- Contenido según tipo --}}
                  @if(($row['kind'] ?? 'video') === 'pdf')
                    <div class="md:col-span-2">
                      <label class="block text-xs text-slate-600">Archivo PDF</label>
                      <input type="file" class="w-full"
                             wire:model="lessons.{{ $i }}.file" accept="application/pdf">
                      @error("lessons.$i.file")
                        <p class="text-rose-600 text-sm mt-1">
                          {{ str_contains($message,'failed to upload')
                              ? 'No se pudo subir el archivo PDF. Verifica el tamaño (máx. 20 MB) y vuelve a intentarlo.'
                              : $message }}
                        </p>
                      @enderror
                    </div>
                  @else
                    <div>
                      <label class="block text-xs text-slate-600">Origen del video</label>
                      <select class="w-full rounded-lg border-slate-300"
                              wire:model.live="lessons.{{ $i }}.source">
                        <option value="upload">Subir archivo</option>
                        <option value="url">URL externa (YouTube, Vimeo)</option>
                      </select>
                    </div>

                    @if(($row['source'] ?? 'upload') === 'upload')
                      <div>
                        <label class="block text-xs text-slate-600">Archivo de video</label>
                        <input type="file" class="w-full"
                               wire:model="lessons.{{ $i }}.file"
                               accept="video/*" wire:loading.attr="disabled">
                        @error("lessons.$i.file")
                          <p class="text-rose-600 text-sm mt-1">
                            {{ str_contains($message,'failed to upload')
                                ? 'No se pudo subir el archivo de video. Revisa que no supere el tamaño permitido y que el formato sea válido (MP4, MOV, AVI, MKV).'
                                : $message }}
                          </p>
                        @enderror
                      </div>
                    @else
                      <div class="md:col-span-2">
                        <label class="block text-xs text-slate-600">URL del video</label>
                        <input type="url" class="w-full rounded-lg border-slate-300"
                               wire:model.defer="lessons.{{ $i }}.url"
                               placeholder="https://www.youtube.com/watch?v=...">
                        @error("lessons.$i.url") <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
                      </div>
                    @endif
                  @endif
                </div>
              </div>
            @endforeach
          </div>

          <div class="mt-8 flex justify-end">
            <button type="button" class="px-6 py-3 rounded-lg text-white"
                    wire:click="save"
                    style="background:linear-gradient(135deg,#176300,#005a0f)">
              Guardar curso
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

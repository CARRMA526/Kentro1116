<div class="space-y-6">
  <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
    <div>
      <label class="text-sm text-slate-600">Código</label>
      <input type="text" wire:model.defer="form.code" class="w-full rounded-lg border-slate-300">
      @error('form.code') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
      <label class="text-sm text-slate-600">Nombre</label>
      <input type="text" wire:model.defer="form.name" class="w-full rounded-lg border-slate-300">
      @error('form.name') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>
     <div>
      <label class="text-sm text-slate-600">Estado</label>
      <select wire:model.defer="form.status" class="w-full rounded-lg border-slate-300">
        <option value="Apagado">Apagado</option>
        <option value="Prendido">Prendido</option>
        <option value="Modificado">Modificado</option>
        <option value="No instalado">No instalado</option>
      </select>
      @error('form.status') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>
      <div class="md:col-span-1">
      <label class="text-sm text-slate-600">Foto del módulo</label>
      <div class="flex flex-col sm:flex-row sm:items-center gap-4 mt-1">
        <div class="w-28 h-28 border border-dashed border-slate-300 rounded-lg flex items-center justify-center overflow-hidden bg-slate-50">
          @if($photo)
            <img src="{{ $photo->temporaryUrl() }}" alt="Nueva foto" class="w-full h-full object-cover">
          @elseif(!empty($form['photo_path']))
            <img src="{{ $form['photo_path'] }}" alt="Foto actual" class="w-full h-full object-cover">
          @else
            <span class="text-xs text-slate-400 text-center px-2">Sin foto</span>
          @endif
        </div>
        <div class="space-y-2 flex-1">
          <input type="file" wire:model="photo" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:bg-slate-700 file:text-white">
          <p class="text-xs text-slate-500">Formatos JPG, PNG o WEBP. Máx 2 MB.</p>
          <div class="flex flex-wrap gap-3 text-xs">
            @if(!empty($form['photo_path']))
              <a href="{{ $form['photo_path'] }}" class="text-sky-600 hover:underline" target="_blank">Ver foto actual</a>
            @endif
            @if($photo)
              <a href="{{ $photo->temporaryUrl() }}" class="text-sky-600 hover:underline" target="_blank">Vista previa</a>
            @endif
            @if($photo || !empty($form['photo_path']))
              <button type="button" wire:click="removePhoto" class="text-rose-600 hover:underline">Quitar foto</button>
            @endif
          </div>
        </div>
      </div>
      @error('photo') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>
  </div>

  <div>
    <label class="text-sm text-slate-600">Descripción</label>
    <textarea rows="3" wire:model.defer="form.description" class="w-full rounded-lg border-slate-300"></textarea>
    @error('form.description') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
  </div>


    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  {{-- Adjuntos --}}
  <div class="border-t border-slate-200 pt-6">
    <div class="flex items-start justify-between gap-3">
      <div>
        <p class="text-sm font-semibold text-slate-700">Adjuntos</p>
        <p class="text-xs text-slate-500">Sube documentos de soporte y describe cambios o versiones.</p>
      </div>
      <button type="button" wire:click="addAttachment" class="px-3 py-1.5 rounded-lg text-sm bg-slate-800 text-white hover:bg-slate-900">Agregar adjunto</button>
    </div>
    <div class="mt-4 space-y-4">
      @forelse($form['attachments'] ?? [] as $index => $attachment)
        <div class="rounded-xl border border-slate-200 p-4 space-y-3" wire:key="attachment-{{ $attachment['uid'] ?? $index }}">
          <div class="flex items-center justify-between text-xs text-slate-500">
            <span>{{ $attachment['filename'] ?: 'Adjunto #'.($index + 1) }}</span>
            <button type="button" wire:click="removeAttachment({{ $index }})" class="text-rose-600 hover:underline">Quitar</button>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div class="md:col-span-2">
              <label class="text-sm text-slate-600">Archivo</label>
              <input type="file" wire:model="form.attachments.{{ $index }}.file" accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.rar,.jpg,.jpeg,.png,.webp" class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:bg-slate-700 file:text-white">
              @if(!empty($attachment['url']))
                <a href="{{ $attachment['url'] }}" target="_blank" class="text-xs text-sky-600 hover:underline mt-1 inline-block">Descargar actual</a>
              @endif
              @error("form.attachments.$index.file") <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
              <label class="text-sm text-slate-600">Nombre visible</label>
              <input type="text" wire:model.defer="form.attachments.{{ $index }}.filename" class="w-full rounded-lg border-slate-300">
              @error("form.attachments.$index.filename") <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
              <label class="text-sm text-slate-600">Versión</label>
              <input type="text" wire:model.defer="form.attachments.{{ $index }}.version" class="w-full rounded-lg border-slate-300">
              @error("form.attachments.$index.version") <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-2">
              <label class="text-sm text-slate-600">Descripción</label>
              <textarea rows="2" wire:model.defer="form.attachments.{{ $index }}.description" class="w-full rounded-lg border-slate-300"></textarea>
              @error("form.attachments.$index.description") <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-3">
              <label class="text-sm text-slate-600">Nota interna</label>
              <textarea rows="2" wire:model.defer="form.attachments.{{ $index }}.note" class="w-full rounded-lg border-slate-300"></textarea>
              @error("form.attachments.$index.note") <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
          </div>
        </div>
      @empty
        <p class="text-sm text-slate-500">Todavía no hay adjuntos para este módulo.</p>
      @endforelse
    </div>
  </div>

  {{-- Tests --}}
  <div class="border-t border-slate-200 pt-6">
    <div class="flex items-start justify-between gap-3">
      <div>
        <p class="text-sm font-semibold text-slate-700">Tests / Evidencias</p>
        <p class="text-xs text-slate-500">Documenta las pruebas realizadas y su versión.</p>
      </div>
      <button type="button" wire:click="addTest" class="px-3 py-1.5 rounded-lg text-sm bg-slate-800 text-white hover:bg-slate-900">Agregar test</button>
    </div>
    <div class="mt-4 space-y-4">
      @forelse($form['tests'] ?? [] as $index => $test)
        <div class="rounded-xl border border-slate-200 p-4 space-y-3" wire:key="test-{{ $test['uid'] ?? $index }}">
          <div class="flex items-center justify-between text-xs text-slate-500">
            <span>{{ $test['filename'] ?: 'Test #'.($index + 1) }}</span>
            <button type="button" wire:click="removeTest({{ $index }})" class="text-rose-600 hover:underline">Quitar</button>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
              <label class="text-sm text-slate-600">Archivo</label>
              <input type="file" wire:model="form.tests.{{ $index }}.file" accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.rar,.jpg,.jpeg,.png,.webp" class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:bg-slate-700 file:text-white">
              @if(!empty($test['url']))
                <a href="{{ $test['url'] }}" target="_blank" class="text-xs text-sky-600 hover:underline mt-1 inline-block">Descargar actual</a>
              @endif
              @error("form.tests.$index.file") <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
              <label class="text-sm text-slate-600">Nombre visible</label>
              <input type="text" wire:model.defer="form.tests.{{ $index }}.filename" class="w-full rounded-lg border-slate-300">
              @error("form.tests.$index.filename") <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
              <label class="text-sm text-slate-600">Versión</label>
              <input type="text" wire:model.defer="form.tests.{{ $index }}.version" class="w-full rounded-lg border-slate-300">
              @error("form.tests.$index.version") <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-4">
              <label class="text-sm text-slate-600">Descripción</label>
              <textarea rows="2" wire:model.defer="form.tests.{{ $index }}.description" class="w-full rounded-lg border-slate-300"></textarea>
              @error("form.tests.$index.description") <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
          </div>
        </div>
      @empty
        <p class="text-sm text-slate-500">Sin tests registrados todavía.</p>
      @endforelse
    </div>
  </div>
    </div>

  {{-- Notas --}}
  <div class="border-t border-slate-200 pt-6">
    <div class="flex items-start justify-between gap-3">
      <div>
        <p class="text-sm font-semibold text-slate-700">Notas rápidas</p>
        <p class="text-xs text-slate-500">Usa notas para registrar acuerdos o pendientes.</p>
      </div>
      <button type="button" wire:click="addNote" class="px-3 py-1.5 rounded-lg text-sm bg-slate-800 text-white hover:bg-slate-900">Agregar nota</button>
    </div>
    <div class="mt-4 space-y-4">
      @forelse($form['notes'] ?? [] as $index => $note)
        <div class="rounded-xl border border-slate-200 p-4 space-y-2" wire:key="note-{{ $note['uid'] ?? $index }}">
          <div class="flex items-center justify-between text-xs text-slate-500">
            <span>
              @if(!empty($note['created_at']))
                {{ \Illuminate\Support\Carbon::parse($note['created_at'])->format('d/m/Y H:i') }}
              @else
                Nueva nota
              @endif
            </span>
            <button type="button" wire:click="removeNote({{ $index }})" class="text-rose-600 hover:underline">Quitar</button>
          </div>
          <textarea rows="2" wire:model.defer="form.notes.{{ $index }}.note" class="w-full rounded-lg border-slate-300"></textarea>
          @error("form.notes.$index.note") <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
      @empty
        <p class="text-sm text-slate-500">Aún no se agregan notas.</p>
      @endforelse
    </div>
  </div>
</div>

<div class="p-6 space-y-5">

    {{-- Header + breadcrumbs --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Documentos — {{ $project->name }}</h1>
            <div class="text-sm">
                <a href="{{ route('projects.docs', ['project'=>$project->slug]) }}"
                   class="text-emerald-700 hover:underline">Raíz</a>
                @foreach($breadcrumbs as $bc)
                    <span class="text-slate-400"> / </span>
                    <a href="{{ route('projects.docs', ['project'=>$project->slug, 'node'=>$bc['id']]) }}"
                       class="text-emerald-700 hover:underline">{{ $bc['name'] }}</a>
                @endforeach
            </div>
        </div>

        <a href="{{ route('projects.docs.index') }}"
           class="inline-flex items-center px-3 py-2 rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm">
            ← Volver a proyectos
        </a>
    </div>

    {{-- Acciones: Nueva carpeta + Subir archivos --}}
    <div class="grid gap-4 md:grid-cols-3">

        {{-- Subir archivos --}}
        <div class="flex-1 min-w-[280px]">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Subir archivos</label>
            <div class="border-2 border-dashed border-slate-300 rounded-lg p-3 bg-white/70">
                <input type="file" multiple wire:model="uploads"
                       class="block w-full text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-emerald-600 file:px-3 file:py-2 file:text-white hover:file:bg-emerald-700" />
                <div wire:loading wire:target="uploads" class="text-xs text-slate-500 mt-1">Subiendo…</div>
                @error('uploads.*') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror

                @if(count($uploads) > 0)
                    <button
                        wire:click="confirmUpload"
                        class="mt-2 px-3 py-2 rounded-md bg-emerald-600 text-white text-sm hover:bg-emerald-700"
                        wire:loading.attr="disabled"
                        wire:target="confirmUpload,uploads">
                        Confirmar subida
                    </button>
                @endif
            </div>
        </div>

        <div class="flex items-end gap-2"></div>

        {{-- Nueva carpeta --}}
        <div class="flex items-end gap-2">
            <div class="flex-1">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Nueva carpeta</label>
                <input type="text"
                       wire:model.defer="newFolderName"
                       placeholder="Nombre de carpeta"
                       class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                       wire:keydown.enter="createFolder">
                @error('newFolderName') <div class="text-red-600 text-xs mt-1">{{ $message }}</div> @enderror
            </div>
            <button wire:click="createFolder"
                    class="px-3 py-2 rounded-md bg-emerald-600 text-white text-sm hover:bg-emerald-700">
                Crear
            </button>
        </div>

    </div>

    {{-- Listado --}}
    @php /** @var \Illuminate\Support\Collection $items */ @endphp
    @if($items->isEmpty())
        <div class="rounded-lg border border-slate-200 bg-white p-4 text-slate-600">
            No hay elementos aquí.
        </div>
    @else
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
            @foreach($items as $it)
                <div class="rounded-xl border border-slate-200 bg-white p-4 hover:shadow-sm transition" wire:key="doc-{{ $it->id }}">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-md flex items-center justify-center
                            {{ $it->type === 'folder' ? 'bg-emerald-50 border border-emerald-200' : 'bg-slate-50 border border-slate-200' }}">
                            {{ $it->type === 'folder' ? '📁' : '📄' }}
                        </div>

                        {{-- CONTENIDO --}}
                        <div class="min-w-0 flex-1">
                            {{-- NOMBRE: completo, con wrap --}}
                            <div class="font-medium text-slate-800 whitespace-normal break-words" title="{{ $it->name }}">
                                @if($it->type === 'folder')
                                    <a href="{{ route('projects.docs', ['project'=>$project->slug, 'node'=>$it->id]) }}"
                                       class="hover:underline">{{ $it->name }}</a>
                                @else
                                    {{ $it->name }}
                                @endif
                            </div>

                            {{-- METADATOS + Acciones --}}
                            <div class="text-xs text-slate-500 mt-0.5">
                                @if($it->type === 'file')
                                    @php($ext = strtoupper(pathinfo($it->name, PATHINFO_EXTENSION)))
                                    {{ $ext ?: 'ARCHIVO' }} ·
                                    {{ app(\App\Livewire\Projects\DocumentsIndex::class)->humanSize($it->size) }} ·
                                    {{ $it->updated_at?->diffForHumans() }}
                                    @if(isset($it->creator))
                                        · subido por {{ $it->creator?->name ?? '—' }}
                                    @endif

                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <a href="{{ route('projects.docs.download', ['project'=>$project->slug, 'node'=>$it->id]) }}"
                                           class="px-2 py-1 rounded border text-slate-700 hover:bg-slate-50">Descargar</a>
                                        <button wire:click="startRename({{ $it->id }})"
                                                class="px-2 py-1 rounded border text-slate-700 hover:bg-slate-50">Renombrar</button>
                                        <button wire:click="askDelete({{ $it->id }})"
                                                class="px-2 py-1 rounded border text-red-700 hover:bg-red-50">Eliminar</button>
                                    </div>
                                @else
                                    Carpeta · {{ $it->updated_at?->diffForHumans() }}
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <button wire:click="startRename({{ $it->id }})"
                                                class="px-2 py-1 rounded border text-slate-700 hover:bg-slate-50">Renombrar</button>
                                        <button wire:click="askDelete({{ $it->id }})"
                                                class="px-2 py-1 rounded border text-red-700 hover:bg-red-50">Eliminar</button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Modal: Renombrar --}}
    @if($renameId)
        <div class="fixed inset-0 bg-black/30 flex items-center justify-center z-50">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-5">
                <div class="text-lg font-semibold mb-3">Renombrar</div>
                <input type="text" wire:model.defer="renameName"
                       class="w-full border rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                       wire:keydown.enter="confirmRename">
                @error('renameName') <div class="text-red-600 text-xs mt-2">{{ $message }}</div> @enderror
                <div class="mt-4 flex justify-end gap-2">
                    <button wire:click="$set('renameId', null)" class="px-3 py-2 rounded-md border">Cancelar</button>
                    <button wire:click="confirmRename"
                            class="px-3 py-2 rounded-md bg-emerald-600 text-white"
                            wire:loading.attr="disabled"
                            wire:target="confirmRename">Guardar</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Eliminar --}}
    @if($confirmDeleteId)
        <div class="fixed inset-0 bg-black/30 flex items-center justify-center z-50">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-5">
                <div class="text-lg font-semibold mb-2">Eliminar</div>
                <div class="text-sm text-slate-600">
                    ¿Seguro que deseas eliminar
                    <span class="font-semibold text-slate-800">“{{ $confirmDeleteName }}”</span>?
                    Esta acción no se puede deshacer.
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button wire:click="$set('confirmDeleteId', null); $set('confirmDeleteName', null)"
                            class="px-3 py-2 rounded-md border">Cancelar</button>
                    <button wire:click="deleteConfirmed"
                            class="px-3 py-2 rounded-md bg-red-600 text-white"
                            wire:loading.attr="disabled"
                            wire:target="deleteConfirmed">Eliminar</button>
                </div>
            </div>
        </div>
    @endif
    <div class="text-xs text-slate-500 mt-2">
    * Para eliminar una carpeta debe estar vacía en el sistema .
</div>
</div>

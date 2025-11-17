<x-layouts.app>
    <div class="px-6 py-6 max-w-full">
        <div class="mx-auto max-w-7xl">
            {{-- Tarjeta principal similar a tu plataforma --}}
            <div class="bg-white rounded-2xl shadow-soft border border-slate-200 p-6">
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <h1 class="text-lg font-semibold text-slate-800">
                            @if(isset($project)) Tablero: {{ $project->name }} @else Tablero @endif
                        </h1>
                        <p class="text-sm text-slate-500 mt-1">Organiza las tareas y etapas del proyecto</p>
                    </div>

                    <div class="ml-auto flex items-center gap-3">
                        <a href="{{ route('projects.index') }}" class="text-sm text-slate-600 hover:underline">Volver a proyectos</a>

                        @if($authorized ?? false)
                            <button wire:click="openCreateMilestone"
                                    class="inline-flex items-center px-4 py-2 rounded-md bg-sky-600 text-white text-sm hover:bg-sky-700">
                                Nueva Etapa
                            </button>

                            <button wire:click="openCreateTask(null)"
                                    class="inline-flex items-center px-4 py-2 rounded-md bg-emerald-600 text-white text-sm hover:bg-emerald-700">
                                Nueva Tarea (Sin etapa)
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Aquí montamos el componente Livewire _si está autorizado_ --}}
                @if($authorized ?? false)
                    <livewire:projects.project-board :project="$project" />
                @else
                    <div class="py-12 text-center">
                        <p class="text-lg text-slate-700 mb-4">No tienes permisos para ver o modificar este proyecto.</p>
                        <a href="{{ route('projects.index') }}"
                           class="inline-block px-4 py-2 bg-sky-600 text-white rounded hover:bg-sky-700">
                            Volver al listado de proyectos
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
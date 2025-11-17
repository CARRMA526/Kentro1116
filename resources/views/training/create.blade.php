<x-app-layout>
  <x-slot name="header">
    <div class="flex items-center gap-3">
      <a href="{{ route('trainings.index') }}" class="text-slate-600 hover:text-slate-800 flex items-center gap-2">
        <span class="text-xl leading-none">←</span> Volver
      </a>
      <span class="opacity-60">—</span>
      <span class="font-semibold">Nuevo curso</span>
    </div>
  </x-slot>

  {{-- ancho amplio --}}
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8">
    <livewire:training.create />
  </div>
</x-app-layout>
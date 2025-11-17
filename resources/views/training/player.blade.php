<x-app-layout>
  <x-slot name="header">
    <div class="flex items-center gap-2">
      <a href="{{ route('trainings.index') }}" class="text-sm text-slate-600 hover:underline">&larr; Volver</a>
      <span class="text-xl font-semibold">{{ $training->title }}</span>
    </div>
  </x-slot>

  <div class="p-6">
    <div class="bg-white rounded-xl border p-4">
      <p class="text-slate-700">{{ $training->description }}</p>

      <div class="mt-4">
        <div class="font-semibold mb-2">Lecciones</div>
        <ol class="space-y-2 list-decimal list-inside">
          @foreach($training->lessons as $lesson)
            <li>{{ $lesson->title }} <span class="text-xs text-slate-500">({{ strtoupper($lesson->kind) }})</span></li>
          @endforeach
        </ol>
      </div>
    </div>
  </div>
</x-app-layout>
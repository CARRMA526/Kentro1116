<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <span class="text-xl font-semibold">Estados de pruebas</span>
        </div>
    </x-slot>

    <div class="p-6">
        @if(session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 text-emerald-800 px-4 py-2 border border-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        {{-- Aquí va el componente Livewire (como en el módulo anterior) --}}
        <livewire:admin.test-statuses-table />
    </div>
</x-app-layout>

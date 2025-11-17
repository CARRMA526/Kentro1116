<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <span class="text-xl font-semibold">Solicitud de Software</span>
        </div>
    </x-slot>

    <div class="p-6">
        <livewire:admin.software-requests />
    </div>
</x-app-layout>
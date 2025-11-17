<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <span class="text-xl font-semibold">Chat</span>
        </div>
    </x-slot>

    <div class="p-6">
        @livewire('admin.chat-room')
    </div>
</x-app-layout>
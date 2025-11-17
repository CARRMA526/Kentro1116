<x-app-layout>
    <x-slot name="header">{{ __('Perfil') }}</x-slot>

    <div class="p-6 space-y-6">
        {{-- Perfil --}}
        <div class="bg-white rounded-2xl shadow-soft border border-slate-200 p-6">
            @livewire('profile.update-profile-information-form')
        </div>

        {{-- Password --}}
        <div class="bg-white rounded-2xl shadow-soft border border-slate-200 p-6">
            @livewire('profile.update-password-form')
        </div>

        {{-- 2FA (si está habilitado) --}}
   

        {{-- Sesiones del navegador --}}
        <div class="bg-white rounded-2xl shadow-soft border border-slate-200 p-6">
            @livewire('profile.logout-other-browser-sessions-form')
        </div>

        {{-- Eliminar cuenta (si aplica) --}}
        @if (Laravel\Jetstream\Jetstream::hasAccountDeletionFeatures())
            <div class="bg-white rounded-2xl shadow-soft border border-slate-200 p-6">
                @livewire('profile.delete-user-form')
            </div>
        @endif
    </div>
</x-app-layout>

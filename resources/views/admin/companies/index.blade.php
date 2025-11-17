<x-app-layout>
  <x-slot name="header">
    <div class="flex items-center gap-3">
      <span class="text-xl font-semibold">Empresas</span>
    </div>
  </x-slot>

  <div class="p-6">
    <div class="bg-white rounded-2xl shadow-soft border border-slate-200">
      <livewire:admin.companies-table />
    </div>
  </div>
</x-app-layout>
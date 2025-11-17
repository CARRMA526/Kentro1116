@props([
    'open' => 'open',
    'maxWidth' => '2xl',
    'title' => '',
])

<div x-show="{{ $open }}" x-cloak class="fixed inset-0 z-50 flex items-center justify-center">
    <div class="absolute inset-0 bg-black/50" @click="{{ $open }}=false"></div>
    <div class="relative z-10 w-full max-w-{{ $maxWidth }} rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold">{{ $title }}</h2>
            <button class="text-slate-500 hover:text-slate-700" @click="{{ $open }}=false">✕</button>
        </div>
        {{ $slot }}
    </div>
</div>

@props(['id', 'maxWidth'])

@php
$id = $id ?? md5($attributes->wire('model'));
$size = $maxWidth ?? '2xl';

$widthClasses = [
    'sm'   => 'sm:max-w-sm',
    'md'   => 'sm:max-w-md',
    'lg'   => 'sm:max-w-lg',
    'xl'   => 'sm:max-w-xl',
    '2xl'  => 'sm:max-w-2xl',
    '3xl'  => 'sm:max-w-3xl',
    '4xl'  => 'sm:max-w-4xl',
    'full' => 'w-[96vw] max-w-[1800px] 2xl:max-w-[2000px]',
];

$maxWidthClasses = $widthClasses[$size] ?? $widthClasses['2xl'];
$isWide = $size === 'full';
$panelShape = $isWide
    ? 'rounded-2xl max-h-[88vh] overflow-y-auto'
    : 'rounded-lg overflow-hidden';
@endphp

<div
    x-data="{ show: @entangle($attributes->wire('model')) }"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    id="{{ $id }}"
>
    <template x-teleport="body">
        <div
            x-show="show"
            class="jetstream-modal fixed inset-0 overflow-y-auto px-4 py-6 sm:px-0 z-[9998]"
            style="display: none;"
        >
            <div x-show="show" class="fixed inset-0 z-[9996] transform transition-all" x-on:click="show = false" x-transition:enter="ease-out duration-300"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="ease-in duration-200"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0">
                <div class="absolute inset-0 bg-gray-500 opacity-75"></div>
            </div>

            <div x-show="show" class="relative z-[9999] mb-6 bg-white {{ $panelShape }} shadow-xl transform transition-all sm:w-full {{ $maxWidthClasses }} sm:mx-auto"
                            x-trap.inert.noscroll="show"
                            x-transition:enter="ease-out duration-300"
                            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                            x-transition:leave="ease-in duration-200"
                            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                {{ $slot }}
            </div>
        </div>
    </template>
</div>

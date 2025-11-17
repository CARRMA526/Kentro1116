<!DOCTYPE html>
<html lang="{{ str_replace('_','-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} — Acceso</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="antialiased text-white">
    <div class="relative min-h-screen welcome-bg overflow-hidden">
        
        <canvas id="bg-net"></canvas>
        <div class="noise-overlay"></div>

     
        <header class="relative z-10">
            <div class="mx-auto max-w-7xl px-6 py-5 flex items-center justify-between">
                <a href="{{ route('welcome') }}" class="flex items-center gap-3">
             
                    <span class="font-bold tracking-wide text-xl md:text-5xl lg:text-5xl">
                        {{ config('app.name') }}
                      </span>
        <img
            src="{{ asset('images/logo.png') }}"
        alt="{{ config('app.name') }}"
        class="h-24 w-24"
    >
                </a>
                <nav class="hidden md:flex items-center gap-2">
                    @if (Route::has('register'))
                    <a href="{{ route('login') }}" class="btn-ghost">Ingresar</a>
                        <a href="{{ route('register') }}" class="btn-ghost">Registrar</a>
                    @endif
                </nav>
            </div>
        </header>

        {{-- Contenido (card centrada) --}}
        <main class="relative z-10 grid place-items-center px-4 py-10 min-h-[calc(100vh-100px)]">
            {{ $slot }}
        </main>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_','-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name','App') }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="antialiased text-white">
    <div class="relative min-h-screen welcome-bg overflow-hidden">
        <!-- Canvas de red -->
        <canvas id="bg-net"></canvas>
        <div class="noise-overlay"></div>

        <!-- Navbar mínima -->
        <header class="relative z-10">
            <div class="mx-auto max-w-7xl px-6 py-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                 

                    <span class="font-bold tracking-wide text-xl md:text-5xl lg:text-5xl">
                        {{ config('app.name') }}
                      </span>
        <img
            src="{{ asset('images/logo.png') }}"
        alt="{{ config('app.name') }}"
        class="h-24 w-24"
    >
                </div>
                <nav class="hidden md:flex items-center gap-6 text-white/80">
                    <a href="{{ route('login') }}" class="hover:text-white">Ingresar</a>
                    <a href="{{ route('register') }}" class="hover:text-white">Registrar</a>
                </nav>
            </div>
        </header>

        <!-- HERO -->
        <main class="relative z-10">
            <section class="mx-auto max-w-5xl px-6 pt-20 pb-28 text-center">
                <!-- Cubo central (SVG) -->
                <div class="mx-auto mb-8 w-28 h-28 cube-glow">
                    <svg viewBox="0 0 200 200" class="w-full h-full">
                        <!-- caras del cubo (isométrico) -->
                        <polygon points="100,10 170,50 100,90 30,50" fill="url(#topGrad)"/>
                        <polygon points="170,50 170,130 100,170 100,90" fill="url(#rightGrad)"/>
                        <polygon points="30,50 100,90 100,170 30,130" fill="url(#leftGrad)"/>
                        <defs>
                            <linearGradient id="topGrad" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#9EFBC0"/>
                                <stop offset="100%" stop-color="#1fb673"/>
                            </linearGradient>
                            <linearGradient id="rightGrad" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#0e8f56"/>
                                <stop offset="100%" stop-color="#044c2c"/>
                            </linearGradient>
                            <linearGradient id="leftGrad" x1="1" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#1fb673"/>
                                <stop offset="100%" stop-color="#0a6b41"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </div>

                <h1 class="text-4xl md:text-5xl font-extrabold leading-tight h1-glow">
                    Potenciamos tu experiencia  con <span class="text-primary-400">centralidad</span> y <span class="text-primary-400">conexión</span>
                </h1>
                <p class="mt-4 text-white/70 max-w-2xl mx-auto">
                    Plataforma robusta para operación, capacitación, seguimiento y trazabilidad. Seguridad, rendimiento y una experiencia fluida.
                </p>

                <div class="mt-8 flex items-center justify-center gap-4">
                    <a href="{{ route('register') }}" class="btn-primary px-6 py-3 text-lg">
                        Registrar
                    </a>
                    <a href="{{ route('login') }}" class="btn-ghost px-6 py-3 text-lg">
                        Ingresar
                    </a>
                </div>
            </section>
        </main>

        <!-- Pie/ornamentos -->
        <footer class="relative z-10 pb-8 text-center text-xs text-white/50">
            © {{ date('Y') }} {{ config('app.name') }} — carrma. All rights reserved.
        </footer>
    </div>
</body>
</html>

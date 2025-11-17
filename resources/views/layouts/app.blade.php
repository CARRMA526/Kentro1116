<!DOCTYPE html>
<html lang="{{ str_replace('_','-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>

    @vite(['resources/css/app.css','resources/js/app.js'])
    @livewireStyles
    @stack('head')
     <style>
/* Máquina de escribir con pasos por carácter */
.typewriter-animation{
  display:inline-block;
  white-space:nowrap;
  overflow:hidden;
  border-right:.12em solid currentColor; /* cursor */
  letter-spacing:.02em;
  font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Courier New", monospace;

  /* "Gerencia de Información" = 23 caracteres (incluye espacios) */
  --chars:23;
  /* tiempos */
  --type:1s;   /* escribe */
  --hold:5s;   /* espera visible */
  --erase:2s;  /* borra */
  --cycle: calc(var(--type) + var(--hold) + var(--erase));

  /* animaciones */
  animation:
    typing var(--cycle) linear infinite,
    caret 1s steps(1) infinite;
}

/* Escribe con steps, mantiene, y borra con steps */
@keyframes typing{
  /* tramo escribir (0% → 30%) */
  0%   { width:0ch;              animation-timing-function: steps(var(--chars)); }
  30%  { width:var(--chars)ch;   animation-timing-function: step-end; }

  /* tramo mantener (30% → 80%) */
  80%  { width:var(--chars)ch;   animation-timing-function: steps(var(--chars)); }

  /* tramo borrar (80% → 100%) */
  100% { width:0ch; }
}

/* Parpadeo del cursor */
@keyframes caret{
  0%,50%   { border-right-color:transparent; }
  51%,100% { border-right-color:currentColor; }
}
</style>
</head>
<body class="antialiased bg-slate-100 text-slate-800">
<x-banner />

<div
    x-data="{
        open: JSON.parse(localStorage.getItem('sidebarOpen') ?? 'true'),
        init(){
            // persiste el estado del sidebar
            this.$watch('open', v => localStorage.setItem('sidebarOpen', JSON.stringify(v)));
        }
    }"
    class="min-h-screen"
>

    {{-- SIDEBAR (mobile = slide, desktop = ancho 72/20) --}}
    <aside
    class="fixed inset-y-0 left-0 z-40 h-screen transition-all duration-300
           bg-slate-950/90 backdrop-blur border-r border-white/10
           w-72 lg:translate-x-0"
    :class="{
        '-translate-x-full': !open,
        'translate-x-0': open,
        'lg:w-72': open,
        'lg:w-20': !open
    }"
>
    <div class="welcome-bg relative h-full text-white overflow-hidden">
        <canvas data-net class="absolute inset-0 w-full h-full opacity-40 pointer-events-none"></canvas>
        <div class="noise-overlay"></div>

        <!-- CONTENIDO SCROLLEABLE -->
        <div class="relative z-10 flex h-full flex-col">
            <!-- Brand -->
            <div class="flex items-center gap-3 px-5 py-4">
                <span class="font-extrabold tracking-wide text-3xl" x-show="open" x-transition>
                  {{ config('app.name') }}
                </span>
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="{{ config('app.name') }}"
                    class="h-16 w-16"
                >
            </div>

            {{-- Estilos locales: subitems y scrollbar discreta --}}
            <style>
                .subitem{
                    display:block; border:1px solid rgba(255,255,255,.08);
                    padding:.5rem .75rem; border-radius:.75rem;
                    transition: all .15s;
                }
                .subitem:hover{ border-color: rgba(255,255,255,.15); }

                .scroll-y{ scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.28) transparent; }
                .scroll-y::-webkit-scrollbar{ width: 10px; }
                .scroll-y::-webkit-scrollbar-track{ background: transparent; }
                .scroll-y::-webkit-scrollbar-thumb{
                    background: rgba(255,255,255,.14); border-radius: 9999px;
                    border: 2px solid transparent; background-clip: padding-box;
                }
                .scroll-y:hover::-webkit-scrollbar-thumb{ background: rgba(255,255,255,.28); }
            </style>

            {{-- NAV: AHORA SCROLLEA y controla grupos desde un único x-data --}}
            <nav
                class="relative mt-2 px-2 pb-6 space-y-1 flex-1 min-h-0 overflow-y-auto pr-2 scroll-y"
                x-data="{
                    // activeGroup: nombre del grupo top-level abierto o null
                    activeGroup: JSON.parse(localStorage.getItem('nav_active_group') ?? 'null'),
                    // activeSub: para sub-grupos dentro de un grupo (ej. Maestros)
                    activeSub: JSON.parse(localStorage.getItem('nav_active_sub') ?? 'null'),
                    init(){
                        // Abrir automáticamente el grupo según la ruta actual (solo 1)
                        if (@json(request()->routeIs('incidents.*')
                            || request()->routeIs('kpi.incidents')
                            || request()->routeIs('admin.tests.index')
                            || request()->routeIs('kpi.tests.index')
                            || request()->routeIs('chat.index')
                        )) this.activeGroup = 'incidentes';

                        else if (@json(request()->routeIs('cases.*'))) this.activeGroup = 'soporte';

                        else if (@json(request()->routeIs('trainings.*'))) this.activeGroup = 'capacitaciones';

                        else if (@json(request()->routeIs('faqs.*'))) this.activeGroup = 'faqs';

                        else if (@json(request()->routeIs('software-requests.*'))) this.activeGroup = 'kentro';

                        else if (@json(request()->routeIs('support.contacts.*'))) this.activeGroup = 'contactos';

                        else if (@json(request()->routeIs('warehouse-accesses.*'))) this.activeGroup = null;

                        else if (@json(request()->routeIs('users.onboard.*') || request()->routeIs('users.*'))) this.activeGroup = 'usuarios';

                        else if (@json(request()->routeIs('templates.*'))) this.activeGroup = 'templates';

                        else if (@json(request()->routeIs('projects.*') || request()->routeIs('projects.tasks*') || request()->routeIs('projects.project-tasks*') || request()->routeIs('projects.kpi') || request()->routeIs('projects.gantts*') || request()->routeIs('projects.calendar') || request()->routeIs('projects.backlog') || request()->routeIs('projects.minutes*') || request()->routeIs('projects.documents*'))) this.activeGroup = 'proyectos';

                        else if (@json(request()->routeIs('users.*') || request()->routeIs('roles.*') || request()->routeIs('permissions.*') || request()->routeIs('companies.*') || request()->routeIs('warehouses.*') || request()->routeIs('tools.*') || request()->routeIs('notifications.*') || request()->routeIs('inc-states.*') || request()->routeIs('test-statuses.*') || request()->routeIs('inc-priorities.*') || request()->routeIs('inc-types.*') || request()->routeIs('inc-assignees.*') || request()->routeIs('inc-flows.*') )) this.activeGroup = 'maestros';

                        // Persistir cambios
                        this.$watch('activeGroup', v => localStorage.setItem('nav_active_group', JSON.stringify(v)));
                        this.$watch('activeSub', v => localStorage.setItem('nav_active_sub', JSON.stringify(v)));
                    },
                    // helper para alternar grupos (closes sub when changing top group)
                    toggleGroup(name){
                        if (this.activeGroup === name) this.activeGroup = null;
                        else this.activeGroup = name;
                        // Al cambiar top-level, limpiar activeSub para evitar quedar abiertos sub de otros grupos
                        this.activeSub = null;
                    },
                    toggleSub(name){
                        if (this.activeSub === name) this.activeSub = null;
                        else this.activeSub = name;
                    }
                }"
            >

                {{-- INICIO --}}
                @hasanyrole('root|operador|key_user|consultor_externo|proyectos|proyectos_ti')
                <x-nav.link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <x-icon name="home" />
                    <span class="text-sm" x-show="open" x-transition>Inicio</span>
                </x-nav.link>
                @endhasanyrole

                {{-- INCIDENTES (grupo) --}}
                @hasanyrole('root|operador|key_user|consultor_externo|proyectos|proyectos_ti')
                <div class="mt-1">
                    <button type="button"
                            @click="toggleGroup('incidentes')"
                            class="w-full flex items-center justify-between rounded-xl px-3 py-2.5 transition
                                   border border-white/5 hover:border-white/15 bg-white/5">
                        <span class="flex items-center gap-3">
                            <x-icon name="alert-triangle" />
                            <span class="text-sm" x-show="open" x-transition>Incidentes</span>
                        </span>
                        <svg class="size-4 transition" :class="activeGroup === 'incidentes' ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div x-show="activeGroup === 'incidentes'" x-transition.origin.top.left class="mt-1 space-y-1 pl-10" x-cloak>
                        <a href="{{ route('incidents.index') }}" class="subitem {{ request()->routeIs('incidents.index') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2">
                                <x-icon name="alert-triangle" class="size-4 opacity-80" />
                                Incidentes
                            </span>
                        </a>

                        <a href="{{ route('kpi.incidents') }}" class="subitem {{ request()->routeIs('kpi.incidents') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2">
                                <x-icon name="chart-bar" class="size-4 opacity-80" />
                                KPI Incidentes
                            </span>
                        </a>

                        <a href="{{ route('admin.tests.index') }}" class="subitem {{ request()->routeIs('admin.tests.index') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2">
                                <x-icon name="beaker" class="size-4 opacity-80" />
                                Pruebas
                            </span>
                        </a>

                        <a href="{{ route('kpi.tests.index') }}" class="subitem {{ request()->routeIs('kpi.tests.index') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2">
                                <x-icon name="chart-bar" class="size-4 opacity-80" />
                                KPI Pruebas
                            </span>
                        </a>

                        <x-nav.link :href="route('chat.index')" :active="request()->routeIs('chat.index')">
                            <x-icon name="chat" />
                            <span class="text-sm" x-show="open" x-transition>Chat</span>
                        </x-nav.link>
                    </div>
                </div>

                @unlessrole('operador|key_user')
                {{-- SOPORTE (grupo separado) --}}
                <div class="mt-1">
                    <button type="button"
                            @click="toggleGroup('soporte')"
                            class="w-full flex items-center justify-between rounded-xl px-3 py-2.5 transition
                                   border border-white/5 hover:border-white/15 bg-white/5">
                        <span class="flex items-center gap-3">
                            <x-icon name="clipboard-list" />
                            <span class="text-sm" x-show="open" x-transition>Soporte</span>
                        </span>
                        <svg class="size-4 transition" :class="activeGroup === 'soporte' ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div x-show="activeGroup === 'soporte'" x-transition.origin.top.left class="mt-1 space-y-1 pl-10" x-cloak>
                        <x-nav.link :href="route('cases.index')" :active="request()->routeIs('cases.*')">
                            <x-icon name="clipboard-list" />
                            <span class="text-sm" x-show="open" x-transition>Seguimiento Casos</span>
                        </x-nav.link>
                    </div>
                </div>
                @endunlessrole

                {{-- Enlaces simples fuera de grupos --}}
                <x-nav.link :href="route('trainings.index')" :active="request()->routeIs('trainings.*')">
                    <x-icon name="book" />
                    <span class="text-sm" x-show="open" x-transition>Capacitaciones</span>
                </x-nav.link>

                <x-nav.link :href="route('faqs.index')" :active="request()->routeIs('faqs.*')">
                    <x-icon name="question" />
                    <span class="text-sm" x-show="open" x-transition>Preguntas frecuentes</span>
                </x-nav.link>

                <x-nav.link :href="route('software-requests.index')" :active="request()->routeIs('software-requests.*')">
                    <x-icon name="cube" />
                    <span class="text-sm" x-show="open" x-transition>Solicitudes y mejoras - kentro</span>
                </x-nav.link>

                <x-nav.link :href="route('support.contacts.index')" :active="request()->routeIs('support.contacts.*')">
                    <x-icon name="users" />
                    <span class="text-sm" x-show="open" x-transition>Contactos de Soporte</span>
                </x-nav.link>

                @hasanyrole('root|key_user|proyectos')
                <x-nav.link :href="route('users.onboard')" :active="request()->routeIs('users.onboard.*')">
                    <x-icon name="user" class="size-4 opacity-80" />
                    <span class="text-sm" x-show="open" x-transition>Usuarios</span>
                </x-nav.link>
                @endhasanyrole

                @unlessrole('operador')
{{-- TEMPLATES (grupo) --}}
                <div class="mt-1">
                    <button type="button"
                            @click="toggleGroup('templates')"
                            class="w-full flex items-center justify-between rounded-xl px-3 py-2.5 transition
                                   border border-white/5 hover:border-white/15 bg-white/5">
                        <span class="flex items-center gap-3">
                            <x-icon name="file-text" />
                            <span class="text-sm" x-show="open" x-transition>Template</span>
                        </span>
                        <svg class="size-4 transition" :class="activeGroup === 'templates' ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div x-show="activeGroup === 'templates'" x-transition.origin.top.left class="mt-1 space-y-1 pl-10" x-cloak>
                        <x-nav.link :href="route('templates.index')" :active="request()->routeIs('templates.*')">
                            <x-icon name="clipboard-list" />
                            <span class="text-sm" x-show="open" x-transition>Template</span>
                        </x-nav.link>

                        <x-nav.link :href="route('templates.modules')" :active="request()->routeIs('templates.modules')">
                            <x-icon name="files" />
                            <span class="text-sm" x-show="open" x-transition>Módulos</span>
                        </x-nav.link>

                        <x-nav.link :href="route('templates.diff')" :active="request()->routeIs('templates.diff')">
                            <x-icon name="squares" />
                            <span class="text-sm" x-show="open" x-transition>Diferencias</span>
                        </x-nav.link>

                        @role('root')
                        <x-nav.link :href="route('templates.audit')" :active="request()->routeIs('templates.audit')">
                            <x-icon name="file-text" />
                            <span class="text-sm" x-show="open" x-transition>Auditoría</span>
                        </x-nav.link>
                        @endrole
                        
                    </div>
                </div>
                @endunlessrole


                <x-nav.link :href="route('warehouse-accesses.index')" :active="request()->routeIs('warehouse-accesses.index')">
                    <x-icon name="id-badge" />
                    <span class="text-sm" x-show="open" x-transition>Accesos</span>
                </x-nav.link>
                @endhasanyrole

                {{-- PROYECTOS (grupo con varios enlaces) --}}
                @hasanyrole('root|proyectos|proyectos_ti')
                <div class="mt-1">
                    <button type="button"
                            @click="toggleGroup('proyectos')"
                            class="w-full flex items-center justify-between rounded-xl px-3 py-2.5 transition
                                   border border-white/5 hover:border-white/15 bg-white/5">
                        <span class="flex items-center gap-3">
                            <x-icon name="folder" />
                            <span class="text-sm" x-show="open" x-transition>Proyectos</span>
                        </span>
                        <svg class="size-4 transition" :class="activeGroup === 'proyectos' ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div x-show="activeGroup === 'proyectos'" x-transition.origin.top.left class="mt-1 space-y-1 pl-10" x-cloak>
                        <a href="{{ Route::has('projects.projects.tasks') ? route('projects.projects.tasks') : '#' }}" class="subitem {{ request()->routeIs('projects.projects.tasks*') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2"><x-icon name="list" class="size-4 opacity-80" /> Tareas</span>
                        </a>
                        <a href="{{ Route::has('projects.project-tasks') ? route('projects.project-tasks') : '#' }}" class="subitem {{ request()->routeIs('projects.project-tasks*') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2"><x-icon name="squares" class="size-4 opacity-80" /> Tareas Proyectos</span>
                        </a>
                        <a href="{{ Route::has('projects.index') ? route('projects.index') : '#' }}" class="subitem {{ request()->routeIs('projects.index') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2"><x-icon name="folder" class="size-4 opacity-80" /> Proyectos</span>
                        </a>
                        <a href="{{ Route::has('projects.kpi.projects') ? route('projects.kpi.projects') : '#' }}" class="subitem {{ request()->routeIs('projects.kpi.projects') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2"><x-icon name="chart-bar" class="size-4 opacity-80" /> KPI Proyectos</span>
                        </a>
                        <a href="{{ Route::has('projects.projects.gantt') ? route('projects.projects.gantt') : '#' }}" class="subitem {{ request()->routeIs('projects.projects.gantt*') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2"><x-icon name="flow" class="size-4 opacity-80" /> Gantts</span>
                        </a>
                        <a href="{{ Route::has('projects.calendar') ? route('projects.calendar') : '#' }}" class="subitem {{ request()->routeIs('projects.calendar') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2"><x-icon name="calendar" class="size-4 opacity-80" /> Calendario</span>
                        </a>
                        <a href="{{ Route::has('projects.backlog.index') ? route('projects.backlog.index') : '#' }}" class="subitem {{ request()->routeIs('projects.backlog.index') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2"><x-icon name="list" class="size-4 opacity-80" /> Backlog</span>
                        </a>
                        <a href="{{ Route::has('projects.actas.index') ? route('projects.actas.index') : '#' }}" class="subitem {{ request()->routeIs('projects.actas*') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2"><x-icon name="file-text" class="size-4 opacity-80" /> Actas</span>
                        </a>
                        <a href="{{ route('projects.docs.index') }}" class="subitem {{ request()->routeIs('projects.docs*') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2"><x-icon name="files" class="size-4 opacity-80" /> Documentos</span>
                        </a>

                        @role('root')
                        <a href="{{ route('projects.document.logs') }}" class="subitem {{ request()->routeIs('projects.document.logs*') ? 'bg-white/15' : 'bg-white/5' }}">
                            <span class="inline-flex items-center gap-2"><x-icon name="files" class="size-4 opacity-80" /> Log documentos</span>
                        </a>
                        @endrole
                    </div>
                </div>
                @endhasanyrole

                {{-- MAESTROS (grupo con subgrupos) --}}
                @hasanyrole('root')
                <div class="mt-2">
                    <button type="button"
                            @click="toggleGroup('maestros')"
                            class="w-full flex items-center justify-between rounded-xl px-3 py-2.5 transition
                                   border border-white/5 hover:border-white/15 bg-white/5">
                        <span class="flex items-center gap-3">
                            <x-icon name="grid" />
                            <span class="text-sm" x-show="open" x-transition>Maestros</span>
                        </span>
                        <svg class="size-4 transition" :class="activeGroup === 'maestros' ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div x-show="activeGroup === 'maestros'" x-transition.origin.top.left class="mt-1 space-y-2 pl-6" x-cloak>

                        {{-- Plataforma (subgroup dentro de Maestros) --}}
                        <div>
                            <button type="button"
                                    @click="toggleSub('maestros:plataforma')"
                                    class="w-full flex items-center justify-between rounded-xl px-3 py-2 transition
                                           border border-white/5 hover:border-white/15 bg-white/5">
                                <span class="flex items-center gap-2">
                                    <x-icon name="settings" class="size-4 opacity-80" />
                                    <span class="text-sm">Plataforma</span>
                                </span>
                                <svg class="size-4 transition" :class="activeSub === 'maestros:plataforma' ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <div x-show="activeSub === 'maestros:plataforma'" x-transition.origin.top.left class="mt-1 space-y-1 pl-6" x-cloak>
                                <a href="{{ route('users.index') }}" class="subitem {{ request()->routeIs('users.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="users" class="size-4 opacity-80" /> Usuarios</span>
                                </a>
                                <a href="{{ route('roles.index') }}" class="subitem {{ request()->routeIs('roles.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="shield-check" class="size-4 opacity-80" /> Roles</span>
                                </a>
                                <a href="{{ route('permissions.index') }}" class="subitem {{ request()->routeIs('permissions.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="key" class="size-4 opacity-80" /> Permisos</span>
                                </a>
                                <a href="{{ route('companies.index') }}" class="subitem {{ request()->routeIs('companies.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="building" class="size-4 opacity-80" /> Empresas</span>
                                </a>
                                <a href="{{ route('warehouses.index') }}" class="subitem {{ request()->routeIs('warehouses.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="warehouse" class="size-4 opacity-80" /> Almacenes</span>
                                </a>
                                <a href="{{ route('tools.index') }}" class="subitem {{ request()->routeIs('tools.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="wrench" class="size-4 opacity-80" /> Herramientas</span>
                                </a>
                            </div>
                        </div>

                        {{-- Correo (subgroup) --}}
                        <div>
                            <button type="button"
                                    @click="toggleSub('maestros:correo')"
                                    class="w-full flex items-center justify-between rounded-xl px-3 py-2 transition
                                           border border-white/5 hover:border-white/15 bg-white/5">
                                <span class="flex items-center gap-2">
                                    <x-icon name="mail" class="size-4 opacity-80" />
                                    <span class="text-sm">Correo</span>
                                </span>
                                <svg class="size-4 transition" :class="activeSub === 'maestros:correo' ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <div x-show="activeSub === 'maestros:correo'" x-transition.origin.top.left class="mt-1 space-y-1 pl-6" x-cloak>
                                <a href="{{ route('notifications.outbox') }}" class="subitem {{ request()->routeIs('notifications.outbox') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="eye" class="size-4 opacity-80" /> Correos</span>
                                </a>
                                <a href="{{ route('notifications.rules') }}" class="subitem {{ request()->routeIs('notifications.rules') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="sliders" class="size-4 opacity-80" /> Reglas</span>
                                </a>
                                <a href="{{ route('notifications.templates') }}" class="subitem {{ request()->routeIs('notifications.templates') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="file-text" class="size-4 opacity-80" /> Plantillas</span>
                                </a>
                            </div>
                        </div>

                        {{-- Incidentes Pruebas (subgroup) --}}
                        <div>
                            <button type="button"
                                    @click="toggleSub('maestros:inc-tests')"
                                    class="w-full flex items-center justify-between rounded-xl px-3 py-2 transition
                                           border border-white/5 hover:border-white/15 bg-white/5">
                                <span class="flex items-center gap-2">
                                    <x-icon name="list" class="size-4 opacity-80" />
                                    <span class="text-sm">Incidentes Pruebas</span>
                                </span>
                                <svg class="size-4 transition" :class="activeSub === 'maestros:inc-tests' ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <div x-show="activeSub === 'maestros:inc-tests'" x-transition.origin.top.left class="mt-1 space-y-1 pl-6" x-cloak>
                                <a href="{{ route('inc-states.index') }}" class="subitem {{ request()->routeIs('inc-states.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="flag" class="size-4 opacity-80" /> Estados incidentes</span>
                                </a>
                                <a href="{{ route('test-statuses.index') }}" class="subitem {{ request()->routeIs('test-statuses.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="beaker-check" class="size-4 opacity-80" /> Estados pruebas</span>
                                </a>
                                <a href="{{ route('inc-priorities.index') }}" class="subitem {{ request()->routeIs('inc-priorities.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="signal" class="size-4 opacity-80" /> Prioridad Incidentes</span>
                                </a>
                                <a href="{{ route('inc-types.index') }}" class="subitem {{ request()->routeIs('inc-types.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="squares" class="size-4 opacity-80" /> Tipo incidentes</span>
                                </a>
                                <a href="{{ route('inc-assignees.index') }}" class="subitem {{ request()->routeIs('inc-assignees.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="user-check" class="size-4 opacity-80" /> Responsable incidentes</span>
                                </a>
                                <a href="{{ route('inc-flows.index') }}" class="subitem {{ request()->routeIs('inc-flows.*') ? 'bg-white/15' : 'bg-white/5' }}">
                                    <span class="inline-flex items-center gap-2"><x-icon name="flow" class="size-4 opacity-80" /> Flujos Incidentes</span>
                                </a>
                            </div>
                        </div>

                    </div>
                </div>

                <x-nav.link :href="route('root.kpis')" :active="request()->routeIs('root.kpis')">
                    <x-icon name="id-badge" />
                    <span class="text-sm" x-show="open" x-transition>Root Master</span>
                </x-nav.link>
                @endhasanyrole

            </nav>
        </div>
    </div>
</aside>

    {{-- Overlay para cerrar en móvil --}}
    <div x-show="open" x-transition.opacity
         class="fixed inset-0 z-30 bg-black/50 lg:hidden"
         @click="open = false"></div>

    {{-- CONTENEDOR PRINCIPAL (se ajusta el padding-left según el ancho del sidebar en desktop) --}}
    <div class="transition-[padding] duration-300 min-h-screen"
         :class="open ? 'lg:pl-72' : 'lg:pl-20'">

        {{-- TOPBAR --}}
        <header class="relative z-40 overflow-visible welcome-bg text-white">
            <canvas data-net class="absolute inset-0 w-full h-full opacity-40 pointer-events-none z-0"></canvas>
            <div class="noise-overlay z-0 pointer-events-none"></div>

            <div class="relative z-10 flex flex-wrap items-center gap-4 px-5 py-3 md:flex-nowrap md:justify-between">
                <div class="flex items-center gap-3 flex-shrink-0">
                    <button @click="open = !open"
                            class="inline-flex items-center justify-center size-9 rounded-xl
                                   bg-white/10 border border-white/15 hover:bg-white/20 transition">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 6h18M3 12h18M3 18h18" stroke-linecap="round"/>
                        </svg>
                    </button>

                    {{-- título del header que envían las vistas de Jetstream --}}
                    @isset($header)
                        <div class="text-white/90 font-semibold text-sm sm:text-base md:text-lg leading-tight line-clamp-1">
                           {!! $header !!}
                        </div>
                    @endisset
                </div>

                {{-- Menú de usuario Jetstream --}}
                <div class="flex flex-1 items-center gap-3 justify-end flex-wrap sm:flex-nowrap min-w-0">
                    <div class="hidden md:block flex-1 min-w-0">
                        <p class="typewriter-animation text-sm sm:text-base md:text-lg leading-tight truncate">Gerencia de Información</p>
                    </div>

                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button
                                class="inline-flex items-center gap-2 rounded-xl px-3 py-2 bg-white/10 border border-white/15 hover:bg-white/20 transition">
                                @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                                    <img class="h-8 w-8 rounded-full object-cover"
                                         src="{{ Auth::user()->profile_photo_url }}"
                                         alt="{{ Auth::user()->name }}" />
                                @endif
                                <span class="text-sm">{{ Auth::user()->name }}</span>
                                <svg class="size-4 opacity-80" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.38a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <div class="block px-4 py-2 text-xs text-gray-400">
                                {{ __('Manage Account') }}
                            </div>

                            <x-dropdown-link href="{{ route('profile.show') }}">
                                {{ __('Profile') }}
                            </x-dropdown-link>

                            @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                                <x-dropdown-link href="{{ route('api-tokens.index') }}">
                                    {{-- API tokens --}}
                                </x-dropdown-link>
                            @endif

                            <div class="border-t border-gray-200 my-1"></div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link href="{{ route('logout') }}"
                                                 onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>
        </header>

        {{-- CONTENIDO --}}
        <main class="relative z-0 flex-1 p-4 md:p-6">
            <div class="mx-auto w-full max-w-6xl xl:max-w-7xl 2xl:max-w-8xl">
                <div class="bg-white rounded-2xl shadow-soft border border-slate-200">
                   {{ $slot }}
                </div>
            </div>
        </main>

        @stack('modals')
        @livewireScripts
    </div>
</div>

{{-- Mini script para la animación de red en todos los <canvas data-net> --}}
<script>
(() => {
  function startNet(canvas){
    const ctx = canvas.getContext('2d');
    let cssW = 0, cssH = 0, pxW = 0, pxH = 0, dpr = Math.max(1, window.devicePixelRatio || 1);
    let pts = [];

    function fit(){
      const rect = canvas.getBoundingClientRect();
      const newCssW = Math.round(rect.width);
      const newCssH = Math.round(rect.height);
      const newPxW  = Math.max(1, Math.round(newCssW * dpr));
      const newPxH  = Math.max(1, Math.round(newCssH * dpr));

      // Solo si cambió el tamaño
      if (newPxW !== pxW || newPxH !== pxH) {
        cssW = newCssW; cssH = newCssH;
        pxW = newPxW;   pxH = newPxH;

        canvas.width  = pxW;
        canvas.height = pxH;

        // Normalizamos a "px CSS" para que podamos dibujar con coordenadas normales
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        // Recalcular puntos en función del área visible
        const area = cssW * cssH;
        const n = Math.max(14, Math.round(area / 24000));
        pts = Array.from({length: n}, () => ({
          x: Math.random() * cssW,
          y: Math.random() * cssH,
          vx: (Math.random() - 0.5) * 0.35,
          vy: (Math.random() - 0.5) * 0.35
        }));
      }
    }

    function frame(){
      ctx.clearRect(0, 0, cssW, cssH);

      // puntos
      ctx.fillStyle = 'rgba(16,185,129,.9)';
      for (const p of pts) {
        p.x += p.vx; p.y += p.vy;
        if (p.x < 0 || p.x > cssW) p.vx *= -1;
        if (p.y < 0 || p.y > cssH) p.vy *= -1;
        ctx.fillRect(p.x, p.y, 2, 2);
      }

      // líneas
      for (let i = 0; i < pts.length; i++) {
        for (let j = i + 1; j < pts.length; j++) {
          const dx = pts[i].x - pts[j].x;
          const dy = pts[i].y - pts[j].y;
          const d2 = dx*dx + dy*dy;
          if (d2 < 9000) {
            ctx.globalAlpha = 1 - d2 / 9000;
            ctx.strokeStyle = 'rgba(16,185,129,.25)';
            ctx.beginPath();
            ctx.moveTo(pts[i].x, pts[i].y);
            ctx.lineTo(pts[j].x, pts[j].y);
            ctx.stroke();
            ctx.globalAlpha = 1;
          }
        }
      }

      requestAnimationFrame(frame);
    }

    // Observa cambios de tamaño del propio canvas (cuando cambia el padre)
    const ro = new ResizeObserver(fit);
    ro.observe(canvas);

    // También por si cambia el DPR o se redimensiona la ventana
    window.addEventListener('resize', () => {
      const newDpr = Math.max(1, window.devicePixelRatio || 1);
      if (newDpr !== dpr) { dpr = newDpr; }
      fit();
    }, { passive: true });

    fit();
    frame();
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('canvas[data-net]').forEach(startNet);
  });
})();
</script>

@stack('scripts')
<script>
document.addEventListener('livewire:error', (e) => {
  if (e?.detail?.status === 419) {
    const loginUrl = document.querySelector('meta[name="login-url"]')?.content || '/login';
    window.location.assign(loginUrl);
  }
});
</script>
</body>
</html>

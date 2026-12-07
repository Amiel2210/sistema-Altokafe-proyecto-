<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Altokafe - Gestión de Almacén' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-[#e5ded2]/45 text-[#142841] antialiased selection:bg-[#490b1a] selection:text-[#e5ded2]">

    @auth
        <header x-data="{ openMenu: false }" class="sticky top-0 z-40 border-b border-[#798da6]/25 bg-[#142841] text-[#e5ded2] shadow-md">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between gap-4">

                    <div class="flex items-center gap-6">
                        <a href="{{ route('home') }}" wire:navigate class="shrink-0 transition opacity-95 hover:opacity-100">
                            <x-app-logo subtitle="Almacén" icon-class="h-7 w-7" text-class="text-lg" />
                        </a>

                        <nav class="hidden md:flex items-center gap-1.5 text-sm font-medium">
                            @can('es-admin')
                                <a href="{{ route('inventario.index') }}" wire:navigate
                                   class="rounded-lg px-3 py-2 transition {{ request()->routeIs('inventario.*') ? 'bg-[#490b1a] text-[#e5ded2] shadow-sm' : 'text-[#e5ded2]/80 hover:bg-[#798da6]/15 hover:text-[#e5ded2]' }}">
                                    Inventario Café
                                </a>
                            @endcan

                            @can('acceso-tostador')
                                <a href="{{ route('lotes.index') }}" wire:navigate
                                   class="rounded-lg px-3 py-2 transition {{ request()->routeIs('lotes.*') ? 'bg-[#490b1a] text-[#e5ded2] shadow-sm' : 'text-[#e5ded2]/80 hover:bg-[#798da6]/15 hover:text-[#e5ded2]' }}">
                                    Lotes y Tostaduría
                                </a>
                            @endcan

                            @can('acceso-barista')
                                <a href="{{ route('catalogo.index') }}" wire:navigate
                                   class="rounded-lg px-3 py-2 transition {{ request()->routeIs('catalogo.*') ? 'bg-[#490b1a] text-[#e5ded2] shadow-sm' : 'text-[#e5ded2]/80 hover:bg-[#798da6]/15 hover:text-[#e5ded2]' }}">
                                    Catálogo de Café
                                </a>
                            @endcan

                            @can('es-admin')
                                <a href="{{ route('movimientos.index') }}" wire:navigate
                                   class="rounded-lg px-3 py-2 transition {{ request()->routeIs('movimientos.*') ? 'bg-[#490b1a] text-[#e5ded2] shadow-sm' : 'text-[#e5ded2]/80 hover:bg-[#798da6]/15 hover:text-[#e5ded2]' }}">
                                    Kardex / Despachos
                                </a>
                                <a href="{{ route('proveedores.index') }}" wire:navigate
                                   class="rounded-lg px-3 py-2 transition {{ request()->routeIs('proveedores.*') ? 'bg-[#490b1a] text-[#e5ded2] shadow-sm' : 'text-[#e5ded2]/80 hover:bg-[#798da6]/15 hover:text-[#e5ded2]' }}">
                                    Proveedores
                                </a>
                            @endcan
                        </nav>
                    </div>

                    <div class="hidden md:flex items-center gap-3 text-sm">
                        <span class="rounded-md border border-[#798da6]/40 bg-[#490b1a]/80 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-[#e5ded2]">
                            {{ auth()->user()->rol }}
                        </span>

                        <span class="text-xs font-medium text-[#e5ded2]/85">
                            {{ auth()->user()->nombre ?? auth()->user()->email }}
                        </span>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="rounded-lg border border-[#798da6]/35 bg-[#490b1a] px-3 py-1.5 text-xs font-semibold text-[#e5ded2] shadow-sm transition hover:bg-[#380814]">
                                Cerrar sesión
                            </button>
                        </form>
                    </div>

                    <button type="button"
                            @click="openMenu = !openMenu"
                            class="inline-flex items-center justify-center rounded-lg p-2 text-[#e5ded2]/80 hover:bg-[#798da6]/15 hover:text-[#e5ded2] md:hidden"
                            aria-label="Abrir menú">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path x-show="!openMenu" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            <path x-show="openMenu" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div x-show="openMenu" x-cloak class="border-t border-[#798da6]/20 bg-[#142841] px-4 pb-4 pt-2 md:hidden">
                <div class="space-y-1 text-sm font-medium">
                    @can('es-admin')
                        <a href="{{ route('inventario.index') }}" wire:navigate
                           class="block rounded-lg px-3 py-2 {{ request()->routeIs('inventario.*') ? 'bg-[#490b1a] text-[#e5ded2]' : 'text-[#e5ded2]/80 hover:bg-[#798da6]/15' }}">
                            Inventario Café
                        </a>
                    @endcan

                    @can('acceso-tostador')
                        <a href="{{ route('lotes.index') }}" wire:navigate
                           class="block rounded-lg px-3 py-2 {{ request()->routeIs('lotes.*') ? 'bg-[#490b1a] text-[#e5ded2]' : 'text-[#e5ded2]/80 hover:bg-[#798da6]/15' }}">
                            Lotes y Tostaduría
                        </a>
                    @endcan

                    @can('acceso-barista')
                        <a href="{{ route('catalogo.index') }}" wire:navigate
                           class="block rounded-lg px-3 py-2 {{ request()->routeIs('catalogo.*') ? 'bg-[#490b1a] text-[#e5ded2]' : 'text-[#e5ded2]/80 hover:bg-[#798da6]/15' }}">
                            Catálogo de Café
                        </a>
                    @endcan

                    @can('es-admin')
                        <a href="{{ route('movimientos.index') }}" wire:navigate
                           class="block rounded-lg px-3 py-2 {{ request()->routeIs('movimientos.*') ? 'bg-[#490b1a] text-[#e5ded2]' : 'text-[#e5ded2]/80 hover:bg-[#798da6]/15' }}">
                            Kardex / Despachos
                        </a>
                        <a href="{{ route('proveedores.index') }}" wire:navigate
                           class="block rounded-lg px-3 py-2 {{ request()->routeIs('proveedores.*') ? 'bg-[#490b1a] text-[#e5ded2]' : 'text-[#e5ded2]/80 hover:bg-[#798da6]/15' }}">
                            Proveedores
                        </a>
                    @endcan
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-[#798da6]/20 pt-3">
                    <div class="flex items-center gap-2">
                        <span class="rounded border border-[#798da6]/40 bg-[#490b1a]/80 px-2 py-0.5 text-[11px] font-semibold uppercase text-[#e5ded2]">
                            {{ auth()->user()->rol }}
                        </span>
                        <span class="text-xs text-[#e5ded2]/85">{{ auth()->user()->nombre ?? auth()->user()->email }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-[#490b1a] px-3 py-1.5 text-xs font-semibold text-[#e5ded2]">
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>
    @else
        <main class="flex-1">
            {{ $slot }}
        </main>
    @endauth

</body>
</html>

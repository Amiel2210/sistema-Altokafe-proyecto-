<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Altokafe - Gestión de Almacén' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-100 text-stone-800 min-h-screen flex flex-col">

    @auth
        <nav class="bg-stone-900 text-stone-100 shadow-md">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <div class="flex items-center space-x-6">
                        <span class="font-bold text-lg tracking-wide text-amber-400">Altokafe</span>

                        <div class="flex space-x-2 text-sm font-medium">
                            <a href="{{ route('inventario.index') }}" wire:navigate
                               class="px-3 py-2 rounded-md {{ request()->routeIs('inventario.*') ? 'bg-amber-800 text-white' : 'text-stone-300 hover:bg-stone-800' }}">
                                Inventario
                            </a>
                            <a href="{{ route('lotes.index') }}" wire:navigate
                               class="px-3 py-2 rounded-md {{ request()->routeIs('lotes.*') ? 'bg-amber-800 text-white' : 'text-stone-300 hover:bg-stone-800' }}">
                                Lotes de Café
                            </a>
                            <a href="{{ route('movimientos.index') }}" wire:navigate
                               class="px-3 py-2 rounded-md {{ request()->routeIs('movimientos.*') ? 'bg-amber-800 text-white' : 'text-stone-300 hover:bg-stone-800' }}">
                                Movimientos / Kardex
                            </a>
                            <a href="{{ route('proveedores.index') }}" wire:navigate
                               class="px-3 py-2 rounded-md {{ request()->routeIs('proveedores.*') ? 'bg-amber-800 text-white' : 'text-stone-300 hover:bg-stone-800' }}">
                                Proveedores
                            </a>
                        </div>
                    </div>

                    <div class="flex items-center space-x-4 text-sm">
                        <span class="text-stone-300">{{ auth()->user()->nombre ?? auth()->user()->email }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 bg-red-700 hover:bg-red-800 text-white rounded-md text-xs font-semibold">
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </nav>
    @endauth

    <main class="flex-1 py-6">
        {{ $slot }}
    </main>

</body>
</html>

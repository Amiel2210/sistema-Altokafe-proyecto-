<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Altokafe | Trazabilidad y Almacén de Café de Especialidad</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-100 text-stone-800 min-h-screen">
    <nav class="bg-stone-900 text-amber-50 shadow-md">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
            <a href="{{ route('lotes.index') }}" class="flex items-center gap-3">
                {{-- Logo SVG Flor de Café Altokafe --}}
                <svg class="w-8 h-8 text-amber-400" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2C9.5 5 8 7.5 8 10a4 4 0 0 0 8 0c0-2.5-1.5-5-4-8zm0 11a3 3 0 0 0-3 3c0 2.5 1.5 4.5 3 6 1.5-1.5 3-3.5 3-6a3 3 0 0 0-3-3zM4 11c2.5 0 4.5 1 5.5 2.5C8 15 6 15.5 3.5 14.5 2.5 13.5 2.5 11.5 4 11zm16 0c1.5.5 1.5 2.5.5 3.5-2.5 1-4.5.5-6-1 1-1.5 3-2.5 5.5-2.5z"/>
                </svg>
                <div>
                    <span class="font-bold text-lg tracking-wide">ALTOKAFE</span>
                    <span class="block text-xs text-amber-300/80">Trazabilidad & Almacén de Especialidad</span>
                </div>
            </a>

            <div class="flex gap-2 text-sm font-medium">
                <a href="{{ route('lotes.index') }}" class="px-3 py-2 rounded-lg hover:bg-stone-800 {{ request()->routeIs('lotes.*') ? 'bg-amber-700 text-white' : '' }}">
                    Lotes y Catación
                </a>
                <a href="{{ route('inventario.index') }}" class="px-3 py-2 rounded-lg hover:bg-stone-800 {{ request()->routeIs('inventario.*') ? 'bg-amber-700 text-white' : '' }}">
                    Almacén, Movimientos y Mermas
                </a>
                <a href="{{ route('proveedores.index') }}" class="px-3 py-2 rounded-lg hover:bg-stone-800 {{ request()->routeIs('proveedores.*') ? 'bg-amber-700 text-white' : '' }}">
                    Proveedores / Fincas
                </a>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 py-6">
        {{ $slot }}
    </main>
</body>
</html>

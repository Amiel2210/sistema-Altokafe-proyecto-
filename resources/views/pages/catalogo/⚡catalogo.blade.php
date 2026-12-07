<?php

use App\Models\Inventario;
use App\Models\Movimiento;
use App\Models\RegistroLote;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('Cartilla de Especialidad - Altokafe')] class extends Component
{
    public function with(): array
    {
        $lotes = RegistroLote::with(['proveedor', 'catador', 'inventarios'])
            ->where('puntaje', '>=', 85)
            ->orderByDesc('puntaje')
            ->get();

        $stockCafeteria = Inventario::with('lote')
            ->whereIn('tipo_cafe', ['Tostado', 'Molido'])
            ->get();

        $alertasCafeteria = $stockCafeteria->filter(fn ($i) => $i->stock_bajo_cafeteria);

        $enviosRecientes = Movimiento::with(['lote', 'inventario'])
            ->whereNotNull('tipo_destino')
            ->orderByDesc('id_movimiento')
            ->take(8)
            ->get();

        return [
            'lotes' => $lotes,
            'stockCafeteria' => $stockCafeteria,
            'alertasCafeteria' => $alertasCafeteria,
            'enviosRecientes' => $enviosRecientes,
        ];
    }
};
?>

<div class="space-y-8">
    {{-- Alertas de Stock en Cafetería para el Barista --}}
    @if ($alertasCafeteria->isNotEmpty())
        <div class="rounded-2xl border-2 border-[#490b1a] bg-[#490b1a] p-5 text-[#e5ded2] shadow-lg">
            <div class="flex items-center gap-2.5">
                <svg class="h-6 w-6 shrink-0 text-[#e5ded2]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider">Alerta de Stock en Cafetería: Solicitar Envío al Administrador</h2>
                    <p class="text-xs text-[#e5ded2]/85">Los siguientes lotes de café tostado requieren reposición inmediata en barra:</p>
                </div>
            </div>
            <div class="mt-3 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($alertasCafeteria as $item)
                    <div class="rounded-xl border border-[#e5ded2]/30 bg-[#142841] px-4 py-2.5 text-xs">
                        <span class="font-bold text-[#e5ded2]">Lote {{ $item->lote->codigo_lote ?? $item->codigo_producto }}</span>
                        <p class="font-semibold text-[#798da6]">{{ $item->nombre_producto }}</p>
                        <p class="mt-1 font-bold text-[#e5ded2]">
                            Stock actual en cafetería: {{ number_format($item->stock_cafeteria, 2) }} kg (Mínimo: {{ number_format($item->stock_minimo_cafeteria, 2) }} kg)
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Panel Superior: Stock de Café Tostado en Cafetería y Destinos --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-md">
            <div class="bg-[#142841] px-5 py-3.5 text-[#e5ded2]">
                <h3 class="text-sm font-bold uppercase tracking-wider">Stock Tostado Disponible en Cafetería</h3>
            </div>
            <div class="divide-y divide-[#798da6]/20">
                @foreach ($stockCafeteria as $sc)
                    <div class="flex items-center justify-between px-5 py-3 text-sm">
                        <div>
                            <span class="rounded bg-[#490b1a] px-2 py-0.5 text-xs font-bold text-[#e5ded2]">
                                {{ $sc->lote->codigo_lote ?? $sc->codigo_producto }}
                            </span>
                            <span class="ml-2 font-bold text-[#142841]">{{ $sc->lote->nombre_cafe ?? $sc->nombre_producto }}</span>
                            <p class="mt-0.5 text-xs text-[#798da6]">Perfil: Tueste Medio &middot; {{ $sc->lote->tipo_proceso ?? 'Lavado' }}</p>
                        </div>
                        <div class="text-right">
                            <span class="text-base font-extrabold {{ $sc->stock_bajo_cafeteria ? 'text-[#490b1a]' : 'text-[#142841]' }}">
                                {{ number_format($sc->stock_cafeteria, 2) }} kg
                            </span>
                            @if ($sc->stock_bajo_cafeteria)
                                <span class="block text-[11px] font-bold text-[#490b1a]">Pedir reposición</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-md">
            <div class="bg-[#490b1a] px-5 py-3.5 text-[#e5ded2]">
                <h3 class="text-sm font-bold uppercase tracking-wider">Destinos y Envíos de Café Tostado</h3>
            </div>
            <div class="divide-y divide-[#798da6]/20">
                @foreach ($enviosRecientes as $env)
                    <div class="flex items-center justify-between px-5 py-3 text-xs">
                        <div>
                            <span class="font-bold text-[#142841]">{{ $env->lote->codigo_lote ?? '—' }} &middot; {{ $env->lote->nombre_cafe ?? '' }}</span>
                            <p class="text-[#798da6]">{{ $env->tipo_destino }} — <strong class="text-[#142841]">{{ $env->detalle_destino }}</strong></p>
                        </div>
                        <span class="rounded-lg bg-[#142841] px-2.5 py-1 font-bold text-[#e5ded2]">
                            {{ number_format($env->cantidad, 2) }} kg
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Cartillas de Café de Especialidad (Estilo Ficha Sensorial con Rueda de Colores) --}}
    <div>
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-[#142841]">Cartilla Oficial de Cafés de Especialidad</h2>
                <p class="text-xs font-medium text-[#798da6]">Todos los lotes certificados con puntaje SCA &ge; 85 puntos &middot; Perfil Tueste Medio</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-8 xl:grid-cols-2">
            @foreach ($lotes as $lote)
                @php
                    $rueda = $lote->atributos_rueda ?: [
                        ['categoria' => 'Floral', 'nota' => 'Notas florales', 'color' => '#490b1a'],
                        ['categoria' => 'Frutal', 'nota' => 'Fruta madura', 'color' => '#8c1d38'],
                        ['categoria' => 'Dulce', 'nota' => 'Panela / Miel', 'color' => '#b85d3b'],
                        ['categoria' => 'Cacao', 'nota' => 'Chocolate fino', 'color' => '#142841'],
                        ['categoria' => 'Cítrico', 'nota' => 'Acidez viva', 'color' => '#798da6'],
                        ['categoria' => 'Nueces', 'nota' => 'Almendra', 'color' => '#3b526e'],
                    ];
                @endphp

                <article class="overflow-hidden rounded-3xl border-2 border-[#142841] bg-[#e5ded2] text-[#142841] shadow-2xl">
                    {{-- Cabecera Azul Navy y Rojo Borgoña --}}
                    <div class="flex flex-wrap items-center justify-between gap-4 bg-gradient-to-r from-[#142841] via-[#1b3556] to-[#490b1a] px-6 py-5 text-[#e5ded2]">
                        <div class="flex items-center gap-3.5">
                            {{-- Emblema Grano de Café + Isotipo --}}
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl border border-[#e5ded2]/35 bg-[#490b1a] shadow-md">
                                <svg class="h-8 w-8 text-[#e5ded2]" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3">
                                    <ellipse cx="32" cy="32" rx="18" ry="24" transform="rotate(-22 32 32)"/>
                                    <path d="M24 12 C34 24, 30 40, 40 52" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-[#e5ded2] px-2 py-0.5 text-[11px] font-extrabold uppercase tracking-wider text-[#490b1a]">
                                        {{ $lote->codigo_lote }}
                                    </span>
                                    <span class="text-[11px] font-semibold uppercase tracking-widest text-[#e5ded2]/80">
                                        100% Especialidad
                                    </span>
                                </div>
                                <h3 class="mt-1 text-2xl font-extrabold tracking-tight text-[#e5ded2]">
                                    {{ $lote->nombre_cafe }}
                                </h3>
                                <p class="text-xs font-medium text-[#e5ded2]/85">
                                    Variedad: <strong>{{ $lote->variedad }}</strong> &middot; Perfil: <strong>{{ $lote->perfil_tostado }}</strong>
                                </p>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-[#e5ded2]/30 bg-[#142841]/90 px-4 py-2.5 text-center shadow">
                            <span class="block text-[10px] font-bold uppercase tracking-widest text-[#798da6]">Puntaje SCA</span>
                            <span class="text-2xl font-black text-[#e5ded2]">{{ number_format($lote->puntaje, 2) }}</span>
                            <span class="block text-[10px] font-semibold text-[#e5ded2]/80">Puntos</span>
                        </div>
                    </div>

                    {{-- Cuerpo de la Cartilla: Datos de Origen + Rueda de Atributos --}}
                    <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-12">
                        {{-- Columna Izquierda: Origen, Lavado, Catador y Notas --}}
                        <div class="space-y-4 md:col-span-7">
                            <div class="grid grid-cols-2 gap-2.5 rounded-2xl border border-[#142841]/15 bg-white/80 p-3.5 text-xs">
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-[#798da6]">Proveedor / Finca</span>
                                    <p class="font-bold text-[#142841]">{{ $lote->proveedor->nombre_finca ?? '—' }}</p>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-[#798da6]">Tipo de Lavado</span>
                                    <p class="font-bold text-[#490b1a]">{{ $lote->tipo_proceso }}</p>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-[#798da6]">Lugar de Procedencia</span>
                                    <p class="font-semibold text-[#142841]">{{ $lote->proveedor->ubicacion ?? 'Cusco, Perú' }} ({{ $lote->altitud }})</p>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-[#798da6]">Catador Evaluador</span>
                                    <p class="font-bold text-[#142841]">{{ $lote->catador->nombre ?? '' }} {{ $lote->catador->apellido ?? '' }}</p>
                                </div>
                            </div>

                            <div class="space-y-2 text-xs">
                                <div class="rounded-xl border-l-4 border-[#490b1a] bg-white/90 px-3.5 py-2">
                                    <span class="font-bold uppercase text-[#490b1a]">Aroma (Seco e Infusión):</span>
                                    <p class="text-[#142841]">{{ $lote->nota_aroma ?: $lote->notas_sensoriales }}</p>
                                </div>
                                <div class="rounded-xl border-l-4 border-[#142841] bg-white/90 px-3.5 py-2">
                                    <span class="font-bold uppercase text-[#142841]">Acidez y Dulzor:</span>
                                    <p class="text-[#142841]">{{ $lote->nota_acidez_dulzor ?: 'Acidez brillante equilibrada con dulzor limpio.' }}</p>
                                </div>
                                <div class="rounded-xl border-l-4 border-[#490b1a] bg-white/90 px-3.5 py-2">
                                    <span class="font-bold uppercase text-[#490b1a]">Cuerpo:</span>
                                    <p class="text-[#142841]">{{ $lote->nota_cuerpo ?: 'Textura sedosa y balanceada.' }}</p>
                                </div>
                                <div class="rounded-xl border-l-4 border-[#142841] bg-white/90 px-3.5 py-2">
                                    <span class="font-bold uppercase text-[#142841]">Retrogusto y Balance:</span>
                                    <p class="text-[#142841]">{{ $lote->nota_retrogusto_balance ?: 'Final limpio y persistente.' }}</p>
                                </div>
                            </div>
                        </div>

                        {{-- Columna Derecha: Rueda Sensorial de Atributos en Colores --}}
                        <div class="flex flex-col items-center justify-center rounded-2xl border border-[#142841]/15 bg-white/85 p-4 md:col-span-5">
                            <span class="mb-2 text-[11px] font-extrabold uppercase tracking-widest text-[#490b1a]">
                                Rueda de Atributos
                            </span>

                            <svg viewBox="0 0 260 260" class="h-52 w-52 drop-shadow-sm">
                                @php
                                    $cx = 130; $cy = 130;
                                    $rOuter = 118; $rInner = 34;
                                    $total = count($rueda);
                                    $step = 360 / max(1, $total);
                                @endphp
                                @foreach ($rueda as $idx => $seg)
                                    @php
                                        $startDeg = ($idx * $step) - 90;
                                        $endDeg = (($idx + 1) * $step) - 90;
                                        $midDeg = ($startDeg + $endDeg) / 2;

                                        $x1 = $cx + $rOuter * cos(deg2rad($startDeg));
                                        $y1 = $cy + $rOuter * sin(deg2rad($startDeg));
                                        $x2 = $cx + $rOuter * cos(deg2rad($endDeg));
                                        $y2 = $cy + $rOuter * sin(deg2rad($endDeg));

                                        $x3 = $cx + $rInner * cos(deg2rad($endDeg));
                                        $y3 = $cy + $rInner * sin(deg2rad($endDeg));
                                        $x4 = $cx + $rInner * cos(deg2rad($startDeg));
                                        $y4 = $cy + $rInner * sin(deg2rad($startDeg));

                                        $tx = $cx + 76 * cos(deg2rad($midDeg));
                                        $ty = $cy + 76 * sin(deg2rad($midDeg));
                                    @endphp
                                    <path d="M {{ $x1 }} {{ $y1 }} A {{ $rOuter }} {{ $rOuter }} 0 0 1 {{ $x2 }} {{ $y2 }} L {{ $x3 }} {{ $y3 }} A {{ $rInner }} {{ $rInner }} 0 0 0 {{ $x4 }} {{ $y4 }} Z"
                                          fill="{{ $seg['color'] }}" stroke="#e5ded2" stroke-width="2"/>
                                    <text x="{{ $tx }}" y="{{ $ty }}" fill="#e5ded2" font-size="8.5" font-weight="bold" text-anchor="middle" dominant-baseline="middle">
                                        {{ \Illuminate\Support\Str::limit($seg['categoria'], 10, '') }}
                                    </text>
                                @endforeach
                                <circle cx="130" cy="130" r="32" fill="#e5ded2" stroke="#142841" stroke-width="2"/>
                                <text x="130" y="127" fill="#142841" font-size="8" font-weight="bold" text-anchor="middle">ALTOKAFE</text>
                                <text x="130" y="138" fill="#490b1a" font-size="7.5" font-weight="bold" text-anchor="middle">{{ $lote->puntaje }} PTS</text>
                            </svg>

                            {{-- Leyenda de notas de la rueda --}}
                            <div class="mt-3 w-full space-y-1">
                                @foreach ($rueda as $seg)
                                    <div class="flex items-center gap-2 text-[11px]">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $seg['color'] }};"></span>
                                        <span class="font-bold text-[#142841]">{{ $seg['categoria'] }}:</span>
                                        <span class="truncate text-[#142841]/80">{{ $seg['nota'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</div>

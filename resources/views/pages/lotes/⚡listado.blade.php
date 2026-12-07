<?php

use App\Models\Almacen;
use App\Models\Inventario;
use App\Models\Movimiento;
use App\Models\RegistroLote;
use App\Models\TipoMovimiento;
use App\Models\TransformacionCafe;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('Tostaduría y Control de Mermas - Altokafe')] class extends Component
{
    public string $etapa = 'Tueste'; // 'Pilado' o 'Tueste'
    public ?int $id_inventario_origen = null;
    public float $peso_entrada_kg = 10;
    public float $peso_salida_kg = 8.4;
    public string $observaciones = '';

    public function updatedEtapa(): void
    {
        $this->id_inventario_origen = null;
        if ($this->etapa === 'Pilado') {
            $this->peso_salida_kg = round($this->peso_entrada_kg * 0.80, 2); // 20% merma habitual
        } else {
            $this->peso_salida_kg = round($this->peso_entrada_kg * 0.84, 2); // 16% merma habitual tueste medio
        }
    }

    public function updatedPesoEntradaKg(): void
    {
        if ($this->etapa === 'Pilado') {
            $this->peso_salida_kg = round((float) $this->peso_entrada_kg * 0.80, 2);
        } else {
            $this->peso_salida_kg = round((float) $this->peso_entrada_kg * 0.84, 2);
        }
    }

    public function registrarTransformacion(): void
    {
        $this->validate([
            'etapa' => 'required|in:Pilado,Tueste',
            'id_inventario_origen' => 'required|exists:inventario,id_inventario',
            'peso_entrada_kg' => 'required|numeric|min:0.1',
            'peso_salida_kg' => 'required|numeric|min:0.05|lt:peso_entrada_kg',
        ], [
            'peso_salida_kg.lt' => 'El peso obtenido debe ser menor al peso de entrada debido a la merma natural.',
        ]);

        $origen = Inventario::with('lote')->lockForUpdate()->findOrFail($this->id_inventario_origen);

        if ((float) $origen->stock_actual < (float) $this->peso_entrada_kg) {
            $this->addError('peso_entrada_kg', "Stock insuficiente. Disponible: {$origen->stock_actual} kg.");
            return;
        }

        DB::transaction(function () use ($origen) {
            $entradaGramos = (int) round($this->peso_entrada_kg * 1000);
            $salidaGramos = (int) round($this->peso_salida_kg * 1000);
            $mermaGramos = $entradaGramos - $salidaGramos;
            $porcentajeMerma = round(($mermaGramos / $entradaGramos) * 100, 2);

            // Rangos habituales: Pilado (18% a 22%), Tueste Medio (13% a 20%)
            if ($this->etapa === 'Pilado') {
                $fueraDeRango = $porcentajeMerma < 18.0 || $porcentajeMerma > 22.0;
                $mensajeAlerta = $fueraDeRango
                    ? "Merma de pilado ({$porcentajeMerma}%) fuera del rango habitual (18% - 22%)."
                    : null;
                $tipoDestino = 'Verde';
                $prefijo = 'VER-';
                $sufijoNombre = 'Pilado';
            } else {
                $fueraDeRango = $porcentajeMerma < 13.0 || $porcentajeMerma > 20.0;
                $mensajeAlerta = $fueraDeRango
                    ? "Merma de tueste medio ({$porcentajeMerma}%) fuera del rango habitual (13% - 20%)."
                    : null;
                $tipoDestino = 'Tostado';
                $prefijo = 'TOS-';
                $sufijoNombre = 'Tueste Medio';
            }

            // 1. Descontar del inventario origen (Pergamino o Pilado)
            $origen->update([
                'stock_actual' => max(0, (float) $origen->stock_actual - $this->peso_entrada_kg),
                'stock_gramos' => max(0, (int) $origen->stock_gramos - $entradaGramos),
            ]);

            // 2. Sumar al inventario destino (Pilado o Tostado Medio)
            $lote = $origen->lote;
            $codigoLote = $lote ? $lote->codigo_lote : $origen->codigo_producto;
            $nombreBase = $lote ? $lote->nombre_cafe : $origen->nombre_producto;

            $destino = Inventario::firstOrCreate(
                [
                    'id_registro_lote' => $origen->id_registro_lote,
                    'tipo_cafe' => $tipoDestino,
                ],
                [
                    'codigo_producto' => $prefijo . $codigoLote,
                    'nombre_producto' => "{$nombreBase} ({$sufijoNombre})",
                    'unidad_medida' => 'kg',
                    'stock_actual' => 0,
                    'stock_gramos' => 0,
                    'stock_minimo' => 10.00,
                    'stock_cafeteria' => 0,
                    'stock_minimo_cafeteria' => 3.00,
                ]
            );

            $destino->update([
                'stock_actual' => (float) $destino->stock_actual + $this->peso_salida_kg,
                'stock_gramos' => (int) $destino->stock_gramos + $salidaGramos,
            ]);

            // 3. Registrar transformación y merma
            TransformacionCafe::create([
                'id_registro_lote' => $origen->id_registro_lote,
                'id_usuario' => Auth::id(),
                'etapa' => $this->etapa,
                'peso_entrada_gramos' => $entradaGramos,
                'peso_salida_gramos' => $salidaGramos,
                'merma_gramos' => $mermaGramos,
                'porcentaje_merma' => $porcentajeMerma,
                'porcentaje_humedad' => $lote->porcentaje_humedad ?? 11.20,
                'alerta_merma' => $fueraDeRango,
                'mensaje_alerta' => $mensajeAlerta,
                'observaciones' => $this->observaciones ?: ($this->etapa === 'Tueste' ? 'Perfil estándar: Tueste Medio' : 'Proceso de pilado'),
            ]);

            // 4. Registrar movimiento de merma en Kardex
            $tipoMerma = TipoMovimiento::firstOrCreate(
                ['descripcion' => 'Transformación / Merma'],
                ['factor' => -1]
            );
            $almacen = Almacen::first();

            if ($almacen) {
                Movimiento::create([
                    'id_inventario' => $origen->id_inventario,
                    'id_almacen' => $almacen->id_almacen,
                    'id_usuario' => Auth::id(),
                    'id_tipo_movimiento' => $tipoMerma->id_tipo_movimiento,
                    'id_registro_lote' => $origen->id_registro_lote,
                    'cantidad' => round($mermaGramos / 1000, 2),
                    'cantidad_gramos' => $mermaGramos,
                    'motivo_observacion' => "Merma {$this->etapa} ({$porcentajeMerma}%) - Lote {$codigoLote}",
                ]);
            }
        });

        $this->reset(['id_inventario_origen', 'observaciones']);
        session()->flash('mensaje', "Proceso de {$this->etapa} registrado. Inventario y mermas actualizados.");
    }

    public function with(): array
    {
        $disponibles = Inventario::with('lote')
            ->where('tipo_cafe', $this->etapa === 'Pilado' ? 'Pergamino' : 'Verde')
            ->where('stock_actual', '>', 0)
            ->get();

        $porcentajePrevisto = $this->peso_entrada_kg > 0
            ? round((($this->peso_entrada_kg - $this->peso_salida_kg) / $this->peso_entrada_kg) * 100, 2)
            : 0;

        return [
            'disponibles' => $disponibles,
            'porcentajePrevisto' => $porcentajePrevisto,
            'stockPergamino' => Inventario::where('tipo_cafe', 'Pergamino')->sum('stock_actual'),
            'stockPilado' => Inventario::where('tipo_cafe', 'Verde')->sum('stock_actual'),
            'stockTostado' => Inventario::whereIn('tipo_cafe', ['Tostado', 'Molido'])->sum('stock_actual'),
            'transformaciones' => TransformacionCafe::with(['lote', 'usuario'])->orderByDesc('id_transformacion')->get(),
            'lotesResumen' => RegistroLote::with(['inventarios', 'transformaciones'])->orderByDesc('id_registro_lote')->get(),
        ];
    }
};
?>

<div class="space-y-6">
    @if (session('mensaje'))
        <div class="rounded-xl bg-[#490b1a] px-4 py-3 text-sm font-medium text-[#e5ded2] shadow">
            {{ session('mensaje') }}
        </div>
    @endif

    {{-- KPIs de Tostaduría --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-[#798da6]/30 bg-[#142841] p-5 text-[#e5ded2] shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#798da6]">Disponible en Pergamino</p>
            <p class="mt-1 text-3xl font-bold">{{ number_format($stockPergamino, 2) }} kg</p>
        </div>
        <div class="rounded-2xl border border-[#798da6]/30 bg-[#142841] p-5 text-[#e5ded2] shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#798da6]">Disponible Pilado (Verde)</p>
            <p class="mt-1 text-3xl font-bold">{{ number_format($stockPilado, 2) }} kg</p>
        </div>
        <div class="rounded-2xl border border-[#798da6]/30 bg-[#490b1a] p-5 text-[#e5ded2] shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#e5ded2]/80">Café Tostado Medio Disponible</p>
            <p class="mt-1 text-3xl font-bold">{{ number_format($stockTostado, 2) }} kg</p>
        </div>
    </div>

    {{-- Formulario de Pilado y Tueste Medio --}}
    <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-lg">
        <div class="bg-[#142841] px-6 py-4 text-[#e5ded2]">
            <h2 class="text-lg font-bold">Registro de Pilado y Tueste Medio</h2>
            <p class="text-xs text-[#798da6]">
                Perfil estándar: <strong class="text-[#e5ded2]">Tueste Medio</strong> &middot;
                Merma habitual Pilado: <strong class="text-[#e5ded2]">18% – 22%</strong> &middot;
                Merma habitual Tueste: <strong class="text-[#e5ded2]">13% – 20%</strong> &middot;
                Merma integral acumulada: <strong class="text-[#e5ded2]">30% – 40%</strong>
            </p>
        </div>

        <form wire:submit="registrarTransformacion" class="space-y-5 p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Proceso a Registrar *</label>
                    <select wire:model.live="etapa" class="mt-1 w-full rounded-xl border-2 border-[#490b1a]/50 bg-[#e5ded2]/30 px-3 py-2 text-sm font-bold text-[#490b1a]">
                        <option value="Tueste">Tueste Medio (Pilado → Tostado)</option>
                        <option value="Pilado">Pilado (Pergamino → Verde)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">
                        Lote {{ $etapa === 'Pilado' ? 'en Pergamino' : 'Pilado (Verde)' }} *
                    </label>
                    <select wire:model="id_inventario_origen" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                        <option value="">-- Seleccionar lote --</option>
                        @foreach ($disponibles as $disp)
                            <option value="{{ $disp->id_inventario }}">
                                {{ $disp->lote->codigo_lote ?? $disp->codigo_producto }} - {{ $disp->nombre_producto }} ({{ number_format($disp->stock_actual, 2) }} kg)
                            </option>
                        @endforeach
                    </select>
                    @error('id_inventario_origen') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Peso Entrada (kg) *</label>
                    <input type="number" step="0.01" wire:model.live="peso_entrada_kg" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                    @error('peso_entrada_kg') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Peso Obtenido (kg) *</label>
                    <input type="number" step="0.01" wire:model.live="peso_salida_kg" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                    @error('peso_salida_kg') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-[#798da6]/30 bg-[#e5ded2]/40 px-4 py-3">
                <div class="text-xs text-[#142841]">
                    <span class="font-bold">Merma calculada:</span>
                    <span class="ml-1 rounded-md bg-[#490b1a] px-2 py-0.5 font-bold text-[#e5ded2]">
                        {{ number_format(max(0, $peso_entrada_kg - $peso_salida_kg), 2) }} kg ({{ $porcentajePrevisto }}%)
                    </span>
                    <span class="ml-2 text-[#798da6]">
                        Rango esperado: {{ $etapa === 'Pilado' ? '18% a 22%' : '13% a 20% (Tueste Medio)' }}
                    </span>
                </div>
                <input type="text" wire:model="observaciones" placeholder="Notas de curva de tueste medio o pilado..." class="w-full rounded-xl border border-[#798da6]/50 bg-white px-3 py-1.5 text-xs sm:w-80">
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-xl bg-[#490b1a] px-6 py-2.5 text-sm font-bold text-[#e5ded2] shadow transition hover:bg-[#380814]">
                    Confirmar {{ $etapa === 'Pilado' ? 'Pilado' : 'Tueste Medio' }} y Descontar Stock
                </button>
            </div>
        </form>
    </div>

    {{-- Historial de Transformaciones y Mermas --}}
    <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-md">
        <div class="bg-[#142841] px-6 py-3.5 text-[#e5ded2]">
            <h3 class="text-sm font-bold uppercase tracking-wide">Historial de Pilados, Tueste Medio y Mermas</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#798da6]/20 text-sm">
                <thead class="bg-[#e5ded2]/55 text-xs font-bold uppercase text-[#142841]">
                    <tr>
                        <th class="px-4 py-3 text-left">Fecha</th>
                        <th class="px-4 py-3 text-left">Lote</th>
                        <th class="px-4 py-3 text-left">Etapa</th>
                        <th class="px-4 py-3 text-right">Entrada</th>
                        <th class="px-4 py-3 text-right">Obtenido</th>
                        <th class="px-4 py-3 text-right">Merma</th>
                        <th class="px-4 py-3 text-left">Control Rango</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#798da6]/15">
                    @foreach ($transformaciones as $t)
                        <tr>
                            <td class="px-4 py-3 text-xs text-[#798da6]">{{ $t->fecha_proceso?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <span class="font-bold text-[#490b1a]">{{ $t->lote->codigo_lote ?? '—' }}</span>
                                <span class="block text-xs text-[#142841]">{{ $t->lote->nombre_cafe ?? '' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-lg px-2.5 py-1 text-xs font-bold {{ $t->etapa === 'Tueste' ? 'bg-[#490b1a] text-[#e5ded2]' : 'bg-[#142841] text-[#e5ded2]' }}">
                                    {{ $t->etapa === 'Tueste' ? 'Tueste Medio' : 'Pilado' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-medium">{{ number_format($t->peso_entrada_gramos / 1000, 2) }} kg</td>
                            <td class="px-4 py-3 text-right font-bold text-[#142841]">{{ number_format($t->peso_salida_gramos / 1000, 2) }} kg</td>
                            <td class="px-4 py-3 text-right font-bold text-[#490b1a]">
                                {{ number_format($t->merma_gramos / 1000, 2) }} kg ({{ $t->porcentaje_merma }}%)
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($t->alerta_merma)
                                    <span class="rounded-md bg-[#490b1a]/15 px-2 py-1 font-bold text-[#490b1a]">{{ $t->mensaje_alerta }}</span>
                                @else
                                    <span class="rounded-md bg-[#142841]/10 px-2 py-1 font-semibold text-[#142841]">Rango habitual correcto</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

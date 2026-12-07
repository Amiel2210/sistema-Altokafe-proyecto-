<?php

use App\Models\Almacen;
use App\Models\Inventario;
use App\Models\Movimiento;
use App\Models\TipoMovimiento;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('Kardex y Despachos - Altokafe')] class extends Component
{
    public ?int $id_inventario = null;
    public float $cantidad_kg = 2.5;
    public string $tipo_destino = 'Cafetería Altokafe';
    public string $detalle_destino = 'Barra Principal - Cafetería Altokafe';
    public int $gramaje_paquete = 500;
    public string $observacion = '';
    public string $filtroDestino = '';

    public function updatedTipoDestino($value): void
    {
        $this->detalle_destino = match ($value) {
            'Cafetería Altokafe' => 'Barra Principal - Cafetería Altokafe',
            'Encomienda Nacional (Perú)' => 'Encomienda Nacional - Lima / Cusco',
            'Exportación (Otro País)' => 'Exportación Internacional',
            default => '',
        };
    }

    public function registrarDespacho(): void
    {
        $this->validate([
            'id_inventario' => 'required|exists:inventario,id_inventario',
            'cantidad_kg' => 'required|numeric|min:0.1',
            'tipo_destino' => 'required|string|max:60',
            'detalle_destino' => 'required|string|max:180',
        ]);

        $inv = Inventario::with('lote')->lockForUpdate()->findOrFail($this->id_inventario);

        if ((float) $inv->stock_actual < (float) $this->cantidad_kg) {
            $this->addError('cantidad_kg', "Stock insuficiente en almacén. Disponible: {$inv->stock_actual} kg.");
            return;
        }

        DB::transaction(function () use ($inv) {
            $gramos = (int) round($this->cantidad_kg * 1000);
            $paquetes = $this->gramaje_paquete > 0 ? (int) ceil($gramos / $this->gramaje_paquete) : null;

            $nuevoStockAlmacen = max(0, (float) $inv->stock_actual - $this->cantidad_kg);
            $nuevoStockCafeteria = $this->tipo_destino === 'Cafetería Altokafe'
                ? (float) $inv->stock_cafeteria + $this->cantidad_kg
                : (float) $inv->stock_cafeteria;

            $inv->update([
                'stock_actual' => $nuevoStockAlmacen,
                'stock_gramos' => max(0, (int) $inv->stock_gramos - $gramos),
                'stock_cafeteria' => $nuevoStockCafeteria,
            ]);

            $tipoDespacho = TipoMovimiento::firstOrCreate(
                ['descripcion' => 'Despacho / Envío'],
                ['factor' => -1]
            );
            $almacen = Almacen::where('nombre_almacen', 'like', '%Tostado%')->first() ?? Almacen::first();

            Movimiento::create([
                'id_inventario' => $inv->id_inventario,
                'id_almacen' => $almacen->id_almacen,
                'id_usuario' => Auth::id(),
                'id_tipo_movimiento' => $tipoDespacho->id_tipo_movimiento,
                'id_registro_lote' => $inv->id_registro_lote,
                'cantidad' => $this->cantidad_kg,
                'cantidad_gramos' => $gramos,
                'cantidad_paquetes' => $paquetes,
                'gramaje_paquete' => $this->gramaje_paquete,
                'tipo_destino' => $this->tipo_destino,
                'detalle_destino' => $this->detalle_destino,
                'destino_despacho' => "{$this->tipo_destino}: {$this->detalle_destino}",
                'motivo_observacion' => $this->observacion ?: "Envío de {$this->cantidad_kg} kg ({$this->tipo_destino})",
            ]);
        });

        $this->reset(['id_inventario', 'observacion']);
        session()->flash('mensaje', 'Despacho registrado correctamente.');
    }

    public function with(): array
    {
        $tostados = Inventario::with('lote')
            ->whereIn('tipo_cafe', ['Tostado', 'Molido'])
            ->where('stock_actual', '>', 0)
            ->get();

        $movimientos = Movimiento::with(['lote', 'inventario', 'tipoMovimiento', 'usuario'])
            ->when($this->filtroDestino, fn ($q) => $q->where('tipo_destino', $this->filtroDestino))
            ->orderByDesc('id_movimiento')
            ->get();

        return [
            'tostados' => $tostados,
            'movimientos' => $movimientos,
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

    {{-- Formulario de Envío / Despacho de Café Tostado --}}
    <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-lg">
        <div class="bg-[#142841] px-6 py-4 text-[#e5ded2]">
            <h2 class="text-lg font-bold">Despacho y Destino de Café Tostado</h2>
            <p class="text-xs text-[#798da6]">Envía lotes tostados a la Cafetería Altokafe, encomiendas regionales del Perú o exportación.</p>
        </div>

        <form wire:submit="registrarDespacho" class="space-y-4 p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Café Tostado / Lote *</label>
                    <select wire:model="id_inventario" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                        <option value="">-- Seleccionar lote tostado --</option>
                        @foreach ($tostados as $tos)
                            <option value="{{ $tos->id_inventario }}">
                                {{ $tos->lote->codigo_lote ?? $tos->codigo_producto }} - {{ $tos->nombre_producto }} ({{ number_format($tos->stock_actual, 2) }} kg)
                            </option>
                        @endforeach
                    </select>
                    @error('id_inventario') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Tipo de Destino *</label>
                    <select wire:model.live="tipo_destino" class="mt-1 w-full rounded-xl border-2 border-[#490b1a]/50 bg-[#e5ded2]/30 px-3 py-2 text-sm font-bold text-[#490b1a]">
                        <option value="Cafetería Altokafe">Cafetería Altokafe (Stock Barra)</option>
                        <option value="Encomienda Nacional (Perú)">Encomienda Nacional (Región del Perú)</option>
                        <option value="Exportación (Otro País)">Exportación (Otro País)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Cantidad Enviada (kg) *</label>
                    <input type="number" step="0.1" wire:model="cantidad_kg" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                    @error('cantidad_kg') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Presentación Bolsa</label>
                    <select wire:model="gramaje_paquete" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                        <option value="250">Bolsas de 250 g</option>
                        <option value="500">Bolsas de 500 g</option>
                        <option value="1000">Bolsas de 1,000 g (1 kg)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Destino Específico (Cafetería / Región / País) *</label>
                    <input type="text" wire:model="detalle_destino" placeholder="Ej. Encomienda Cusco / Lima o Cafetería Sede Central" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Observaciones / Guía de Envío</label>
                    <input type="text" wire:model="observacion" placeholder="Nro de guía o indicaciones..." class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-xl bg-[#490b1a] px-6 py-2.5 text-sm font-bold text-[#e5ded2] shadow transition hover:bg-[#380814]">
                    Registrar Envío / Despacho
                </button>
            </div>
        </form>
    </div>

    {{-- Historial Kardex y Destinos --}}
    <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-md">
        <div class="flex flex-wrap items-center justify-between gap-3 bg-[#142841] px-6 py-3.5 text-[#e5ded2]">
            <h3 class="text-sm font-bold uppercase tracking-wide">Historial Kardex y Trazabilidad de Destinos</h3>
            <select wire:model.live="filtroDestino" class="rounded-xl border border-[#798da6]/40 bg-white px-3 py-1.5 text-xs text-[#142841]">
                <option value="">Todos los movimientos</option>
                <option value="Cafetería Altokafe">Cafetería Altokafe</option>
                <option value="Encomienda Nacional (Perú)">Encomienda Nacional (Perú)</option>
                <option value="Exportación (Otro País)">Exportación (Otro País)</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#798da6]/20 text-sm">
                <thead class="bg-[#e5ded2]/55 text-xs font-bold uppercase text-[#142841]">
                    <tr>
                        <th class="px-4 py-3 text-left">Fecha</th>
                        <th class="px-4 py-3 text-left">Código Lote</th>
                        <th class="px-4 py-3 text-left">Movimiento</th>
                        <th class="px-4 py-3 text-left">Destino / Encomienda</th>
                        <th class="px-4 py-3 text-right">Cantidad</th>
                        <th class="px-4 py-3 text-left">Responsable</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#798da6]/15">
                    @foreach ($movimientos as $mov)
                        <tr>
                            <td class="px-4 py-3 text-xs text-[#798da6]">{{ $mov->fecha_hora?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <span class="font-bold text-[#490b1a]">{{ $mov->lote->codigo_lote ?? '—' }}</span>
                                <span class="block text-xs text-[#142841]">{{ $mov->inventario->nombre_producto ?? '' }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold text-[#142841]">{{ $mov->tipoMovimiento->descripcion ?? 'Movimiento' }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if ($mov->tipo_destino)
                                    <span class="rounded-md bg-[#142841] px-2 py-0.5 font-bold text-[#e5ded2]">{{ $mov->tipo_destino }}</span>
                                    <p class="mt-1 font-medium text-[#142841]">{{ $mov->detalle_destino }}</p>
                                @else
                                    <span class="text-[#798da6]">{{ $mov->motivo_observacion }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-[#490b1a]">{{ number_format($mov->cantidad, 2) }} kg</td>
                            <td class="px-4 py-3 text-xs text-[#142841]">{{ $mov->usuario->nombre ?? 'Sistema' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

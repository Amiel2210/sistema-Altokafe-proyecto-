<?php

use App\Models\Almacen;
use App\Models\Movimiento;
use App\Models\RegistroLote;
use App\Models\TipoMovimiento;
use App\Services\MovimientoStockService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public ?int $registro_lote_id = null;
    public ?int $almacen_id = null;
    public ?int $tipo_movimiento_id = null;
    public string $subtipo = 'consumo';
    public float|string $cantidad = '';
    public string $area_destino = 'Barra Espresso';
    public string $motivo = '';
    public string $observacion = '';

    public function registrarMovimiento(MovimientoStockService $service): void
    {
        $this->validate([
            'registro_lote_id'   => 'required|exists:registro_lotes,id',
            'almacen_id'         => 'required|exists:almacenes,id',
            'tipo_movimiento_id' => 'required|exists:tipo_movimientos,id',
            'subtipo'            => 'required|in:entrada,consumo,merma',
            'cantidad'           => 'required|numeric|min:0.01',
            'area_destino'       => 'required_if:subtipo,consumo|string|max:100',
            'motivo'             => 'required_if:subtipo,merma|string|max:255',
        ]);

        try {
            $service->registrar([
                'registro_lote_id'   => $this->registro_lote_id,
                'almacen_id'         => $this->almacen_id,
                'tipo_movimiento_id' => $this->tipo_movimiento_id,
                'usuario_id'         => Auth::id(),
                'subtipo'            => $this->subtipo,
                'cantidad'           => (float) $this->cantidad,
                'area_destino'       => $this->area_destino,
                'motivo'             => $this->motivo,
                'observacion'        => $this->observacion,
            ]);

            $this->reset(['cantidad', 'motivo', 'observacion']);
            session()->flash('ok', 'Movimiento registrado y stock actualizado correctamente.');
        } catch (\Throwable $e) {
            $this->addError('cantidad', $e->getMessage());
        }
    }

    public function with(): array
    {
        return [
            'lotes'       => RegistroLote::orderByDesc('id')->get(),
            'almacenes'   => Almacen::all(),
            'tipos'       => TipoMovimiento::all(),
            'movimientos' => Movimiento::with(['lote', 'almacen', 'tipoMovimiento', 'usuario'])
                ->latest('fecha_movimiento')
                ->paginate(15),
        ];
    }
};
?>

<div class="max-w-6xl mx-auto p-6 space-y-8">
    <div class="bg-white p-6 rounded-xl shadow border border-stone-200">
        <h2 class="text-lg font-bold text-stone-800 mb-4">Registrar Movimiento / Consumo / Merma</h2>

        @if (session('ok'))
            <div class="mb-4 p-3 rounded-lg bg-emerald-50 text-emerald-800 text-sm">{{ session('ok') }}</div>
        @endif

        <form wire:submit="registrarMovimiento" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-stone-600">Operación</label>
                <select wire:model.live="subtipo" class="mt-1 w-full rounded-lg border-stone-300">
                    <option value="entrada">Entrada de Lote</option>
                    <option value="consumo">Consumo en Barra</option>
                    <option value="merma">Merma (Tueste / Calibración)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-600">Lote de Café</label>
                <select wire:model="registro_lote_id" class="mt-1 w-full rounded-lg border-stone-300">
                    <option value="">Seleccione lote...</option>
                    @foreach($lotes as $lote)
                        <option value="{{ $lote->id }}">{{ $lote->codigo_lote ?? "Lote #{$lote->id}" }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-600">Almacén</label>
                <select wire:model="almacen_id" class="mt-1 w-full rounded-lg border-stone-300">
                    <option value="">Seleccione almacén...</option>
                    @foreach($almacenes as $almacen)
                        <option value="{{ $almacen->id }}">{{ $almacen->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-600">Tipo Movimiento (Catálogo)</label>
                <select wire:model="tipo_movimiento_id" class="mt-1 w-full rounded-lg border-stone-300">
                    <option value="">Seleccione tipo...</option>
                    @foreach($tipos as $tipo)
                        <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-600">Cantidad (kg)</label>
                <input type="number" step="0.01" wire:model="cantidad" class="mt-1 w-full rounded-lg border-stone-300">
                @error('cantidad') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            @if($subtipo === 'consumo')
                <div>
                    <label class="block text-xs font-semibold text-stone-600">Área de Destino</label>
                    <input type="text" wire:model="area_destino" class="mt-1 w-full rounded-lg border-stone-300">
                </div>
            @elseif($subtipo === 'merma')
                <div>
                    <label class="block text-xs font-semibold text-stone-600">Motivo de Merma</label>
                    <input type="text" wire:model="motivo" placeholder="Ej. Pérdida por tueste 14%" class="mt-1 w-full rounded-lg border-stone-300">
                </div>
            @endif

            <div class="md:col-span-3 flex justify-end">
                <button type="submit" class="px-5 py-2 bg-amber-800 hover:bg-amber-900 text-white rounded-lg font-medium">
                    Guardar Movimiento
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow border border-stone-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-stone-100 text-stone-700 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Lote</th>
                    <th class="px-4 py-3">Almacén</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Cantidad</th>
                    <th class="px-4 py-3">Responsable</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @foreach($movimientos as $mov)
                    <tr>
                        <td class="px-4 py-3">{{ $mov->fecha_movimiento }}</td>
                        <td class="px-4 py-3">{{ $mov->lote->codigo_lote ?? $mov->registro_lote_id }}</td>
                        <td class="px-4 py-3">{{ $mov->almacen->nombre ?? $mov->almacen_id }}</td>
                        <td class="px-4 py-3">{{ $mov->tipoMovimiento->nombre ?? '-' }}</td>
                        <td class="px-4 py-3 font-semibold">{{ number_format($mov->cantidad, 2) }} kg</td>
                        <td class="px-4 py-3">{{ $mov->usuario->nombre ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $movimientos->links() }}</div>
    </div>
</div>

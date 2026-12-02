<?php

use App\Models\Almacen;
use App\Models\Inventario;
use App\Models\Movimiento;
use App\Models\RegistroLote;
use App\Models\TipoMovimiento;
use App\Models\Usuario;
use App\Services\MovimientoStockService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public string $id_inventario = '';
    public string $id_almacen = '';
    public string $id_usuario = '';
    public string $id_tipo_movimiento = '';
    public string $id_registro_lote = '';
    public string $cantidad = '';
    public string $motivo_observacion = '';
    public string $causa_merma = '';
    public string $evidencia_url = '';
    public string $mensaje = '';

    #[Computed]
    public function productos()
    {
        return Inventario::with(['controlesStock.almacen'])
            ->orderBy('nombre_producto')
            ->get();
    }

    #[Computed]
    public function movimientos()
    {
        return Movimiento::with(['inventario', 'almacen', 'usuario', 'tipoMovimiento', 'lote', 'merma'])
            ->orderByDesc('fecha_hora')
            ->limit(15)
            ->get();
    }

    #[Computed]
    public function almacenes() { return Almacen::all(); }

    #[Computed]
    public function usuarios() { return Usuario::where('activo', true)->get(); }

    #[Computed]
    public function tiposMovimiento() { return TipoMovimiento::all(); }

    #[Computed]
    public function lotesAprobados()
    {
        return RegistroLote::with('proveedor')
            ->where('estado_catacion', true)
            ->where('puntaje', '>=', 80)
            ->get();
    }

    public function registrarMovimiento(MovimientoStockService $servicio): void
    {
        Gate::authorize('registrar-movimiento');

        $this->mensaje = '';

        $datos = $this->validate([
            'id_inventario' => 'required|exists:inventario,id_inventario',
            'id_almacen' => 'required|exists:almacenes,id_almacen',
            'id_usuario' => 'required|exists:usuarios,id_usuario',
            'id_tipo_movimiento' => 'required|exists:tipo_movimientos,id_tipo_movimiento',
            'id_registro_lote' => 'nullable|exists:registro_lotes,id_registro_lote',
            'cantidad' => 'required|numeric|gt:0',
            'motivo_observacion' => 'nullable|string',
            'causa_merma' => 'nullable|in:Error de tueste,Deterioro,Muestra,Otro',
            'evidencia_url' => 'nullable|string|max:255',
        ]);

        try {
            // Regla de Unidad III: el componente delega al Service
            $servicio->registrar($datos);
            $this->reset(['cantidad', 'motivo_observacion', 'causa_merma', 'evidencia_url']);
            $this->mensaje = 'Movimiento aplicado y stock recalculado automáticamente.';
        } catch (ValidationException $e) {
            foreach ($e->errors() as $campo => $mensajes) {
                $this->addError($campo, $mensajes[0]);
            }
        }
    }
};
?>

<div class="space-y-6">
    {{-- Stock Actual y Alertas de Reorden (R26, R28) --}}
    <div class="bg-white p-6 rounded-xl shadow-sm border border-stone-200">
        <h2 class="text-lg font-bold text-stone-800 mb-4">Inventario Consolidado y Alertas de Stock</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-100 text-stone-600 uppercase text-xs">
                    <tr>
                        <th class="px-3 py-2">Código</th>
                        <th class="px-3 py-2">Producto</th>
                        <th class="px-3 py-2">Categoría</th>
                        <th class="px-3 py-2">Stock Actual</th>
                        <th class="px-3 py-2">Estado / Alerta Reorden</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($this->productos as $prod)
                        @php
                            $control = $prod->controlesStock->first();
                            $enAlerta = $control && $prod->stock_actual <= $control->punto_reorden;
                        @endphp
                        <tr>
                            <td class="px-3 py-3 font-mono font-semibold">{{ $prod->codigo_producto }}</td>
                            <td class="px-3 py-3 font-medium">{{ $prod->nombre_producto }}</td>
                            <td class="px-3 py-3">{{ $prod->tipo_cafe }}</td>
                            <td class="px-3 py-3 font-bold text-base">
                                {{ $prod->stock_actual }} {{ $prod->unidad_medida }}
                            </td>
                            <td class="px-3 py-3">
                                @if ($enAlerta)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                        ALERTA REPOSICIÓN (Reorden: {{ $control->punto_reorden }} {{ $prod->unidad_medida }})
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                        Stock Óptimo
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-4 text-center text-stone-500">No hay productos en inventario.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Registro de Movimiento / Merma + Kardex --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @can('registrar-movimiento')
            <div class="bg-white p-6 rounded-xl shadow-sm border border-stone-200 h-fit">
                <h3 class="text-lg font-bold text-stone-800 mb-4">Registrar Movimiento / Merma</h3>

                @if ($mensaje)
                    <div class="mb-4 p-3 rounded-lg bg-emerald-50 text-emerald-800 text-sm border border-emerald-200">
                        {{ $mensaje }}
                    </div>
                @endif

                <form wire:submit="registrarMovimiento" class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Producto *</label>
                        <select wire:model="id_inventario" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            <option value="">-- Seleccionar --</option>
                            @foreach ($this->productos as $p)
                                <option value="{{ $p->id_inventario }}">{{ $p->nombre_producto }} ({{ $p->tipo_cafe }})</option>
                            @endforeach
                        </select>
                        @error('id_inventario') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium mb-1">Almacén *</label>
                            <select wire:model="id_almacen" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                <option value="">-- Almacén --</option>
                                @foreach ($this->almacenes as $a)
                                    <option value="{{ $a->id_almacen }}">{{ $a->nombre_almacen }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Operación *</label>
                            <select wire:model="id_tipo_movimiento" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                <option value="">-- Tipo --</option>
                                @foreach ($this->tiposMovimiento as $t)
                                    <option value="{{ $t->id_tipo_movimiento }}">{{ $t->descripcion }} ({{ $t->factor > 0 ? '+' : '-' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium mb-1">Responsable *</label>
                            <select wire:model="id_usuario" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                <option value="">-- Usuario --</option>
                                @foreach ($this->usuarios as $u)
                                    <option value="{{ $u->id_usuario }}">{{ $u->nombre }} ({{ $u->rol }})</option>
                                @endforeach
                            </select>
                            @error('id_usuario') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Cantidad *</label>
                            <input type="number" step="0.01" wire:model="cantidad" placeholder="Ej. 2.5"
                                   class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            @error('cantidad') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Lote de Origen (Obligatorio para café Verde/Tostado)</label>
                        <select wire:model="id_registro_lote" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            <option value="">-- No aplica / Insumo --</option>
                            @foreach ($this->lotesAprobados as $l)
                                <option value="{{ $l->id_registro_lote }}">{{ $l->codigo_lote }} - {{ $l->proveedor->nombre_finca }} ({{ $l->puntaje }} pts)</option>
                            @endforeach
                        </select>
                        @error('id_registro_lote') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="p-3 rounded-lg bg-stone-50 border border-stone-200 space-y-2">
                        <div class="text-xs font-semibold text-stone-600">Solo si es Merma (R23 / R29 / R30)</div>
                        <select wire:model="causa_merma" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                            <option value="">-- Causa de merma --</option>
                            <option value="Error de tueste">Error de tueste</option>
                            <option value="Deterioro">Deterioro</option>
                            <option value="Muestra">Muestra</option>
                            <option value="Otro">Otro</option>
                        </select>
                        @error('causa_merma') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

                        <input type="text" wire:model="evidencia_url" placeholder="URL evidencia (obligatorio si >= 5)"
                               class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                        @error('evidencia_url') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Motivo / Destino (Ej. Envío a cafetería o exportación)</label>
                        <input type="text" wire:model="motivo_observacion" placeholder="Detalle del movimiento..."
                               class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    </div>

                    <button type="submit" class="w-full bg-stone-900 hover:bg-stone-800 text-white font-semibold py-2.5 rounded-lg transition">
                        Registrar Movimiento
                    </button>
                </form>
            </div>
        @endcan

        <div class="{{ auth()->user()->can('registrar-movimiento') ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white p-6 rounded-xl shadow-sm border border-stone-200">
            <h3 class="text-lg font-bold text-stone-800 mb-4">Últimos Movimientos (Kardex de Trazabilidad)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-stone-100 text-stone-600 uppercase">
                        <tr>
                            <th class="px-2 py-2">Fecha</th>
                            <th class="px-2 py-2">Producto / Lote</th>
                            <th class="px-2 py-2">Almacén</th>
                            <th class="px-2 py-2">Operación</th>
                            <th class="px-2 py-2">Cant.</th>
                            <th class="px-2 py-2">Responsable</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @forelse ($this->movimientos as $mov)
                            <tr>
                                <td class="px-2 py-2.5 text-stone-500">{{ $mov->fecha_hora?->format('d/m H:i') }}</td>
                                <td class="px-2 py-2.5">
                                    <div class="font-semibold">{{ $mov->inventario->nombre_producto }}</div>
                                    @if ($mov->lote)
                                        <span class="text-amber-700 font-mono">Lote: {{ $mov->lote->codigo_lote }}</span>
                                    @endif
                                </td>
                                <td class="px-2 py-2.5">{{ $mov->almacen->nombre_almacen }}</td>
                                <td class="px-2 py-2.5">
                                    <span class="px-2 py-0.5 rounded {{ $mov->tipoMovimiento->factor > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $mov->tipoMovimiento->descripcion }}
                                    </span>
                                    @if ($mov->merma)
                                        <div class="text-rose-700 mt-0.5">Causa: {{ $mov->merma->causa_merma }}</div>
                                    @endif
                                </td>
                                <td class="px-2 py-2.5 font-bold">
                                    {{ $mov->tipoMovimiento->factor > 0 ? '+' : '-' }}{{ $mov->cantidad }}
                                </td>
                                <td class="px-2 py-2.5">{{ $mov->usuario->nombre }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-2 py-4 text-center text-stone-500">Sin movimientos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

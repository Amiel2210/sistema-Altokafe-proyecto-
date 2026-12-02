<?php

use App\Models\Catador;
use App\Models\Proveedor;
use App\Models\RegistroLote;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public string $codigo_lote = '';
    public string $id_proveedor = '';
    public string $id_catador = '';
    public ?string $puntaje = null;
    public string $observaciones = '';
    public string $mensaje = '';

    #[Computed]
    public function lotes()
    {
        return RegistroLote::with(['proveedor', 'catador'])
            ->orderBy('fecha_registro', 'asc')
            ->get();
    }

    #[Computed]
    public function proveedores()
    {
        return Proveedor::orderBy('nombre_finca')->get();
    }

    #[Computed]
    public function catadores()
    {
        return Catador::orderBy('nombre')->get();
    }

    public function guardarLote(): void
    {
        Gate::authorize('gestionar-lotes');

        $this->validate([
            'codigo_lote' => 'required|string|max:50|unique:registro_lotes,codigo_lote',
            'id_proveedor' => 'required|exists:proveedores,id_proveedor',
            'id_catador' => 'nullable|exists:catadores,id_catador',
            'puntaje' => 'nullable|numeric|min:0|max:100',
            'observaciones' => 'nullable|string',
        ], [
            'codigo_lote.unique' => 'Ese código de lote ya existe (R11).',
            'id_proveedor.required' => 'Selecciona la finca proveedora (R5).',
        ]);

        $estadoCatacion = false;

        if ($this->puntaje !== null && $this->puntaje !== '') {
            if (empty($this->id_catador)) {
                $this->addError('id_catador', 'Debes asignar un catador para registrar puntaje (R7).');
                return;
            }
            $catador = Catador::find($this->id_catador);
            if (!$catador || empty($catador->certificacion_grado)) {
                $this->addError('id_catador', 'El catador debe tener certificación registrada (R8).');
                return;
            }
            $estadoCatacion = true;
        }

        RegistroLote::create([
            'codigo_lote' => strtoupper(trim($this->codigo_lote)),
            'id_proveedor' => $this->id_proveedor,
            'id_catador' => $this->id_catador ?: null,
            'puntaje' => ($this->puntaje !== null && $this->puntaje !== '') ? $this->puntaje : null,
            'estado_catacion' => $estadoCatacion,
            'observaciones' => $this->observaciones ?: null,
        ]);

        $this->reset(['codigo_lote', 'id_proveedor', 'id_catador', 'puntaje', 'observaciones']);
        $this->mensaje = 'Lote registrado correctamente con fecha automática (R12).';
    }
};
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Panel Izquierdo: Formulario de Registro (Solo Admin y Tostador) --}}
    @can('gestionar-lotes')
        <div class="bg-white p-6 rounded-xl shadow-sm border border-stone-200 h-fit">
            <h2 class="text-lg font-bold text-stone-800 mb-4">Registrar Lote de Especialidad</h2>

            @if ($mensaje)
                <div class="mb-4 p-3 rounded-lg bg-emerald-50 text-emerald-800 text-sm border border-emerald-200">
                    {{ $mensaje }}
                </div>
            @endif

            <form wire:submit="guardarLote" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Código de Lote (Único) *</label>
                    <input type="text" wire:model="codigo_lote" placeholder="Ej. CAF-2026-003"
                           class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    @error('codigo_lote') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Proveedor / Finca *</label>
                    <select wire:model="id_proveedor" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        <option value="">-- Seleccionar finca --</option>
                        @foreach ($this->proveedores as $prov)
                            <option value="{{ $prov->id_proveedor }}">{{ $prov->nombre_finca }}</option>
                        @endforeach
                    </select>
                    @error('id_proveedor') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium mb-1">Catador Q Grader</label>
                        <select wire:model="id_catador" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            <option value="">Sin evaluar</option>
                            @foreach ($this->catadores as $cat)
                                <option value="{{ $cat->id_catador }}">{{ $cat->nombre }} {{ $cat->apellido }}</option>
                            @endforeach
                        </select>
                        @error('id_catador') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Puntaje SCA</label>
                        <input type="number" step="0.25" wire:model="puntaje" placeholder="Ej. 85.50"
                               class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        @error('puntaje') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Notas de Catación / Estado (Pergamino o Pilado)</label>
                    <textarea wire:model="observaciones" rows="3" placeholder="Ej. Caturra Lavado (Pergamino). Notas a chocolate y frutos rojos."
                              class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm"></textarea>
                </div>

                <button type="submit" class="w-full bg-amber-700 hover:bg-amber-800 text-white font-semibold py-2.5 rounded-lg transition">
                    Guardar Lote
                </button>
            </form>
        </div>
    @endcan

    {{-- Panel Derecho: Tabla de Trazabilidad --}}
    <div class="{{ auth()->user()->can('gestionar-lotes') ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white p-6 rounded-xl shadow-sm border border-stone-200">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-stone-800">Trazabilidad de Lotes (Orden FIFO para Tueste)</h2>
            <span class="text-xs px-2.5 py-1 rounded-full bg-stone-100 text-stone-600">
                Total: {{ $this->lotes->count() }} lotes
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-100 text-stone-600 uppercase text-xs">
                    <tr>
                        <th class="px-3 py-2">Código</th>
                        <th class="px-3 py-2">Finca / Origen</th>
                        <th class="px-3 py-2">Catación</th>
                        <th class="px-3 py-2">Puntaje</th>
                        <th class="px-3 py-2">Notas / Detalle</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($this->lotes as $lote)
                        <tr class="hover:bg-stone-50">
                            <td class="px-3 py-3 font-mono font-semibold text-amber-900">
                                {{ $lote->codigo_lote }}
                                <div class="text-xs text-stone-400 font-sans">{{ $lote->fecha_registro?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="px-3 py-3">
                                <div class="font-medium">{{ $lote->proveedor->nombre_finca }}</div>
                                <div class="text-xs text-stone-500">{{ $lote->proveedor->ubicacion }}</div>
                            </td>
                            <td class="px-3 py-3">
                                @if ($lote->estado_catacion)
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $lote->puntaje >= 80 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $lote->puntaje >= 80 ? 'Catado (Aprobado)' : 'Catado (Rechazado)' }}
                                    </span>
                                    <div class="text-xs text-stone-500 mt-1">{{ $lote->catador?->nombre }} {{ $lote->catador?->apellido }}</div>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                        Pendiente
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-3 font-bold">
                                {{ $lote->puntaje ?? '—' }}
                            </td>
                            <td class="px-3 py-3 text-xs text-stone-600 max-w-xs">
                                {{ $lote->observaciones ?? 'Sin observaciones' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-6 text-center text-stone-500">No hay lotes registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

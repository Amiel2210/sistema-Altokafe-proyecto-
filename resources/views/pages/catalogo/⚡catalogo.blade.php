<?php

use App\Models\Inventario;
use App\Models\RegistroLote;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public function mount(): void
    {
        Gate::authorize('acceso-barista');
    }

    #[Computed]
    public function lotesEspecialidad()
    {
        return RegistroLote::with(['proveedor', 'catador', 'inventarios'])
            ->where('estado_catacion', true)
            ->orderByDesc('puntaje')
            ->get();
    }

    #[Computed]
    public function stockDisponibleBarra()
    {
        return Inventario::with('lote')
            ->whereIn('tipo_cafe', ['Tostado', 'Molido'])
            ->where('stock_gramos', '>', 0)
            ->get();
    }
};
?>

<div class="space-y-6">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-stone-200">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-6">
            <div>
                <h1 class="text-xl font-bold text-stone-800">Catálogo y Ficha Sensorial de Café</h1>
                <p class="text-sm text-stone-500">Información técnica de origen, catación Q-Grader (&ge; 85 pts) y disponibilidad para atención al cliente.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-900 w-fit">
                Perfil Estándar: Tostado Medio
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @forelse ($this->lotesEspecialidad as $lote)
                @php
                    $stockTostado = $lote->inventarios->where('tipo_cafe', 'Tostado')->sum('stock_gramos');
                    $stockMolido  = $lote->inventarios->where('tipo_cafe', 'Molido')->sum('stock_gramos');
                @endphp
                <div class="border border-stone-200 rounded-xl p-5 bg-stone-50/70 space-y-3">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="text-xs font-mono font-bold text-amber-800">{{ $lote->codigo_lote }}</span>
                            <h2 class="text-lg font-bold text-stone-900">{{ $lote->variedad }} — {{ $lote->tipo_proceso }}</h2>
                            <p class="text-xs text-stone-600">
                                <strong>Finca:</strong> {{ $lote->proveedor->nombre_finca }} ({{ $lote->proveedor->ubicacion ?? 'Origen certificado' }})
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-3 py-1 rounded-lg bg-emerald-700 text-white font-bold text-sm">
                                {{ number_format($lote->puntaje, 2) }} pts SCA
                            </span>
                            <div class="text-[11px] text-stone-500 mt-1">{{ $lote->perfil_tostado }}</div>
                        </div>
                    </div>

                    <div class="p-3 rounded-lg bg-white border border-stone-200 text-sm">
                        <span class="text-xs font-semibold uppercase text-stone-500 block mb-1">Notas de Cata / Perfil Sensorial</span>
                        <p class="text-stone-800 font-medium">{{ $lote->notas_sensoriales ?? $lote->observaciones ?? 'Notas dulces y acidez balanceada.' }}</p>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-xs pt-1">
                        <div class="bg-white p-2 rounded border border-stone-200">
                            <span class="text-stone-500 block">Catador Q-Grader</span>
                            <span class="font-semibold text-stone-800">{{ $lote->catador?->nombre }} {{ $lote->catador?->apellido }}</span>
                            <span class="block text-[10px] text-stone-400">{{ $lote->catador?->certificacion_grado }}</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-stone-200">
                            <span class="text-stone-500 block">Stock Tostado</span>
                            <span class="font-bold text-stone-900">{{ number_format($stockTostado / 1000, 2) }} kg</span>
                            <span class="block text-[10px] text-stone-400">({{ number_format($stockTostado) }} g)</span>
                        </div>
                        <div class="bg-white p-2 rounded border border-stone-200">
                            <span class="text-stone-500 block">Stock Molido</span>
                            <span class="font-bold text-stone-900">{{ number_format($stockMolido / 1000, 2) }} kg</span>
                            <span class="block text-[10px] text-stone-400">({{ number_format($stockMolido) }} g)</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-2 text-center py-8 text-stone-500">No hay lotes catados disponibles en el catálogo.</div>
            @endforelse
        </div>
    </div>
</div>

<?php

use App\Models\Catador;
use App\Models\Proveedor;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('Proveedores y Catadores - Altokafe')] class extends Component
{
    public string $nombre_finca = '';
    public string $telefono = '';
    public string $ubicacion = '';
    public string $altitud = '';

    public string $cat_nombre = '';
    public string $cat_apellido = '';
    public string $cat_movil = '';
    public string $cat_direccion = '';
    public string $cat_certificacion = '';

    public function guardarProveedor(): void
    {
        $this->validate([
            'nombre_finca' => 'required|string|max:150',
            'telefono' => 'nullable|string|max:20',
            'ubicacion' => 'required|string|max:150',
            'altitud' => 'required|string|max:80',
        ]);

        Proveedor::create([
            'nombre_finca' => $this->nombre_finca,
            'telefono' => $this->telefono,
            'ubicacion' => $this->ubicacion,
            'altitud' => $this->altitud,
        ]);

        $this->reset(['nombre_finca', 'telefono', 'ubicacion', 'altitud']);
        session()->flash('mensaje', 'Proveedor / Finca registrado correctamente.');
    }

    public function guardarCatador(): void
    {
        $this->validate([
            'cat_nombre' => 'required|string|max:100',
            'cat_apellido' => 'required|string|max:100',
            'cat_movil' => 'required|string|max:20',
            'cat_direccion' => 'required|string|max:150',
            'cat_certificacion' => 'nullable|string|max:50',
        ]);

        Catador::create([
            'nombre' => $this->cat_nombre,
            'apellido' => $this->cat_apellido,
            'numero_movil' => $this->cat_movil,
            'direccion' => $this->cat_direccion,
            'certificacion_grado' => $this->cat_certificacion ?: 'Q-GRADER-PE',
        ]);

        $this->reset(['cat_nombre', 'cat_apellido', 'cat_movil', 'cat_direccion', 'cat_certificacion']);
        session()->flash('mensaje', 'Catador registrado correctamente en el sistema.');
    }

    public function with(): array
    {
        return [
            'proveedores' => Proveedor::withCount('lotes')->withSum('lotes', 'precio_compra')->orderBy('nombre_finca')->get(),
            'catadores' => Catador::withCount('lotes')->orderBy('nombre')->get(),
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

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Módulo Proveedores (sin contacto ni reglas) --}}
        <div class="space-y-4">
            <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-md">
                <div class="bg-[#142841] px-6 py-4 text-[#e5ded2]">
                    <h2 class="text-base font-bold">Nueva Finca / Proveedor</h2>
                    <p class="text-xs text-[#798da6]">Los datos de altitud y ubicación se completarán automáticamente al registrar lotes.</p>
                </div>
                <form wire:submit="guardarProveedor" class="space-y-3.5 p-6">
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#142841]">Nombre de Finca / Proveedor *</label>
                        <input type="text" wire:model="nombre_finca" placeholder="Ej. Finca Kemaluyoc" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        @error('nombre_finca') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#142841]">Teléfono</label>
                            <input type="text" wire:model="telefono" placeholder="984000000" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#142841]">Altitud *</label>
                            <input type="text" wire:model="altitud" placeholder="Ej. 1850 msnm" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                            @error('altitud') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#142841]">Ubicación / Lugar de Procedencia *</label>
                        <input type="text" wire:model="ubicacion" placeholder="Ej. Quillabamba, La Convención - Cusco" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        @error('ubicacion') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-[#490b1a] py-2.5 text-sm font-bold text-[#e5ded2] transition hover:bg-[#380814]">
                        Registrar Proveedor
                    </button>
                </form>
            </div>

            <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-md">
                <div class="border-b border-[#798da6]/20 bg-[#e5ded2]/50 px-6 py-3">
                    <h3 class="text-sm font-bold text-[#142841]">Directorio de Fincas Proveedoras</h3>
                </div>
                <table class="min-w-full divide-y divide-[#798da6]/20 text-sm">
                    <thead class="bg-[#142841] text-xs uppercase text-[#e5ded2]">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Finca / Ubicación</th>
                            <th class="px-4 py-2.5 text-left">Altitud</th>
                            <th class="px-4 py-2.5 text-right">Lotes / Compras</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#798da6]/15">
                        @foreach ($proveedores as $prov)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-[#142841]">{{ $prov->nombre_finca }}</p>
                                    <p class="text-xs text-[#798da6]">{{ $prov->ubicacion }} &middot; Tel: {{ $prov->telefono ?? '—' }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-[#490b1a]">{{ $prov->altitud ?? '—' }}</td>
                                <td class="px-4 py-3 text-right text-xs">
                                    <span class="font-bold text-[#142841]">{{ $prov->lotes_count }} lotes</span>
                                    <span class="block text-[#798da6]">S/ {{ number_format($prov->lotes_sum_precio_compra ?? 0, 2) }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Módulo Catadores --}}
        <div class="space-y-4">
            <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-md">
                <div class="bg-[#490b1a] px-6 py-4 text-[#e5ded2]">
                    <h2 class="text-base font-bold">Registrar Catador Evaluador</h2>
                    <p class="text-xs text-[#e5ded2]/80">Equipo autorizado para certificar puntajes y perfiles sensoriales.</p>
                </div>
                <form wire:submit="guardarCatador" class="space-y-3.5 p-6">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#142841]">Nombre *</label>
                            <input type="text" wire:model="cat_nombre" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#142841]">Apellido *</label>
                            <input type="text" wire:model="cat_apellido" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#142841]">Teléfono Móvil *</label>
                            <input type="text" wire:model="cat_movil" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#142841]">Certificación</label>
                            <input type="text" wire:model="cat_certificacion" placeholder="Q-GRADER-PE-2026" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#142841]">Dirección *</label>
                        <input type="text" wire:model="cat_direccion" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-[#142841] py-2.5 text-sm font-bold text-[#e5ded2] transition hover:bg-[#1e3a5f]">
                        Registrar Catador
                    </button>
                </form>
            </div>

            <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-md">
                <div class="border-b border-[#798da6]/20 bg-[#e5ded2]/50 px-6 py-3">
                    <h3 class="text-sm font-bold text-[#142841]">Catadores Registrados en el Sistema</h3>
                </div>
                <table class="min-w-full divide-y divide-[#798da6]/20 text-sm">
                    <thead class="bg-[#142841] text-xs uppercase text-[#e5ded2]">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Catador</th>
                            <th class="px-4 py-2.5 text-left">Certificación</th>
                            <th class="px-4 py-2.5 text-right">Lotes Evaluados</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#798da6]/15">
                        @foreach ($catadores as $cat)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-[#142841]">{{ $cat->nombre }} {{ $cat->apellido }}</p>
                                    <p class="text-xs text-[#798da6]">Móvil: {{ $cat->numero_movil }} &middot; {{ $cat->direccion }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-[#490b1a]">{{ $cat->certificacion_grado }}</td>
                                <td class="px-4 py-3 text-right text-xs font-bold text-[#142841]">{{ $cat->lotes_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

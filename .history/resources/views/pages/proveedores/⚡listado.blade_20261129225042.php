<?php

use App\Models\Proveedor;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public string $nombre_finca = '';
    public string $contacto = '';
    public string $telefono = '';
    public string $ubicacion = '';
    public string $mensaje = '';

    #[Computed]
    public function proveedores()
    {
        return Proveedor::with('lotes')
            ->orderBy('nombre_finca')
            ->get();
    }

    public function guardarProveedor(): void
    {
        $this->validate([
            'nombre_finca' => 'required|string|max:150',
            'contacto' => 'nullable|string|max:100',
            'telefono' => 'nullable|string|max:20',
            'ubicacion' => 'nullable|string|max:150',
        ]);

        Proveedor::create([
            'nombre_finca' => $this->nombre_finca,
            'contacto' => $this->contacto ?: null,
            'telefono' => $this->telefono ?: null,
            'ubicacion' => $this->ubicacion ?: null,
        ]);

        $this->reset(['nombre_finca', 'contacto', 'telefono', 'ubicacion']);
        $this->mensaje = 'Finca proveedora registrada.';
    }
};
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-xl shadow-sm border border-stone-200 h-fit">
        <h2 class="text-lg font-bold text-stone-800 mb-4">Nueva Finca / Proveedor</h2>

        @if ($mensaje)
            <div class="mb-4 p-3 rounded-lg bg-emerald-50 text-emerald-800 text-sm">{{ $mensaje }}</div>
        @endif

        <form wire:submit="guardarProveedor" class="space-y-3">
            <div>
                <label class="block text-sm font-medium mb-1">Nombre de Finca *</label>
                <input type="text" wire:model="nombre_finca" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                @error('nombre_finca') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Contacto (Opcional inicio - R6)</label>
                <input type="text" wire:model="contacto" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Teléfono</label>
                <input type="text" wire:model="telefono" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Ubicación / Altitud</label>
                <input type="text" wire:model="ubicacion" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full bg-amber-700 hover:bg-amber-800 text-white font-semibold py-2.5 rounded-lg">
                Registrar Proveedor
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-sm border border-stone-200">
        <h2 class="text-lg font-bold text-stone-800 mb-4">Directorio de Fincas Proveedoras</h2>
        <table class="w-full text-sm text-left">
            <thead class="bg-stone-100 text-stone-600 uppercase text-xs">
                <tr>
                    <th class="px-3 py-2">Finca</th>
                    <th class="px-3 py-2">Contacto</th>
                    <th class="px-3 py-2">Ubicación</th>
                    <th class="px-3 py-2">Lotes Registrados</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @forelse ($this->proveedores as $prov)
                    <tr>
                        <td class="px-3 py-3 font-semibold">{{ $prov->nombre_finca }}</td>
                        <td class="px-3 py-3">
                            {{ $prov->contacto ?? 'Pendiente (R6)' }}
                            <div class="text-xs text-stone-500">{{ $prov->telefono }}</div>
                        </td>
                        <td class="px-3 py-3 text-xs text-stone-600">{{ $prov->ubicacion ?? '—' }}</td>
                        <td class="px-3 py-3 font-bold">{{ $prov->lotes->count() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-6 text-center text-stone-500">No hay proveedores registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

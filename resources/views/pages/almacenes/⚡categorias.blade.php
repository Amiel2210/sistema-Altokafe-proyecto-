<?php

use App\Models\Almacen;
use App\Models\Categoria;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

new class extends Component {
    public string $nombreCategoria = '';
    public string $descripcionCategoria = '';
    public ?int $editandoCategoriaId = null;

    public string $nombreAlmacen = '';
    public string $ubicacionAlmacen = '';
    public ?int $editandoAlmacenId = null;

    public function mount(): void
    {
        Gate::authorize('solo-admin');
    }

    public function guardarCategoria(): void
    {
        Gate::authorize('solo-admin');

        $this->validate([
            'nombreCategoria'      => 'required|string|min:3|max:100',
            'descripcionCategoria' => 'nullable|string|max:255',
        ], [
            'nombreCategoria.required' => 'El nombre de la categoría es obligatorio.',
            'nombreCategoria.min'      => 'El nombre debe tener al menos 3 caracteres.',
        ]);

        if ($this->editandoCategoriaId) {
            Categoria::where('id_categoria', $this->editandoCategoriaId)->update([
                'nombre'      => $this->nombreCategoria,
                'descripcion' => $this->descripcionCategoria,
            ]);
            session()->flash('mensaje', 'Categoría actualizada correctamente.');
        } else {
            Categoria::create([
                'nombre'      => $this->nombreCategoria,
                'descripcion' => $this->descripcionCategoria,
            ]);
            session()->flash('mensaje', 'Categoría creada correctamente.');
        }

        $this->reset(['nombreCategoria', 'descripcionCategoria', 'editandoCategoriaId']);
    }

    public function editarCategoria(int $id): void
    {
        Gate::authorize('solo-admin');
        $cat = Categoria::findOrFail($id);
        $this->editandoCategoriaId = $cat->id_categoria;
        $this->nombreCategoria = $cat->nombre;
        $this->descripcionCategoria = (string) ($cat->descripcion ?? '');
    }

    public function eliminarCategoria(int $id): void
    {
        Gate::authorize('solo-admin');
        Categoria::where('id_categoria', $id)->delete();
        session()->flash('mensaje', 'Categoría eliminada.');
    }

    public function guardarAlmacen(): void
    {
        Gate::authorize('solo-admin');

        $this->validate([
            'nombreAlmacen'    => 'required|string|min:3|max:120',
            'ubicacionAlmacen' => 'required|string|min:3|max:200',
        ], [
            'nombreAlmacen.required'    => 'El nombre del almacén es obligatorio.',
            'ubicacionAlmacen.required' => 'La ubicación es obligatoria.',
        ]);

        $colNombre = Schema::hasColumn('almacenes', 'nombre') ? 'nombre' : 'nombre_almacen';
        $colUbic   = Schema::hasColumn('almacenes', 'ubicacion') ? 'ubicacion' : 'direccion';

        if ($this->editandoAlmacenId) {
            Almacen::where('id_almacen', $this->editandoAlmacenId)->update([
                $colNombre => $this->nombreAlmacen,
                $colUbic   => $this->ubicacionAlmacen,
            ]);
            session()->flash('mensaje', 'Almacén actualizado correctamente.');
        } else {
            Almacen::create([
                $colNombre => $this->nombreAlmacen,
                $colUbic   => $this->ubicacionAlmacen,
            ]);
            session()->flash('mensaje', 'Almacén creado correctamente.');
        }

        $this->reset(['nombreAlmacen', 'ubicacionAlmacen', 'editandoAlmacenId']);
    }

    public function editarAlmacen(int $id): void
    {
        Gate::authorize('solo-admin');
        $alm = Almacen::findOrFail($id);
        $this->editandoAlmacenId = $alm->id_almacen;
        $this->nombreAlmacen = $alm->nombre ?? $alm->nombre_almacen ?? '';
        $this->ubicacionAlmacen = $alm->ubicacion ?? $alm->direccion ?? '';
    }

    public function eliminarAlmacen(int $id): void
    {
        Gate::authorize('solo-admin');
        Almacen::where('id_almacen', $id)->delete();
        session()->flash('mensaje', 'Almacén eliminado.');
    }

    public function with(): array
    {
        return [
            'categorias' => Categoria::orderBy('id_categoria', 'desc')->get(),
            'almacenes'  => Almacen::orderBy('id_almacen', 'desc')->get(),
        ];
    }
};
?>

<div class="max-w-6xl mx-auto p-6 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-[#2b1d14]">CRUD de Categorías y Almacenes</h1>
            <p class="text-sm text-[#6b584c]">Administración de catálogos maestros de almacenamiento de Altokafe.</p>
        </div>
        <a href="{{ route('inventario.index') }}"
           class="rounded-xl bg-[#490b1a] px-4 py-2 text-sm font-semibold text-white hover:bg-[#360813]">
            ← Volver a Inventario
        </a>
    </div>

    @if (session('mensaje'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-sm font-medium text-emerald-800">
            {{ session('mensaje') }}
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- CRUD Categorías --}}
        <div class="rounded-2xl bg-white p-6 shadow border border-[#e5ded2] space-y-4">
            <h2 class="text-lg font-bold text-[#490b1a]">
                {{ $editandoCategoriaId ? 'Editar Categoría' : 'Nueva Categoría de Café' }}
            </h2>

            <form wire:submit="guardarCategoria" class="space-y-3">
                <div>
                    <input type="text" wire:model="nombreCategoria" placeholder="Nombre (ej. Café Pergamino)"
                           class="w-full rounded-xl border border-[#d6cbbd] px-3 py-2 text-sm">
                    @error('nombreCategoria') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <input type="text" wire:model="descripcionCategoria" placeholder="Descripción breve"
                           class="w-full rounded-xl border border-[#d6cbbd] px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-xl bg-[#490b1a] px-4 py-2 text-sm font-semibold text-white">
                    {{ $editandoCategoriaId ? 'Actualizar Categoría' : 'Guardar Categoría' }}
                </button>
            </form>

            <table class="w-full text-sm text-left border-t border-[#e5ded2]">
                <thead>
                    <tr class="text-xs uppercase text-[#6b584c]">
                        <th class="py-2">Nombre</th>
                        <th class="py-2 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1ece4]">
                    @forelse ($categorias as $cat)
                        <tr>
                            <td class="py-2">
                                <div class="font-semibold">{{ $cat->nombre }}</div>
                                <div class="text-xs text-[#6b584c]">{{ $cat->descripcion }}</div>
                            </td>
                            <td class="py-2 text-right space-x-2">
                                <button wire:click="editarCategoria({{ $cat->id_categoria }})" class="text-amber-700 font-semibold">Editar</button>
                                <button wire:click="eliminarCategoria({{ $cat->id_categoria }})" wire:confirm="¿Eliminar esta categoría?" class="text-red-600 font-semibold">Eliminar</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-3 text-center text-[#6b584c]">Sin categorías registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- CRUD Almacenes --}}
        <div class="rounded-2xl bg-white p-6 shadow border border-[#e5ded2] space-y-4">
            <h2 class="text-lg font-bold text-[#490b1a]">
                {{ $editandoAlmacenId ? 'Editar Almacén' : 'Nuevo Almacén' }}
            </h2>

            <form wire:submit="guardarAlmacen" class="space-y-3">
                <div>
                    <input type="text" wire:model="nombreAlmacen" placeholder="Nombre del almacén"
                           class="w-full rounded-xl border border-[#d6cbbd] px-3 py-2 text-sm">
                    @error('nombreAlmacen') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <input type="text" wire:model="ubicacionAlmacen" placeholder="Ubicación / Dirección"
                           class="w-full rounded-xl border border-[#d6cbbd] px-3 py-2 text-sm">
                    @error('ubicacionAlmacen') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                </div>
                <button type="submit" class="rounded-xl bg-[#490b1a] px-4 py-2 text-sm font-semibold text-white">
                    {{ $editandoAlmacenId ? 'Actualizar Almacén' : 'Guardar Almacén' }}
                </button>
            </form>

            <table class="w-full text-sm text-left border-t border-[#e5ded2]">
                <thead>
                    <tr class="text-xs uppercase text-[#6b584c]">
                        <th class="py-2">Almacén</th>
                        <th class="py-2 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1ece4]">
                    @forelse ($almacenes as $alm)
                        <tr>
                            <td class="py-2">
                                <div class="font-semibold">{{ $alm->nombre ?? $alm->nombre_almacen }}</div>
                                <div class="text-xs text-[#6b584c]">{{ $alm->ubicacion ?? $alm->direccion }}</div>
                            </td>
                            <td class="py-2 text-right space-x-2">
                                <button wire:click="editarAlmacen({{ $alm->id_almacen }})" class="text-amber-700 font-semibold">Editar</button>
                                <button wire:click="eliminarAlmacen({{ $alm->id_almacen }})" wire:confirm="¿Eliminar este almacén?" class="text-red-600 font-semibold">Eliminar</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-3 text-center text-[#6b584c]">Sin almacenes registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

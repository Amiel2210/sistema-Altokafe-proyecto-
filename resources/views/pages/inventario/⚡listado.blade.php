<?php

use App\Models\Almacen;
use App\Models\Catador;
use App\Models\Categoria;
use App\Models\Inventario;
use App\Models\Movimiento;
use App\Models\Proveedor;
use App\Models\RegistroLote;
use App\Services\MovimientoInventarioService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] #[Title('Inventario, CRUD y Kardex - Altokafe')] class extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'tailwind';

    // Formulario de Ingreso de Lote / Producto
    public string $codigo_lote = '';
    public $id_proveedor = '';
    public $id_catador = '';
    public $id_categoria = '';
    public $id_almacen = '';
    public string $nombre_cafe = '';
    public string $variedad = 'Bourbon Rosado';
    public string $tipo_proceso = 'Lavado';
    public string $altitud = '';
    public string $estado_entrega = 'Pergamino';
    public $cantidad_kg = 50;
    public $precio_por_kg = 20;
    public $precio_compra = 1000;
    public $porcentaje_humedad = 11.2;
    public $puntaje = 86.0;
    public string $nota_aroma = '';
    public string $nota_acidez_dulzor = '';
    public string $nota_cuerpo = '';
    public string $nota_retrogusto_balance = '';
    public string $nota_floral = '';
    public string $nota_frutal = '';
    public string $nota_dulce = '';
    public string $nota_cacao = '';
    public string $observaciones = '';

    // Modal Editar Producto
    public bool $modalEditarAbierto = false;
    public ?int $edit_id_inventario = null;
    public string $edit_codigo_producto = '';
    public string $edit_nombre_producto = '';
    public string $edit_tipo_cafe = 'Pergamino';
    public $edit_id_categoria = '';
    public $edit_id_almacen = '';
    public $edit_stock_minimo = 15;

    // Modal Entrada / Salida Kardex
    public bool $modalMovimientoAbierto = false;
    public ?int $mov_id_inventario = null;
    public string $mov_producto_nombre = '';
    public string $mov_tipo = 'entrada';
    public $mov_cantidad = 5;
    public string $mov_motivo = '';

    // Paneles rápidos
    public bool $mostrarNuevoProveedor = false;
    public string $nuevo_nombre_finca = '';
    public string $nuevo_telefono = '';
    public string $nuevo_ubicacion = '';
    public string $nuevo_altitud = '';

    public bool $mostrarNuevoCatador = false;
    public string $catador_nombre = '';
    public string $catador_apellido = '';
    public string $catador_movil = '';
    public string $catador_direccion = '';
    public string $catador_certificacion = '';

    // Filtros y búsqueda
    public string $busqueda = '';
    public string $filtroEstado = '';
    public string $filtroAlmacen = '';

    public function mount(): void
    {
        $this->generarSiguienteCodigo();
        $this->id_almacen = Almacen::value('id_almacen') ?? '';
        $this->id_categoria = Categoria::value('id_categoria') ?? '';
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroEstado(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroAlmacen(): void
    {
        $this->resetPage();
    }

    public function generarSiguienteCodigo(): void
    {
        $ultimo = RegistroLote::orderByDesc('id_registro_lote')->first();
        $siguiente = $ultimo ? ($ultimo->id_registro_lote + 1) : 1;
        $this->codigo_lote = 'CAF-' . date('Y') . '-' . str_pad((string) $siguiente, 3, '0', STR_PAD_LEFT);
    }

    public function updatedIdProveedor($value): void
    {
        if ($value) {
            $prov = Proveedor::find((int) $value);
            if ($prov) {
                $this->altitud = $prov->altitud ?: ($prov->ubicacion ?? '');
            }
        }
    }

    public function guardarProveedorRapido(): void
    {
        $this->validate([
            'nuevo_nombre_finca' => 'required|string|max:150',
            'nuevo_telefono' => 'nullable|string|max:20',
            'nuevo_ubicacion' => 'required|string|max:150',
            'nuevo_altitud' => 'required|string|max:80',
        ], [
            'nuevo_nombre_finca.required' => 'El nombre de la finca es obligatorio.',
            'nuevo_ubicacion.required' => 'La ubicación es obligatoria.',
            'nuevo_altitud.required' => 'La altitud es obligatoria.',
        ]);

        $prov = Proveedor::create([
            'nombre_finca' => $this->nuevo_nombre_finca,
            'telefono' => $this->nuevo_telefono,
            'ubicacion' => $this->nuevo_ubicacion,
            'altitud' => $this->nuevo_altitud,
        ]);

        $this->id_proveedor = $prov->id_proveedor;
        $this->altitud = $prov->altitud;
        $this->reset(['nuevo_nombre_finca', 'nuevo_telefono', 'nuevo_ubicacion', 'nuevo_altitud', 'mostrarNuevoProveedor']);
        session()->flash('mensaje', 'Proveedor registrado y seleccionado.');
    }

    public function guardarCatadorRapido(): void
    {
        $this->validate([
            'catador_nombre' => 'required|string|max:100',
            'catador_apellido' => 'required|string|max:100',
            'catador_movil' => 'required|string|max:20',
            'catador_direccion' => 'required|string|max:150',
            'catador_certificacion' => 'nullable|string|max:50',
        ], [
            'catador_nombre.required' => 'El nombre del catador es obligatorio.',
            'catador_apellido.required' => 'El apellido del catador es obligatorio.',
            'catador_movil.required' => 'El móvil es obligatorio.',
            'catador_direccion.required' => 'La dirección es obligatoria.',
        ]);

        $cat = Catador::create([
            'nombre' => $this->catador_nombre,
            'apellido' => $this->catador_apellido,
            'numero_movil' => $this->catador_movil,
            'direccion' => $this->catador_direccion,
            'certificacion_grado' => $this->catador_certificacion ?: 'SCA-CATADOR',
        ]);

        $this->id_catador = $cat->id_catador;
        $this->reset(['catador_nombre', 'catador_apellido', 'catador_movil', 'catador_direccion', 'catador_certificacion', 'mostrarNuevoCatador']);
        session()->flash('mensaje', 'Catador registrado y asignado al lote.');
    }

    public function registrarLote(MovimientoInventarioService $movimientoService): void
    {
        Gate::authorize('operar-movimientos');

        $this->validate([
            'codigo_lote' => 'required|string|max:50|unique:registro_lotes,codigo_lote',
            'id_proveedor' => 'required|exists:proveedores,id_proveedor',
            'id_catador' => 'required|exists:catadores,id_catador',
            'nombre_cafe' => 'required|string|max:120',
            'variedad' => 'required|string|max:80',
            'tipo_proceso' => 'required|string|max:50',
            'altitud' => 'required|string|max:80',
            'estado_entrega' => 'required|in:Pergamino,Pilado',
            'cantidad_kg' => 'required|numeric|min:1',
            'precio_por_kg' => 'required|numeric|min:0.1',
            'precio_compra' => 'required|numeric|min:1',
            'puntaje' => 'required|numeric|min:85|max:100',
            'nota_aroma' => 'required|string|max:500',
            'nota_acidez_dulzor' => 'required|string|max:500',
            'nota_cuerpo' => 'required|string|max:500',
            'nota_retrogusto_balance' => 'required|string|max:500',
        ], [
            'codigo_lote.required' => 'El código de lote es obligatorio.',
            'codigo_lote.unique' => 'Este código de lote ya existe.',
            'id_proveedor.required' => 'Selecciona un proveedor o finca.',
            'id_catador.required' => 'Selecciona un catador evaluador.',
            'nombre_cafe.required' => 'Ingresa el nombre del café.',
            'cantidad_kg.min' => 'La cantidad mínima de ingreso es 1 kg.',
            'puntaje.min' => 'Solo se aceptan lotes de especialidad con puntaje igual o superior a 85 puntos.',
            'nota_aroma.required' => 'Registra las notas de aroma.',
            'nota_acidez_dulzor.required' => 'Registra las notas de acidez y dulzor.',
            'nota_cuerpo.required' => 'Registra las notas de cuerpo.',
            'nota_retrogusto_balance.required' => 'Registra las notas de retrogusto y balance.',
        ]);

        DB::transaction(function () use ($movimientoService) {
            $cantidadKg = (float) $this->cantidad_kg;
            $precioPorKg = (float) $this->precio_por_kg;
            $precioCompra = (float) $this->precio_compra > 0
                ? (float) $this->precio_compra
                : round($cantidadKg * $precioPorKg, 2);
            $gramos = (int) round($cantidadKg * 1000);

            $resumenNotas = collect([$this->nota_floral, $this->nota_frutal, $this->nota_dulce, $this->nota_cacao])
                ->filter()
                ->implode(', ');

            $lote = RegistroLote::create([
                'codigo_lote' => $this->codigo_lote,
                'nombre_cafe' => $this->nombre_cafe,
                'variedad' => $this->variedad,
                'tipo_proceso' => $this->tipo_proceso,
                'altitud' => $this->altitud,
                'estado_entrega' => $this->estado_entrega,
                'porcentaje_humedad' => (float) ($this->porcentaje_humedad ?: 11.2),
                'perfil_tostado' => 'Tueste Medio',
                'id_proveedor' => (int) $this->id_proveedor,
                'id_catador' => (int) $this->id_catador,
                'puntaje' => (float) $this->puntaje,
                'estado_catacion' => true,
                'precio_compra' => $precioCompra,
                'precio_por_kg' => $precioPorKg,
                'observaciones' => $this->observaciones,
                'notas_sensoriales' => $resumenNotas ?: $this->nota_aroma,
                'nota_aroma' => $this->nota_aroma,
                'nota_acidez_dulzor' => $this->nota_acidez_dulzor,
                'nota_cuerpo' => $this->nota_cuerpo,
                'nota_retrogusto_balance' => $this->nota_retrogusto_balance,
                'peso_inicial_gramos' => $gramos,
            ]);

            $tipoInventario = $this->estado_entrega === 'Pilado' ? 'Verde' : 'Pergamino';
            $prefijo = $this->estado_entrega === 'Pilado' ? 'VER-' : 'PER-';

            $inv = Inventario::create([
                'id_registro_lote' => $lote->id_registro_lote,
                'id_categoria' => $this->id_categoria ?: null,
                'id_almacen' => $this->id_almacen ?: Almacen::value('id_almacen'),
                'codigo_producto' => $prefijo . $lote->codigo_lote,
                'nombre_producto' => "{$lote->nombre_cafe} ({$this->estado_entrega})",
                'tipo_cafe' => $tipoInventario,
                'unidad_medida' => 'kg',
                'stock_actual' => 0,
                'stock_gramos' => 0,
                'stock_minimo' => 15.00,
                'stock_cafeteria' => 0,
                'stock_minimo_cafeteria' => 3.00,
            ]);

            $movimientoService->registrar(
                $inv->id_inventario,
                'entrada',
                $cantidadKg,
                "Compra de lote {$lote->codigo_lote} ({$this->estado_entrega}) por S/ " . number_format($precioCompra, 2),
                $inv->id_almacen,
                Auth::id()
            );
        });

        $this->reset([
            'nombre_cafe', 'nota_aroma', 'nota_acidez_dulzor', 'nota_cuerpo',
            'nota_retrogusto_balance', 'nota_floral', 'nota_frutal', 'nota_dulce', 'nota_cacao', 'observaciones'
        ]);
        $this->generarSiguienteCodigo();
        session()->flash('mensaje', 'Lote evaluado registrado correctamente en inventario y Kardex.');
    }

    // CRUD: Editar Producto (Solo Admin -> 403 para tostador/barista)
    public function abrirEditar(int $idInventario): void
    {
        Gate::authorize('solo-admin');

        $item = Inventario::findOrFail($idInventario);
        $this->edit_id_inventario = $item->id_inventario;
        $this->edit_codigo_producto = $item->codigo_producto;
        $this->edit_nombre_producto = $item->nombre_producto;
        $this->edit_tipo_cafe = $item->tipo_cafe;
        $this->edit_id_categoria = $item->id_categoria ?? '';
        $this->edit_id_almacen = $item->id_almacen ?? '';
        $this->edit_stock_minimo = (float) $item->stock_minimo;
        $this->modalEditarAbierto = true;
    }

    public function actualizarProducto(): void
    {
        Gate::authorize('solo-admin');

        $this->validate([
            'edit_codigo_producto' => 'required|string|max:50',
            'edit_nombre_producto' => 'required|string|max:150',
            'edit_tipo_cafe' => 'required|in:Pergamino,Verde,Tostado,Molido',
            'edit_stock_minimo' => 'required|numeric|min:0',
        ], [
            'edit_codigo_producto.required' => 'El código es obligatorio.',
            'edit_nombre_producto.required' => 'El nombre es obligatorio.',
            'edit_stock_minimo.min' => 'El stock mínimo no puede ser negativo.',
        ]);

        Inventario::findOrFail($this->edit_id_inventario)->update([
            'codigo_producto' => $this->edit_codigo_producto,
            'nombre_producto' => $this->edit_nombre_producto,
            'tipo_cafe' => $this->edit_tipo_cafe,
            'id_categoria' => $this->edit_id_categoria ?: null,
            'id_almacen' => $this->edit_id_almacen ?: null,
            'stock_minimo' => (float) $this->edit_stock_minimo,
        ]);

        $this->modalEditarAbierto = false;
        session()->flash('mensaje', 'Producto actualizado correctamente.');
    }

    // CRUD: Eliminar Producto (Solo Admin -> 403 para tostador/barista)
    public function eliminarProducto(int $idInventario): void
    {
        Gate::authorize('solo-admin');

        $item = Inventario::findOrFail($idInventario);
        if ((float) $item->stock_actual > 0) {
            session()->flash('error', 'No se puede eliminar un producto con stock disponible. Registra primero una salida a 0 kg.');
            return;
        }

        $item->delete();
        session()->flash('mensaje', 'Producto eliminado del inventario.');
    }

    // Entradas y Salidas con Kardex
    public function abrirMovimiento(int $idInventario, string $tipo): void
    {
        Gate::authorize('operar-movimientos');

        $item = Inventario::findOrFail($idInventario);
        $this->mov_id_inventario = $item->id_inventario;
        $this->mov_producto_nombre = $item->nombre_producto . ' (Stock: ' . number_format($item->stock_actual, 2) . ' kg)';
        $this->mov_tipo = $tipo;
        $this->mov_cantidad = 5;
        $this->mov_motivo = $tipo === 'entrada' ? 'Reposición de lote en almacén' : 'Despacho a tostaduría / barra';
        $this->resetValidation();
        $this->modalMovimientoAbierto = true;
    }

    public function ejecutarMovimiento(MovimientoInventarioService $movimientoService): void
    {
        Gate::authorize('operar-movimientos');

        $this->validate([
            'mov_cantidad' => 'required|numeric|min:0.1',
            'mov_motivo' => 'required|string|max:255',
        ], [
            'mov_cantidad.required' => 'Ingresa la cantidad en kilogramos.',
            'mov_cantidad.min' => 'La cantidad mínima es 0.1 kg.',
            'mov_motivo.required' => 'Indica el motivo para el Kardex.',
        ]);

        try {
            $movimientoService->registrar(
                (int) $this->mov_id_inventario,
                $this->mov_tipo,
                (float) $this->mov_cantidad,
                $this->mov_motivo,
                null,
                Auth::id()
            );

            $this->modalMovimientoAbierto = false;
            session()->flash('mensaje', ucfirst($this->mov_tipo) . ' registrada correctamente y actualizada en Kardex.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->addError('mov_cantidad', collect($e->errors())->flatten()->first());
        }
    }

    public function with(): array
    {
        $inventarios = Inventario::with(['lote.proveedor', 'lote.catador', 'categoria', 'almacen'])
            ->when($this->busqueda, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('nombre_producto', 'like', "%{$this->busqueda}%")
                        ->orWhere('codigo_producto', 'like', "%{$this->busqueda}%")
                        ->orWhereHas('lote', fn ($lq) => $lq->where('codigo_lote', 'like', "%{$this->busqueda}%"));
                });
            })
            ->when($this->filtroEstado, fn ($q) => $q->where('tipo_cafe', $this->filtroEstado))
            ->when($this->filtroAlmacen, fn ($q) => $q->where('id_almacen', $this->filtroAlmacen))
            ->orderByDesc('id_inventario')
            ->paginate(8);

        $ultimosMovimientos = Movimiento::with(['inventario', 'almacen'])
            ->orderByDesc('id_movimiento')
            ->limit(6)
            ->get();

        return [
            'inventarios' => $inventarios,
            'ultimosMovimientos' => $ultimosMovimientos,
            'proveedores' => Proveedor::orderBy('nombre_finca')->get(),
            'catadores' => Catador::orderBy('nombre')->get(),
            'categorias' => Categoria::orderBy('nombre')->get(),
            'almacenes' => Almacen::all(),
            'totalPergamino' => Inventario::where('tipo_cafe', 'Pergamino')->sum('stock_actual'),
            'totalPilado' => Inventario::where('tipo_cafe', 'Verde')->sum('stock_actual'),
            'totalTostado' => Inventario::whereIn('tipo_cafe', ['Tostado', 'Molido'])->sum('stock_actual'),
            'inversionTotal' => RegistroLote::sum('precio_compra'),
        ];
    }
};
?>

<div class="space-y-6">
    {{-- Estado de interfaz: Cargando --}}
    <div wire:loading.flex class="fixed bottom-5 right-5 z-50 items-center gap-2 rounded-xl bg-[#142841] px-4 py-2.5 text-xs font-bold text-[#e5ded2] shadow-xl">
        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
        </svg>
        <span>Procesando operación en almacén...</span>
    </div>

    {{-- Estados de interfaz: Confirmación / Error --}}
    @if (session('mensaje'))
        <div class="rounded-xl border border-[#142841]/30 bg-[#142841] px-4 py-3 text-sm font-medium text-[#e5ded2] shadow-md">
            {{ session('mensaje') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-[#490b1a] bg-[#490b1a] px-4 py-3 text-sm font-medium text-[#e5ded2] shadow-md">
            {{ session('error') }}
        </div>
    @endif

    {{-- Indicadores principales --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-[#798da6]/30 bg-[#142841] p-5 text-[#e5ded2] shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#798da6]">Café Pergamino</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($totalPergamino, 2) }} kg</p>
        </div>
        <div class="rounded-2xl border border-[#798da6]/30 bg-[#142841] p-5 text-[#e5ded2] shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#798da6]">Café Pilado (Verde)</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($totalPilado, 2) }} kg</p>
        </div>
        <div class="rounded-2xl border border-[#798da6]/30 bg-[#490b1a] p-5 text-[#e5ded2] shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#e5ded2]/75">Café Tostado Medio</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($totalTostado, 2) }} kg</p>
        </div>
        <div class="rounded-2xl border border-[#798da6]/30 bg-white p-5 text-[#142841] shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#798da6]">Inversión en Lotes</p>
            <p class="mt-1 text-2xl font-bold text-[#490b1a]">S/ {{ number_format($inversionTotal, 2) }}</p>
        </div>
    </div>

    {{-- Formulario de Ingreso de Lote Evaluado --}}
    <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-lg">
        <div class="flex flex-wrap items-center justify-between gap-3 bg-[#142841] px-6 py-4 text-[#e5ded2]">
            <div>
                <h2 class="text-lg font-bold">Ingreso de Lote Evaluado al Almacén</h2>
                <p class="text-xs text-[#798da6]">Registra lotes certificados (mín. 85 pts SCA) con categoría, almacén y entrada al Kardex.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('almacenes.categorias') }}"
                   class="rounded-xl border border-[#e5ded2]/40 bg-[#e5ded2] px-3.5 py-2 text-xs font-bold text-[#142841] transition hover:bg-white">
                    CRUD Categorías y Almacenes
                </a>
                <button type="button" wire:click="$toggle('mostrarNuevoProveedor')"
                        class="rounded-xl border border-[#e5ded2]/35 bg-[#490b1a] px-3.5 py-2 text-xs font-semibold text-[#e5ded2]">
                    + Nuevo Proveedor
                </button>
                <button type="button" wire:click="$toggle('mostrarNuevoCatador')"
                        class="rounded-xl border border-[#798da6]/50 bg-[#142841] px-3.5 py-2 text-xs font-semibold text-[#e5ded2]">
                    + Nuevo Catador
                </button>
            </div>
        </div>

        @if ($mostrarNuevoProveedor)
            <div class="border-b border-[#798da6]/30 bg-[#e5ded2]/50 p-5">
                <h3 class="mb-3 text-sm font-bold text-[#490b1a]">Registrar Nueva Finca / Proveedor</h3>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                    <input type="text" wire:model="nuevo_nombre_finca" placeholder="Nombre de Finca *" class="rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    <input type="text" wire:model="nuevo_telefono" placeholder="Teléfono" class="rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    <input type="text" wire:model="nuevo_ubicacion" placeholder="Ubicación *" class="rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    <div class="flex gap-2">
                        <input type="text" wire:model="nuevo_altitud" placeholder="Altitud *" class="w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                        <button type="button" wire:click="guardarProveedorRapido" class="shrink-0 rounded-xl bg-[#490b1a] px-4 py-2 text-xs font-bold text-[#e5ded2]">Guardar</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($mostrarNuevoCatador)
            <div class="border-b border-[#798da6]/30 bg-[#e5ded2]/50 p-5">
                <h3 class="mb-3 text-sm font-bold text-[#142841]">Registrar Nuevo Catador</h3>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                    <input type="text" wire:model="catador_nombre" placeholder="Nombre *" class="rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    <input type="text" wire:model="catador_apellido" placeholder="Apellido *" class="rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    <input type="text" wire:model="catador_movil" placeholder="Móvil *" class="rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    <input type="text" wire:model="catador_direccion" placeholder="Dirección *" class="rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    <div class="flex gap-2">
                        <input type="text" wire:model="catador_certificacion" placeholder="Certificación" class="w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                        <button type="button" wire:click="guardarCatadorRapido" class="shrink-0 rounded-xl bg-[#142841] px-4 py-2 text-xs font-bold text-[#e5ded2]">Guardar</button>
                    </div>
                </div>
            </div>
        @endif

        <form wire:submit="registrarLote"
              x-data="{
                  calcularTotal() {
                      const cant = parseFloat($refs.cantKg.value || 0);
                      const precio = parseFloat($refs.precioKg.value || 0);
                      const total = (cant * precio).toFixed(2);
                      $refs.totalCompra.value = total;
                      $wire.set('precio_compra', total, false);
                  }
              }"
              class="space-y-5 p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Código de Lote *</label>
                    <input type="text" wire:model="codigo_lote" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm font-semibold">
                    @error('codigo_lote') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Proveedor / Finca *</label>
                    <select wire:model.live="id_proveedor" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                        <option value="">-- Seleccionar proveedor --</option>
                        @foreach ($proveedores as $prov)
                            <option value="{{ $prov->id_proveedor }}">{{ $prov->nombre_finca }}</option>
                        @endforeach
                    </select>
                    @error('id_proveedor') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Catador Evaluador *</label>
                    <select wire:model="id_catador" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                        <option value="">-- Seleccionar catador --</option>
                        @foreach ($catadores as $cat)
                            <option value="{{ $cat->id_catador }}">{{ $cat->nombre }} {{ $cat->apellido }}</option>
                        @endforeach
                    </select>
                    @error('id_catador') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Almacén Destino *</label>
                    <select wire:model="id_almacen" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                        @foreach ($almacenes as $alm)
                            <option value="{{ $alm->id_almacen }}">{{ $alm->nombre ?? $alm->nombre_almacen ?? 'Almacén #' . $alm->id_almacen }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Nombre del Café *</label>
                    <input type="text" wire:model="nombre_cafe" placeholder="Ej. Bourbon Rosado Altura" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                    @error('nombre_cafe') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Categoría *</label>
                    <select wire:model="id_categoria" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                        <option value="">-- Seleccionar categoría --</option>
                        @foreach ($categorias as $catItem)
                            <option value="{{ $catItem->id_categoria }}">{{ $catItem->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Estado de Entrega *</label>
                    <select wire:model="estado_entrega" class="mt-1 w-full rounded-xl border border-[#490b1a]/60 bg-[#e5ded2]/30 px-3 py-2 text-sm font-semibold text-[#490b1a]">
                        <option value="Pergamino">Café Pergamino Seco</option>
                        <option value="Pilado">Café Pilado (Verde)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Altitud *</label>
                    <input type="text" wire:model="altitud" placeholder="Ej. 1850 msnm" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-[#e5ded2]/25 px-3 py-2 text-sm">
                    @error('altitud') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Cantidad (kg) *</label>
                    <input type="number" step="0.01" x-ref="cantKg" wire:model="cantidad_kg" @input="calcularTotal()" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                    @error('cantidad_kg') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#142841]">Precio por Kg (S/) *</label>
                    <input type="number" step="0.01" x-ref="precioKg" wire:model="precio_por_kg" @input="calcularTotal()" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                    @error('precio_por_kg') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#490b1a]">Total Compra (S/) *</label>
                    <input type="number" step="0.01" x-ref="totalCompra" wire:model="precio_compra" class="mt-1 w-full rounded-xl border-2 border-[#490b1a]/50 bg-[#e5ded2]/30 px-3 py-2 text-sm font-bold text-[#490b1a]">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-[#490b1a]">Puntaje Catación (Mín. 85) *</label>
                    <input type="number" step="0.05" min="85" max="100" wire:model="puntaje" class="mt-1 w-full rounded-xl border-2 border-[#142841]/40 px-3 py-2 text-sm font-bold text-[#142841]">
                    @error('puntaje') <span class="text-xs font-semibold text-[#490b1a]">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 rounded-2xl border border-[#798da6]/35 bg-[#e5ded2]/35 p-4 md:grid-cols-2">
                <div>
                    <label class="block text-xs font-bold text-[#142841]">1. Aroma *</label>
                    <input type="text" wire:model="nota_aroma" placeholder="Jazmín, panela, durazno..." class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    @error('nota_aroma') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#142841]">2. Acidez y Dulzor *</label>
                    <input type="text" wire:model="nota_acidez_dulzor" placeholder="Acidez cítrica viva, miel..." class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    @error('nota_acidez_dulzor') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#142841]">3. Cuerpo *</label>
                    <input type="text" wire:model="nota_cuerpo" placeholder="Sedoso de peso medio-alto..." class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    @error('nota_cuerpo') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#142841]">4. Retrogusto y Balance *</label>
                    <input type="text" wire:model="nota_retrogusto_balance" placeholder="Final limpio a cacao..." class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                    @error('nota_retrogusto_balance') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-xl bg-[#490b1a] px-6 py-3 text-sm font-bold text-[#e5ded2] shadow-lg transition hover:bg-[#380814]">
                    Registrar Ingreso de Lote en Almacén
                </button>
            </div>
        </form>
    </div>

    {{-- Tabla CRUD de Inventario: Búsqueda, Filtros, Paginación, Entradas/Salidas, Editar y Eliminar --}}
    <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-md">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#798da6]/25 bg-[#142841] px-6 py-4 text-[#e5ded2]">
            <h2 class="text-base font-bold">Stock en Almacén (CRUD Completo y Kardex)</h2>
            <div class="flex flex-wrap gap-2">
                <input type="text" wire:model.live.debounce.300ms="busqueda" placeholder="Buscar código o café..."
                       class="rounded-xl border border-[#798da6]/40 bg-white px-3 py-1.5 text-xs text-[#142841]">
                <select wire:model.live="filtroEstado" class="rounded-xl border border-[#798da6]/40 bg-white px-3 py-1.5 text-xs text-[#142841]">
                    <option value="">Todos los estados</option>
                    <option value="Pergamino">Pergamino</option>
                    <option value="Verde">Pilado (Verde)</option>
                    <option value="Tostado">Tostado Medio</option>
                    <option value="Molido">Molido</option>
                </select>
                <select wire:model.live="filtroAlmacen" class="rounded-xl border border-[#798da6]/40 bg-white px-3 py-1.5 text-xs text-[#142841]">
                    <option value="">Todos los almacenes</option>
                    @foreach ($almacenes as $alm)
                        <option value="{{ $alm->id_almacen }}">{{ $alm->nombre ?? $alm->nombre_almacen ?? 'Almacén #' . $alm->id_almacen }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#798da6]/20 text-sm">
                <thead class="bg-[#e5ded2]/55 text-xs font-bold uppercase text-[#142841]">
                    <tr>
                        <th class="px-4 py-3 text-left">Código / Producto</th>
                        <th class="px-4 py-3 text-left">Categoría / Almacén</th>
                        <th class="px-4 py-3 text-right">Stock Actual</th>
                        <th class="px-4 py-3 text-center">Kardex (Ent./Sal.)</th>
                        <th class="px-4 py-3 text-center">Acciones CRUD</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#798da6]/15">
                    @forelse ($inventarios as $item)
                        <tr class="{{ $item->stock_bajo ? 'bg-[#490b1a]/5' : '' }}">
                            <td class="px-4 py-3">
                                <span class="font-bold text-[#490b1a]">{{ $item->codigo_producto }}</span>
                                <p class="font-semibold text-[#142841]">{{ $item->nombre_producto }}</p>
                                <span class="text-xs text-[#798da6]">{{ $item->tipo_cafe }} &middot; Mín: {{ number_format($item->stock_minimo, 1) }} kg</span>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <p class="font-semibold text-[#142841]">{{ $item->categoria->nombre ?? $item->tipo_cafe }}</p>
                                <p class="text-[#798da6]">{{ $item->almacen->nombre ?? $item->almacen->nombre_almacen ?? 'Almacén Central' }}</p>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span class="font-bold {{ $item->stock_bajo ? 'text-[#490b1a]' : 'text-[#142841]' }}">
                                    {{ number_format($item->stock_actual, 2) }} kg
                                </span>
                                @if ($item->stock_bajo)
                                    <span class="block text-[11px] font-bold text-[#490b1a]">Stock bajo</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="inline-flex gap-1.5">
                                    <button type="button" wire:click="abrirMovimiento({{ $item->id_inventario }}, 'entrada')"
                                            class="rounded-lg bg-emerald-700 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-800">
                                        + Entrada
                                    </button>
                                    <button type="button" wire:click="abrirMovimiento({{ $item->id_inventario }}, 'salida')"
                                            class="rounded-lg bg-amber-700 px-2.5 py-1 text-xs font-bold text-white hover:bg-amber-800">
                                        - Salida
                                    </button>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="inline-flex gap-1.5">
                                    <button type="button" wire:click="abrirEditar({{ $item->id_inventario }})"
                                            class="rounded-lg bg-[#142841] px-2.5 py-1 text-xs font-semibold text-[#e5ded2] hover:bg-[#1e3a5f]">
                                        Editar
                                    </button>
                                    <button type="button"
                                            wire:click="eliminarProducto({{ $item->id_inventario }})"
                                            wire:confirm="¿Seguro que deseas eliminar este producto del inventario?"
                                            class="rounded-lg bg-[#490b1a] px-2.5 py-1 text-xs font-semibold text-[#e5ded2] hover:bg-[#380814]">
                                        Eliminar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center">
                                <p class="text-sm font-bold text-[#142841]">No se encontraron productos con los filtros actuales.</p>
                                <p class="mt-1 text-xs text-[#798da6]">Prueba limpiando la búsqueda o registra un nuevo lote en el formulario superior.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-[#798da6]/20 bg-[#e5ded2]/25 px-6 py-3">
            {{ $inventarios->links() }}
        </div>
    </div>

    {{-- Kardex Reciente en Pantalla --}}
    <div class="overflow-hidden rounded-2xl border border-[#798da6]/35 bg-white shadow-md">
        <div class="bg-[#142841] px-6 py-3 text-[#e5ded2]">
            <h3 class="text-sm font-bold uppercase tracking-wide">Últimos Movimientos Registrados (Kardex)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#798da6]/20 text-xs">
                <thead class="bg-[#e5ded2]/50 font-bold uppercase text-[#142841]">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Fecha</th>
                        <th class="px-4 py-2.5 text-left">Producto</th>
                        <th class="px-4 py-2.5 text-right">Cantidad</th>
                        <th class="px-4 py-2.5 text-left">Motivo / Observación</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#798da6]/15">
                    @forelse ($ultimosMovimientos as $mov)
                        <tr>
                            <td class="px-4 py-2.5 text-[#798da6]">{{ $mov->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-2.5 font-semibold text-[#142841]">{{ $mov->inventario->nombre_producto ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-right font-bold text-[#490b1a]">{{ number_format($mov->cantidad, 2) }} kg</td>
                            <td class="px-4 py-2.5 text-[#142841]">{{ $mov->motivo_observacion }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-[#798da6]">Aún no hay movimientos en el Kardex.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Editar Producto --}}
    @if ($modalEditarAbierto)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-[#142841]">Editar Producto en Inventario</h3>
                <form wire:submit="actualizarProducto" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#142841]">Código Producto *</label>
                        <input type="text" wire:model="edit_codigo_producto" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        @error('edit_codigo_producto') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#142841]">Nombre Producto *</label>
                        <input type="text" wire:model="edit_nombre_producto" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        @error('edit_nombre_producto') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#142841]">Categoría</label>
                            <select wire:model="edit_id_categoria" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                                <option value="">-- Sin categoría --</option>
                                @foreach ($categorias as $catItem)
                                    <option value="{{ $catItem->id_categoria }}">{{ $catItem->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#142841]">Almacén</label>
                            <select wire:model="edit_id_almacen" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                                @foreach ($almacenes as $alm)
                                    <option value="{{ $alm->id_almacen }}">{{ $alm->nombre ?? $alm->nombre_almacen ?? 'Almacén #' . $alm->id_almacen }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#142841]">Estado Café *</label>
                            <select wire:model="edit_tipo_cafe" class="mt-1 w-full rounded-xl border border-[#798da6]/60 bg-white px-3 py-2 text-sm">
                                <option value="Pergamino">Pergamino</option>
                                <option value="Verde">Pilado (Verde)</option>
                                <option value="Tostado">Tostado</option>
                                <option value="Molido">Molido</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#142841]">Stock Mínimo (kg) *</label>
                            <input type="number" step="0.1" wire:model="edit_stock_minimo" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('modalEditarAbierto', false)" class="rounded-xl border border-[#798da6] px-4 py-2 text-xs font-bold text-[#142841]">Cancelar</button>
                        <button type="submit" class="rounded-xl bg-[#490b1a] px-4 py-2 text-xs font-bold text-[#e5ded2]">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Entradas y Salidas de Stock (Kardex) --}}
    @if ($modalMovimientoAbierto)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h3 class="text-lg font-bold text-[#142841]">
                    Registrar {{ $mov_tipo === 'entrada' ? 'Entrada de Stock' : 'Salida de Stock' }}
                </h3>
                <p class="mt-1 text-xs font-semibold text-[#490b1a]">{{ $mov_producto_nombre }}</p>

                <form wire:submit="ejecutarMovimiento" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#142841]">Cantidad (kg) *</label>
                        <input type="number" step="0.01" wire:model="mov_cantidad" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        @error('mov_cantidad') <span class="text-xs font-bold text-[#490b1a]">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-[#142841]">Motivo para Kardex *</label>
                        <input type="text" wire:model="mov_motivo" class="mt-1 w-full rounded-xl border border-[#798da6]/60 px-3 py-2 text-sm">
                        @error('mov_motivo') <span class="text-xs text-[#490b1a]">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('modalMovimientoAbierto', false)" class="rounded-xl border border-[#798da6] px-4 py-2 text-xs font-bold text-[#142841]">Cancelar</button>
                        <button type="submit" class="rounded-xl bg-[#142841] px-4 py-2 text-xs font-bold text-[#e5ded2]">Confirmar Movimiento</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

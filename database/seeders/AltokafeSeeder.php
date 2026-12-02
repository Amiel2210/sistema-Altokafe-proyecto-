<?php

namespace Database\Seeders;

use App\Models\Almacen;
use App\Models\Catador;
use App\Models\Inventario;
use App\Models\Movimiento;
use App\Models\Proveedor;
use App\Models\RegistroLote;
use App\Models\TipoMovimiento;
use App\Models\TransformacionCafe;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class AltokafeSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Usuarios por rol estricto
        $admin = Usuario::create([
            'nombre' => 'Miriam Lopez',
            'email' => 'admin@altokafe.pe',
            'password' => 'miriam123',
            'rol' => 'Admin',
            'activo' => true,
        ]);

        $tostador = Usuario::create([
            'nombre' => 'Zahira Alvarinio',
            'email' => 'tostador@altokafe.pe',
            'password' => 'zahira123',
            'rol' => 'Tostador',
            'activo' => true,
        ]);

        $barista = Usuario::create([
            'nombre' => 'Elart Tecsi',
            'email' => 'barista@altokafe.pe',
            'password' => 'elart123',
            'rol' => 'Barista',
            'activo' => true,
        ]);

        // 2. Proveedores / Fincas
        $finca1 = Proveedor::create([
            'nombre_finca' => 'Finca La Esmeralda',
            'contacto' => 'Mateo Vargas',
            'telefono' => '984123456',
            'ubicacion' => 'Quillabamba, La Convención - Cusco (1850 msnm)',
        ]);

        $finca2 = Proveedor::create([
            'nombre_finca' => 'Finca Valle Sagrado',
            'contacto' => 'Elena Paredes',
            'telefono' => '984654321',
            'ubicacion' => 'Santa Teresa, Cusco (1950 msnm)',
        ]);

        // 3. Catadores Q Grader
        $catador1 = Catador::create([
            'nombre' => 'Sofía',
            'apellido' => 'Huamán',
            'numero_movil' => '973111222',
            'direccion' => 'Av. El Sol 450, Cusco',
            'certificacion_grado' => 'Q-GRADER-PE-2026-089',
        ]);

        // 4. Lotes de Especialidad (>= 85 pts)
        $lote1 = RegistroLote::create([
            'codigo_lote' => 'CAF-2026-001',
            'variedad' => 'Geisha',
            'tipo_proceso' => 'Lavado',
            'porcentaje_humedad' => 11.20,
            'perfil_tostado' => 'Tostado Medio',
            'id_proveedor' => $finca1->id_proveedor,
            'id_catador' => $catador1->id_catador,
            'puntaje' => 87.50,
            'estado_catacion' => true,
            'observaciones' => 'Lote micropartida altura 1850 msnm.',
            'notas_sensoriales' => 'Jazmín, durazno blanco, miel de abeja y acidez cítrica brillante.',
            'peso_inicial_gramos' => 100000, // 100 kg
        ]);

        $lote2 = RegistroLote::create([
            'codigo_lote' => 'CAF-2026-002',
            'variedad' => 'Bourbon Rosado',
            'tipo_proceso' => 'Honey',
            'porcentaje_humedad' => 11.50,
            'perfil_tostado' => 'Tostado Medio',
            'id_proveedor' => $finca2->id_proveedor,
            'id_catador' => $catador1->id_catador,
            'puntaje' => 86.25,
            'estado_catacion' => true,
            'observaciones' => 'Secado lento en camas africanas.',
            'notas_sensoriales' => 'Frutos rojos, panela orgánica, cacao fino y cuerpo sedoso.',
            'peso_inicial_gramos' => 80000, // 80 kg
        ]);

        // 5. Almacenes especializados
        $almPergamino = Almacen::create([
            'nombre_almacen' => 'Almacén Pergamino y Grano Verde',
            'capacidad' => '1000 kg | Humedad < 60%, Temp 18°C',
            'ubicacion' => 'Planta Baja - Zona Seca',
        ]);

        $almTostado = Almacen::create([
            'nombre_almacen' => 'Almacén Café Tostado y Molido',
            'capacidad' => '300 kg | Bolsas con válvula desgasificadora',
            'ubicacion' => 'Área de Tostaduría y Despacho',
        ]);

        // 6. Inventario exclusivo de café por estado y gramos exactos
        $prodPergamino = Inventario::create([
            'id_registro_lote' => $lote1->id_registro_lote,
            'codigo_producto' => 'PER-GEI-01',
            'nombre_producto' => 'Geisha Lavado - Finca La Esmeralda',
            'tipo_cafe' => 'Pergamino',
            'unidad_medida' => 'kg',
            'stock_actual' => 60.00,
            'stock_gramos' => 60000,
        ]);

        $prodVerde = Inventario::create([
            'id_registro_lote' => $lote1->id_registro_lote,
            'codigo_producto' => 'VER-GEI-01',
            'nombre_producto' => 'Geisha Lavado (Pilado) - Finca La Esmeralda',
            'tipo_cafe' => 'Verde',
            'unidad_medida' => 'kg',
            'stock_actual' => 32.80,
            'stock_gramos' => 32800,
        ]);

        $prodTostado = Inventario::create([
            'id_registro_lote' => $lote1->id_registro_lote,
            'codigo_producto' => 'TOS-GEI-01',
            'nombre_producto' => 'Geisha Lavado (Tostado Medio en Grano)',
            'tipo_cafe' => 'Tostado',
            'unidad_medida' => 'kg',
            'stock_actual' => 15.50,
            'stock_gramos' => 15500,
        ]);

        $prodMolido = Inventario::create([
            'id_registro_lote' => $lote2->id_registro_lote,
            'codigo_producto' => 'MOL-BOU-02',
            'nombre_producto' => 'Bourbon Rosado Honey (Tostado Medio Molido)',
            'tipo_cafe' => 'Molido',
            'unidad_medida' => 'kg',
            'stock_actual' => 8.50,
            'stock_gramos' => 8500,
        ]);

        // 7. Tipos de Movimiento
        $ingreso = TipoMovimiento::create(['descripcion' => 'Ingreso Lote', 'factor' => 1]);
        $despacho = TipoMovimiento::create(['descripcion' => 'Despacho / Venta', 'factor' => -1]);
        $merma = TipoMovimiento::create(['descripcion' => 'Merma', 'factor' => -1]);

        // 8. Transformaciones de ejemplo (Pilado 18% normal y Tueste 15.5% normal)
        TransformacionCafe::create([
            'id_registro_lote' => $lote1->id_registro_lote,
            'id_usuario' => $admin->id_usuario,
            'etapa' => 'Pilado',
            'peso_entrada_gramos' => 40000,
            'peso_salida_gramos' => 32800,
            'merma_gramos' => 7200,
            'porcentaje_merma' => 18.00,
            'porcentaje_humedad' => 11.20,
            'alerta_merma' => false,
            'observaciones' => 'Pilado estándar dentro de rango (15-21%).',
        ]);

        TransformacionCafe::create([
            'id_registro_lote' => $lote1->id_registro_lote,
            'id_usuario' => $tostador->id_usuario,
            'etapa' => 'Tueste',
            'peso_entrada_gramos' => 20000,
            'peso_salida_gramos' => 16900,
            'merma_gramos' => 3100,
            'porcentaje_merma' => 15.50,
            'porcentaje_humedad' => 11.20,
            'alerta_merma' => false,
            'observaciones' => 'Curva tostado medio perfil filtro (rango 15-16%).',
        ]);

        // 9. Movimientos de ejemplo con gramaje y paquetes
        Movimiento::create([
            'id_inventario' => $prodTostado->id_inventario,
            'id_almacen' => $almTostado->id_almacen,
            'id_usuario' => $admin->id_usuario,
            'id_tipo_movimiento' => $despacho->id_tipo_movimiento,
            'id_registro_lote' => $lote1->id_registro_lote,
            'cantidad' => 2.50,
            'cantidad_gramos' => 2500,
            'cantidad_paquetes' => 10,
            'gramaje_paquete' => 250,
            'destino_despacho' => 'Envío Provincial',
            'motivo_observacion' => 'Pedido 10 bolsas x 250g Geisha para Lima',
        ]);

        Movimiento::create([
            'id_inventario' => $prodMolido->id_inventario,
            'id_almacen' => $almTostado->id_almacen,
            'id_usuario' => $admin->id_usuario,
            'id_tipo_movimiento' => $despacho->id_tipo_movimiento,
            'id_registro_lote' => $lote2->id_registro_lote,
            'cantidad' => 5.00,
            'cantidad_gramos' => 5000,
            'cantidad_paquetes' => 10,
            'gramaje_paquete' => 500,
            'destino_despacho' => 'Exportación / Extranjero',
            'motivo_observacion' => 'Envío internacional 10 bolsas x 500g Bourbon Rosado',
        ]);
    }
}

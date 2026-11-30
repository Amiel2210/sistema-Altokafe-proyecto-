<?php

namespace Database\Seeders;

use App\Models\Almacen;
use App\Models\Catador;
use App\Models\Consumo;
use App\Models\ControlStock;
use App\Models\Inventario;
use App\Models\Movimiento;
use App\Models\Proveedor;
use App\Models\RegistroLote;
use App\Models\TipoMovimiento;
use App\Models\Usuario;
use Illuminate\Database\Seeder;


class AltokafeSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Usuarios (R1, R2, R3) - El cast 'hashed' encripta password123 automáticamente
        $admin = Usuario::create([
            'nombre' => 'Carlos Quispe',
            'email' => 'admin@altokafe.pe',
            'password' => 'password123',
            'rol' => 'Admin',
            'activo' => true,
        ]);

        $tostador = Usuario::create([
            'nombre' => 'Lucía Mendoza',
            'email' => 'tostador@altokafe.pe',
            'password' => 'password123',
            'rol' => 'Tostador',
            'activo' => true,
        ]);

        $barista = Usuario::create([
            'nombre' => 'Diego Condori',
            'email' => 'barista@altokafe.pe',
            'password' => 'password123',
            'rol' => 'Barista',
            'activo' => true,
        ]);

        Usuario::create([
            'nombre' => 'Ex Empleado',
            'email' => 'inactivo@altokafe.pe',
            'password' => 'password123',
            'rol' => 'Barista',
            'activo' => false, // R3: Bloqueado para login
        ]);

        $tostador = Usuario::create([
            'nombre' => 'Lucía Mendoza',
            'email' => 'tostador@altokafe.pe',
            'password' => Hash::make('password123'),
            'rol' => 'Tostador',
            'activo' => true,
        ]);

        $barista = Usuario::create([
            'nombre' => 'Diego Condori',
            'email' => 'barista@altokafe.pe',
            'password' => Hash::make('password123'),
            'rol' => 'Barista',
            'activo' => true,
        ]);

        // 2. Proveedores / Fincas (R5, R6)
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

        // 3. Catadores Q Grader (R8)
        $catador1 = Catador::create([
            'nombre' => 'Sofía',
            'apellido' => 'Huamán',
            'numero_movil' => '973111222',
            'direccion' => 'Av. El Sol 450, Cusco',
            'certificacion_grado' => 'Q-GRADER-PE-2026-089',
        ]);

        // 4. Lotes de café (R7 - R14)
        $lote1 = RegistroLote::create([
            'codigo_lote' => 'CAF-2026-001',
            'id_proveedor' => $finca1->id_proveedor,
            'id_catador' => $catador1->id_catador,
            'puntaje' => 86.50,
            'estado_catacion' => true,
            'observaciones' => 'Geisha Lavado (Pergamino). Notas: jazmín, durazno y miel.',
        ]);

        $lote2 = RegistroLote::create([
            'codigo_lote' => 'CAF-2026-002',
            'id_proveedor' => $finca2->id_proveedor,
            'id_catador' => null,
            'puntaje' => null,
            'estado_catacion' => false,
            'observaciones' => 'Bourbon Rosado (Pilado). Pendiente de catación.',
        ]);

        // 5. Almacenes (R15, R16)
        $almVerde = Almacen::create([
            'nombre_almacen' => 'Almacén Grano Verde',
            'capacidad' => '500 kg | Humedad < 60%, Temp 18°C',
            'ubicacion' => 'Planta Baja - Zona Seca',
        ]);

        $almTostado = Almacen::create([
            'nombre_almacen' => 'Almacén Café Tostado y Despacho',
            'capacidad' => '150 kg | Bolsas con válvula desgasificadora',
            'ubicacion' => 'Área de Tostaduría',
        ]);

        $almBarra = Almacen::create([
            'nombre_almacen' => 'Barra Cafetería',
            'capacidad' => '30 kg | Consumo diario',
            'ubicacion' => 'Salón Principal',
        ]);

        // 6. Inventario (R17, R18, R19)
        $prodVerde = Inventario::create([
            'codigo_producto' => 'GRV-GEI-01',
            'nombre_producto' => 'Café Verde Geisha La Esmeralda',
            'tipo_cafe' => 'Verde',
            'unidad_medida' => 'kg',
            'stock_actual' => 45.00,
        ]);

        $prodTostado = Inventario::create([
            'codigo_producto' => 'TOS-GEI-01',
            'nombre_producto' => 'Café Tostado Medio Geisha (Envasado/Barra)',
            'tipo_cafe' => 'Tostado',
            'unidad_medida' => 'kg',
            'stock_actual' => 12.00,
        ]);

        $prodLeche = Inventario::create([
            'codigo_producto' => 'INS-LEC-01',
            'nombre_producto' => 'Leche Fresca Entera',
            'tipo_cafe' => 'Insumo',
            'unidad_medida' => 'L',
            'stock_actual' => 4.00, // Bajo punto de reorden para probar alerta
        ]);

        // 7. Tipos de Movimiento (R20)
        $ingreso = TipoMovimiento::create(['descripcion' => 'Ingreso Lote', 'factor' => 1]);
        $consumo = TipoMovimiento::create(['descripcion' => 'Consumo Barra', 'factor' => -1]);
        $merma = TipoMovimiento::create(['descripcion' => 'Merma', 'factor' => -1]);
        $envio = TipoMovimiento::create(['descripcion' => 'Envío / Exportación', 'factor' => -1]);

        // 8. Movimientos iniciales
        Movimiento::create([
            'id_inventario' => $prodVerde->id_inventario,
            'id_almacen' => $almVerde->id_almacen,
            'id_usuario' => $admin->id_usuario,
            'id_tipo_movimiento' => $ingreso->id_tipo_movimiento,
            'id_registro_lote' => $lote1->id_registro_lote,
            'cantidad' => 45.00,
            'motivo_observacion' => 'Ingreso inicial cosecha 2026',
        ]);

        Movimiento::create([
            'id_inventario' => $prodTostado->id_inventario,
            'id_almacen' => $almTostado->id_almacen,
            'id_usuario' => $tostador->id_usuario,
            'id_tipo_movimiento' => $ingreso->id_tipo_movimiento,
            'id_registro_lote' => $lote1->id_registro_lote,
            'cantidad' => 12.00,
            'motivo_observacion' => 'Salida de tostadora perfil filtro',
        ]);

        // 9. Recetas de Barra (R24)
        Consumo::create([
            'nombre_bebida' => 'Ice Latte Especialidad',
            'id_inventario_insumo' => $prodTostado->id_inventario,
            'gramos_por_taza' => 18.00,
            'descripcion' => '18g café tostado, 250ml leche, 100g hielo',
        ]);

        Consumo::create([
            'nombre_bebida' => 'Espresso Doble',
            'id_inventario_insumo' => $prodTostado->id_inventario,
            'gramos_por_taza' => 18.50,
            'descripcion' => 'Extracción 36g en 28 segundos',
        ]);

        // 10. Control de Stock / Alertas (R26, R27, R28)
        ControlStock::create([
            'id_inventario' => $prodVerde->id_inventario,
            'id_almacen' => $almVerde->id_almacen,
            'stock_minimo' => 15.00,
            'stock_maximo' => 200.00,
            'punto_reorden' => 30.00,
            'id_usuario_configura' => $admin->id_usuario,
        ]);

        ControlStock::create([
            'id_inventario' => $prodTostado->id_inventario,
            'id_almacen' => $almBarra->id_almacen,
            'stock_minimo' => 5.00,
            'stock_maximo' => 40.00,
            'punto_reorden' => 15.00, // Dispara alerta (12 <= 15)
            'id_usuario_configura' => $admin->id_usuario,
        ]);

        ControlStock::create([
            'id_inventario' => $prodLeche->id_inventario,
            'id_almacen' => $almBarra->id_almacen,
            'stock_minimo' => 5.00,
            'stock_maximo' => 30.00,
            'punto_reorden' => 8.00, // Dispara alerta (4 <= 8)
            'id_usuario_configura' => $admin->id_usuario,
        ]);
    }
}

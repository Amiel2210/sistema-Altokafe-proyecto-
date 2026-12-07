<?php

namespace Database\Seeders;

use App\Models\Almacen;
use App\Models\Categoria;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AltokafeDemoSeeder extends Seeder
{
    public function run(): void
    {
        $tabla = (new Usuario)->getTable();
        $colNombre = Schema::hasColumn($tabla, 'nombre') ? 'nombre' : 'name';

        $crearUsuario = function (string $email, string $nombre, string $rolNombre) use ($tabla, $colNombre) {
            $usuario = Usuario::firstOrNew(['email' => $email]);
            $datos = [
                $colNombre => $nombre,
                'password' => Hash::make('password123'),
            ];

            if (Schema::hasColumn($tabla, 'apellido') && empty($usuario->apellido)) {
                $datos['apellido'] = 'Altokafe';
            }

            foreach (['rol', 'tipo_usuario', 'role', 'perfil'] as $col) {
                if (Schema::hasColumn($tabla, $col)) {
                    $datos[$col] = $rolNombre;
                }
            }

            if (Schema::hasColumn($tabla, 'id_rol') && Schema::hasTable('roles')) {
                $rolDb = DB::table('roles')->get()->first(function ($r) use ($rolNombre) {
                    $texto = strtolower((string) ($r->nombre ?? $r->nombre_rol ?? $r->descripcion ?? ''));
                    return str_contains($texto, $rolNombre);
                });
                if ($rolDb) {
                    $datos['id_rol'] = $rolDb->id_rol ?? $rolDb->id;
                }
            }

            $usuario->forceFill($datos)->save();
        };

        $crearUsuario('admin@altokafe.pe', 'Miriam Lopez', 'admin');
        $crearUsuario('tostador@altokafe.pe', 'Carlos Tostador', 'tostador');
        $crearUsuario('barista@altokafe.pe', 'Lucia Barista', 'barista');

        foreach ([
            ['nombre' => 'Café Pergamino', 'descripcion' => 'Grano seco en pergamino recién acopiado'],
            ['nombre' => 'Café Pilado (Verde)', 'descripcion' => 'Grano oro seleccionado listo para tueste'],
            ['nombre' => 'Café Tostado Medio', 'descripcion' => 'Grano tostado de especialidad (+85 pts SCA)'],
            ['nombre' => 'Café Molido', 'descripcion' => 'Molienda calibrada para barra y métodos'],
        ] as $cat) {
            Categoria::firstOrCreate(['nombre' => $cat['nombre']], $cat);
        }

        if (Almacen::count() === 0) {
            $colNombreAlm = Schema::hasColumn('almacenes', 'nombre') ? 'nombre' : 'nombre_almacen';
            $colUbicAlm = Schema::hasColumn('almacenes', 'ubicacion') ? 'ubicacion' : 'direccion';

            Almacen::create([
                $colNombreAlm => 'Almacén Central Quillabamba',
                $colUbicAlm => 'Jr. Libertad 420, Quillabamba',
            ]);
            Almacen::create([
                $colNombreAlm => 'Almacén Tostaduría y Barra',
                $colUbicAlm => 'Planta de Tueste - Nivel 1',
            ]);
        }
    }
}

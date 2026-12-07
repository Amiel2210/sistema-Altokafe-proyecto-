<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        //
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Crea la tabla categorias si aún no está creada
        if (!Schema::hasTable('categorias')) {
            Schema::create('categorias', function (Blueprint $table) {
                $table->id('id_categoria');
                $table->string('nombre', 100)->unique();
                $table->string('descripcion', 255)->nullable();
                $table->timestamps();
            });
        }

        // 2. Agrega id_categoria e id_almacen a la tabla singular 'inventario'
        if (Schema::hasTable('inventario')) {
            Schema::table('inventario', function (Blueprint $table) {
                if (!Schema::hasColumn('inventario', 'id_categoria')) {
                    $table->unsignedBigInteger('id_categoria')->nullable()->after('id_lote');
                    $table->foreign('id_categoria')
                        ->references('id_categoria')
                        ->on('categorias')
                        ->nullOnDelete();
                }

                if (!Schema::hasColumn('inventario', 'id_almacen')) {
                    $table->unsignedBigInteger('id_almacen')->nullable()->after('id_categoria');
                    $table->foreign('id_almacen')
                        ->references('id_almacen')
                        ->on('almacenes')
                        ->nullOnDelete();
                }
            });
        }

        // 3. Actualiza el comentario de merma en registro_lotes (18-22% pilado, 13-20% tueste)
        if (Schema::hasTable('registro_lotes') && Schema::hasColumn('registro_lotes', 'porcentaje_merma')) {
            Schema::table('registro_lotes', function (Blueprint $table) {
                $table->decimal('porcentaje_merma', 5, 2)
                    ->nullable()
                    ->comment('Rango validado: 18-22% para pilado y 13-20% para tueste')
                    ->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('inventario')) {
            Schema::table('inventario', function (Blueprint $table) {
                if (Schema::hasColumn('inventario', 'id_categoria')) {
                    $table->dropForeign(['id_categoria']);
                    $table->dropColumn('id_categoria');
                }
                if (Schema::hasColumn('inventario', 'id_almacen')) {
                    $table->dropForeign(['id_almacen']);
                    $table->dropColumn('id_almacen');
                }
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id('id_categoria');
            $table->string('nombre', 100)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::table('inventarios', function (Blueprint $table) {
            if (!Schema::hasColumn('inventarios', 'id_categoria')) {
                $table->unsignedBigInteger('id_categoria')->nullable()->after('id_registro_lote');
                $table->foreign('id_categoria')->references('id_categoria')->on('categorias')->nullOnDelete();
            }
            if (!Schema::hasColumn('inventarios', 'id_almacen')) {
                $table->unsignedBigInteger('id_almacen')->nullable()->after('id_categoria');
                $table->foreign('id_almacen')->references('id_almacen')->on('almacenes')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventarios', function (Blueprint $table) {
            if (Schema::hasColumn('inventarios', 'id_categoria')) {
                $table->dropForeign(['id_categoria']);
                $table->dropColumn('id_categoria');
            }
            if (Schema::hasColumn('inventarios', 'id_almacen')) {
                $table->dropForeign(['id_almacen']);
                $table->dropColumn('id_almacen');
            }
        });
        Schema::dropIfExists('categorias');
    }
};

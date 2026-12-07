<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('proveedores', function (Blueprint $table) {
            $table->string('altitud', 80)->nullable()->after('ubicacion');
        });

        Schema::table('registro_lotes', function (Blueprint $table) {
            $table->string('nombre_cafe', 120)->default('Café de Especialidad')->after('codigo_lote');
            $table->string('altitud', 80)->nullable()->after('tipo_proceso');
            $table->string('estado_entrega', 30)->default('Pergamino')->after('altitud');
            $table->decimal('precio_compra', 10, 2)->default(0)->after('estado_catacion');
            $table->decimal('precio_por_kg', 10, 2)->default(0)->after('precio_compra');
            $table->text('nota_aroma')->nullable()->after('notas_sensoriales');
            $table->text('nota_acidez_dulzor')->nullable()->after('nota_aroma');
            $table->text('nota_cuerpo')->nullable()->after('nota_acidez_dulzor');
            $table->text('nota_retrogusto_balance')->nullable()->after('nota_cuerpo');
            $table->json('atributos_rueda')->nullable()->after('nota_retrogusto_balance');
        });

        Schema::table('inventario', function (Blueprint $table) {
            $table->decimal('stock_minimo', 10, 2)->default(15.00)->after('stock_gramos');
            $table->decimal('stock_cafeteria', 10, 2)->default(0.00)->after('stock_minimo');
            $table->decimal('stock_minimo_cafeteria', 10, 2)->default(3.00)->after('stock_cafeteria');
        });

        Schema::table('movimientos', function (Blueprint $table) {
            $table->string('tipo_destino', 60)->nullable()->after('destino_despacho');
            $table->string('detalle_destino', 180)->nullable()->after('tipo_destino');
        });
    }

    public function down(): void
    {
        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropColumn(['tipo_destino', 'detalle_destino']);
        });

        Schema::table('inventario', function (Blueprint $table) {
            $table->dropColumn(['stock_minimo', 'stock_cafeteria', 'stock_minimo_cafeteria']);
        });

        Schema::table('registro_lotes', function (Blueprint $table) {
            $table->dropColumn([
                'nombre_cafe', 'altitud', 'estado_entrega', 'precio_compra', 'precio_por_kg',
                'nota_aroma', 'nota_acidez_dulzor', 'nota_cuerpo', 'nota_retrogusto_balance', 'atributos_rueda'
            ]);
        });

        Schema::table('proveedores', function (Blueprint $table) {
            $table->dropColumn(['altitud']);
        });
    }
};

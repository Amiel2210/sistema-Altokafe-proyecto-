<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Ampliar ficha de lotes (variedad, proceso/lavado, humedad, perfil tostado, notas y peso en gramos)
        Schema::table('registro_lotes', function (Blueprint $table) {
            $table->string('variedad', 80)->default('Geisha')->after('codigo_lote'); // Geisha, Bourbon, Caturra, Typica
            $table->string('tipo_proceso', 50)->default('Lavado')->after('variedad'); // Lavado, Honey, Natural, Anaeróbico
            $table->decimal('porcentaje_humedad', 5, 2)->nullable()->after('tipo_proceso'); // Ej. 11.20%
            $table->string('perfil_tostado', 50)->default('Tostado Medio')->after('porcentaje_humedad');
            $table->text('notas_sensoriales')->nullable()->after('observaciones'); // Jazmín, miel, frutos rojos
            $table->unsignedBigInteger('peso_inicial_gramos')->default(0)->after('notas_sensoriales');
        });

        // 2. Ampliar inventario para trazabilidad exacta en gramos y enlace al lote
        Schema::table('inventario', function (Blueprint $table) {
            $table->foreignId('id_registro_lote')->nullable()->after('id_inventario')
                  ->constrained('registro_lotes', 'id_registro_lote');
            $table->unsignedBigInteger('stock_gramos')->default(0)->after('stock_actual'); // Contabilidad por gramo
            // tipo_cafe almacenará estrictamente: 'Pergamino', 'Verde', 'Tostado', 'Molido'
        });

        // 3. Ampliar movimientos para despachos por paquetes/gramaje y destino
        Schema::table('movimientos', function (Blueprint $table) {
            $table->unsignedBigInteger('cantidad_gramos')->default(0)->after('cantidad');
            $table->unsignedInteger('cantidad_paquetes')->nullable()->after('cantidad_gramos');
            $table->unsignedInteger('gramaje_paquete')->nullable()->after('cantidad_paquetes'); // Ej. 250g, 500g, 1000g
            $table->string('destino_despacho', 100)->nullable()->after('motivo_observacion'); // Barra Cafetería, Envío Provincial, Exportación / Extranjero
        });

        // 4. Tabla de Transformación (Pilado: Pergamino->Verde 15-21% | Tueste Medio: Verde->Tostado 15-16%)
        Schema::create('transformaciones_cafe', function (Blueprint $table) {
            $table->id('id_transformacion');
            $table->foreignId('id_registro_lote')->constrained('registro_lotes', 'id_registro_lote');
            $table->foreignId('id_usuario')->constrained('usuarios', 'id_usuario');
            $table->enum('etapa', ['Pilado', 'Tueste']); // Pilado (Pergamino->Verde) o Tueste (Verde->Tostado)
            $table->unsignedBigInteger('peso_entrada_gramos');
            $table->unsignedBigInteger('peso_salida_gramos');
            $table->unsignedBigInteger('merma_gramos');
            $table->decimal('porcentaje_merma', 5, 2);
            $table->decimal('porcentaje_humedad', 5, 2)->nullable();
            $table->boolean('alerta_merma')->default(false); // True si sale de 15-21% (Pilado) o 15-16% (Tueste)
            $table->string('mensaje_alerta', 255)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamp('fecha_proceso')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transformaciones_cafe');

        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropColumn(['cantidad_gramos', 'cantidad_paquetes', 'gramaje_paquete', 'destino_despacho']);
        });

        Schema::table('inventario', function (Blueprint $table) {
            $table->dropForeign(['id_registro_lote']);
            $table->dropColumn(['id_registro_lote', 'stock_gramos']);
        });

        Schema::table('registro_lotes', function (Blueprint $table) {
            $table->dropColumn(['variedad', 'tipo_proceso', 'porcentaje_humedad', 'perfil_tostado', 'notas_sensoriales', 'peso_inicial_gramos']);
        });
    }
};

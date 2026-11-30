<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('consumos', function (Blueprint $table) {
            $table->id('id_consumo');
            $table->string('nombre_bebida', 100); // R24
            $table->foreignId('id_inventario_insumo')->constrained('inventario', 'id_inventario');
            $table->decimal('gramos_por_taza', 6, 2);
            $table->text('descripcion')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumos');
    }
};

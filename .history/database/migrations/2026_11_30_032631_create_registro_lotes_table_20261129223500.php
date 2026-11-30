<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('registro_lotes', function (Blueprint $table) {
            $table->id('id_registro_lote');
            $table->string('codigo_lote', 50)->unique(); // R11
            $table->foreignId('id_proveedor')->constrained('proveedores', 'id_proveedor'); // R5
            $table->foreignId('id_catador')->nullable()->constrained('catadores', 'id_catador'); // R7, R8
            $table->timestamp('fecha_registro')->useCurrent(); // R12
            $table->decimal('puntaje', 4, 2)->nullable(); // R9, R10
            $table->boolean('estado_catacion')->default(false); // R13
            $table->text('observaciones')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registro_lotes');
    }
};

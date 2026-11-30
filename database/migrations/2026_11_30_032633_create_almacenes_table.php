<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('almacenes', function (Blueprint $table) {
            $table->id('id_almacen');
            $table->string('nombre_almacen', 100);
            $table->string('capacidad', 100); // R16: condiciones/capacidad
            $table->string('ubicacion', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('almacenes');
    }
};

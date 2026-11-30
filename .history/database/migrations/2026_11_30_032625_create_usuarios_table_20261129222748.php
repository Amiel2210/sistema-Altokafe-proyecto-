<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id('id_usuario');
            $table->string('nombre', 100);
            $table->string('email', 150)->unique(); // R2
            $table->string('password');
            $table->enum('rol', ['Barista', 'Tostador', 'Admin']); // R1
            $table->boolean('activo')->default(true); // R3
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};


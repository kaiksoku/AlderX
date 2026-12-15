<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cabezales', function (Blueprint $table) {
            $table->id('cab_id');

            // Texto de 4 dígitos para conservar ceros a la izquierda (ej. 0093)
            $table->string('cab_numero', 4)->unique();
            $table->string('cab_placas', 15)->unique();
            $table->string('cab_marca', 50);
            $table->string('cab_linea', 50);
            $table->unsignedTinyInteger('cab_ejes');   // 1 o 2

            // Estado operativo
            $table->enum('cab_estado', ['Disponible', 'Taller'])->default('Disponible');

            $table->timestamps();
        });

        // Solo se aceptan estos valores
        DB::statement('ALTER TABLE cabezales ADD CONSTRAINT cabezales_cab_ejes_check CHECK (cab_ejes IN (1, 2))');
    }

    public function down(): void
    {
        Schema::dropIfExists('cabezales');
    }
};

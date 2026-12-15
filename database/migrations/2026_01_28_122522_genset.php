<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('genset', function (Blueprint $table) {
            $table->id('gen_id');

            $table->string('gen_numero')->unique();
            $table->unsignedTinyInteger('gen_pulgada')->nullable();
            $table->unsignedTinyInteger('gen_cuota')->nullable();
            $table->enum('gen_estado', ['disponible', 'taller'])
                  ->default('disponible');

            $table->timestamps();
        });

        // Solo se aceptan estos valores (un NULL pasa el CHECK)
        DB::statement('ALTER TABLE genset ADD CONSTRAINT genset_gen_pulgada_check CHECK (gen_pulgada IN (3, 4, 5, 6))');
        DB::statement('ALTER TABLE genset ADD CONSTRAINT genset_gen_cuota_check CHECK (gen_cuota IN (30, 35, 40, 45, 50, 55, 60, 65, 70))');
    }

    public function down(): void
    {
        Schema::dropIfExists('genset');
    }
};

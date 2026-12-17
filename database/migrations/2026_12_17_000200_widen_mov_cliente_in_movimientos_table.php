<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // mov_cliente guarda ahora "Cliente, Destino"
        DB::statement('ALTER TABLE movimientos MODIFY mov_cliente VARCHAR(255) NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE movimientos MODIFY mov_cliente VARCHAR(100) NOT NULL');
    }
};

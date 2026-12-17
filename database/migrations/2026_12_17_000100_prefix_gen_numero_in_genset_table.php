<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // gen_numero pasa de 4 dígitos (5362) a prefijo + 4 dígitos (GS5362)
        DB::table('genset')->update([
            'gen_numero' => DB::raw("CONCAT('GS', gen_numero)"),
        ]);
    }

    public function down(): void
    {
        DB::table('genset')->update([
            'gen_numero' => DB::raw('SUBSTRING(gen_numero, 3)'),
        ]);
    }
};

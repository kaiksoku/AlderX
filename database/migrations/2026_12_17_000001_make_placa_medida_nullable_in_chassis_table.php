<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Los dollys no usan placa ni medida (tampoco tipo ni categoría, que ya admiten NULL)
        DB::statement('ALTER TABLE chassis MODIFY chass_placa VARCHAR(15) NULL');
        DB::statement('ALTER TABLE chassis MODIFY chass_medida TINYINT UNSIGNED NULL');
    }

    public function down(): void
    {
        DB::table('chassis')->whereNull('chass_placa')->update(['chass_placa' => DB::raw("CONCAT('SIN-', chass_id)")]);
        DB::table('chassis')->whereNull('chass_medida')->update(['chass_medida' => 40]);

        DB::statement('ALTER TABLE chassis MODIFY chass_placa VARCHAR(15) NOT NULL');
        DB::statement('ALTER TABLE chassis MODIFY chass_medida TINYINT UNSIGNED NOT NULL');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chassis', function (Blueprint $table) {
            // Tipo de equipo de arrastre: CH chassis, PL plataforma, DL dolly, FU furgón, PI pipa
            $table->enum('chass_arrastre', ['CH', 'PL', 'DL', 'FU', 'PI'])->default('CH')->after('chass_numero');
        });

        // chass_numero pasa de 4 dígitos (1001) a prefijo + 4 dígitos (CH1001)
        DB::statement('ALTER TABLE chassis MODIFY chass_numero VARCHAR(6) NOT NULL');

        // Los equipos existentes son todos chassis
        DB::table('chassis')->update([
            'chass_numero' => DB::raw("CONCAT('CH', chass_numero)"),
            'chass_arrastre' => 'CH',
        ]);
    }

    public function down(): void
    {
        DB::table('chassis')->update([
            'chass_numero' => DB::raw('SUBSTRING(chass_numero, 3)'),
        ]);

        DB::statement('ALTER TABLE chassis MODIFY chass_numero VARCHAR(4) NOT NULL');

        Schema::table('chassis', function (Blueprint $table) {
            $table->dropColumn('chass_arrastre');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movimientos', function (Blueprint $table) {
            // NULL cuando el cabezal es AGREGADO (o un movimiento anterior a la tabla cabezales)
            $table->unsignedBigInteger('mov_cabezal_id')->nullable()->after('mov_cabezal');
            $table->foreign('mov_cabezal_id')->references('cab_id')->on('cabezales');
        });
    }

    public function down(): void
    {
        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropForeign(['mov_cabezal_id']);
            $table->dropColumn('mov_cabezal_id');
        });
    }
};

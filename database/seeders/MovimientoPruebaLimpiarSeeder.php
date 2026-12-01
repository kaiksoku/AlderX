<?php

namespace Database\Seeders;

use App\Models\Movimiento;
use Illuminate\Database\Seeder;

/**
 * Borra solo los movimientos creados por MovimientoPruebaSeeder (boletas "PRB-").
 */
class MovimientoPruebaLimpiarSeeder extends Seeder
{
    public function run(): void
    {
        $borrados = Movimiento::where('mov_boleta', 'like', MovimientoPruebaSeeder::PREFIJO . '%')->delete();

        $this->command->info("Movimientos de prueba eliminados: {$borrados}.");
    }
}

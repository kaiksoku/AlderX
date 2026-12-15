<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Cabezal;

class CabezalesSeeder extends Seeder
{
    public function run()
    {
        $cabezalesData = [
            ['numero' => '0093', 'placas' => 'C-939BFS', 'marca' => 'International', 'linea' => 'Toro', 'ejes' => 1, 'estado' => 'Disponible'],
        ];

        foreach ($cabezalesData as $data) {
            // updateOrCreate permite correr el seeder más de una vez sin duplicar
            Cabezal::updateOrCreate(
                ['cab_numero' => $data['numero']],
                [
                    'cab_placas' => $data['placas'],
                    'cab_marca'  => $data['marca'],
                    'cab_linea'  => $data['linea'],
                    'cab_ejes'   => $data['ejes'],
                    'cab_estado' => $data['estado'],
                ]
            );
        }
    }
}

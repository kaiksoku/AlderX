<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Chassis;

class DollysSeeder extends Seeder
{
    public function run()
    {
        // Un dolly por fila, por ejemplo:
        // ['numero' => 1001, 'ejes' => 2, 'estado' => 'Disponible'],
        $dollysData = [
        ];

        foreach ($dollysData as $data) {
            Chassis::firstOrCreate(
                ['chass_numero' => 'DL' . $data['numero']],
                [
                    'chass_arrastre' => 'DL',
                    'chass_ejes'     => $data['ejes'],
                    'chass_estado'   => $data['estado'],
                ]
            );
        }
    }
}

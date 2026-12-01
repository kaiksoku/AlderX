<?php

namespace Database\Seeders;

use App\Models\Chassis;
use App\Models\Genset;
use App\Models\Movimiento;
use App\Models\Recintos;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Inserta movimientos de prueba (salidas e ingresos mezclados) para probar el historial.
 * Todas las boletas empiezan con "PRB-" para poder borrarlas con MovimientoPruebaLimpiarSeeder.
 */
class MovimientoPruebaSeeder extends Seeder
{
    public const PREFIJO = 'PRB-';

    public function run(): void
    {
        $chassis = Chassis::all();
        $gensets = Genset::all();
        $usuarios = User::pluck('id')->all();
        $recintos = Recintos::pluck('reci_id')->all();

        if ($chassis->isEmpty() || $usuarios === [] || $recintos === []) {
            $this->command->error('Se necesitan chassis, usuarios y recintos existentes para generar los datos.');
            return;
        }

        Movimiento::where('mov_boleta', 'like', self::PREFIJO . '%')->delete();

        $clientes = ['BANASA', 'CROWLEY', 'DOLE', 'CHIQUITA', 'FRESH DEL MONTE'];
        $navieras = ['MAERSK', 'HAPAG-LLOYD', 'CMA CGM', 'MSC'];
        $contenidos = ['BANANO', 'PLATANO', 'MELON', 'CHASSIS'];
        $conductores = ['LUIS GRAMAJO', 'LUIS CARRILLO', 'UBER SAMAYOA', 'JUAN PEREZ', 'MARIO LOPEZ'];
        $marcasLlanta = ['HANKOOK', 'GOODYEAR', 'ANNAITE', 'MICHELIN', 'BRIDGESTONE'];

        $hoy = Carbon::today();
        $total = 60;
        $salidas = 0;
        $ingresos = 0;

        for ($i = 1; $i <= $total; $i++) {
            $boleta = self::PREFIJO . str_pad($i, 4, '0', STR_PAD_LEFT);
            $fechaSalida = $hoy->copy()->subDays(mt_rand(0, 10));
            $unidad = $chassis->random();
            $conContenedor = mt_rand(0, 1) === 1;
            $conMotor = mt_rand(1, 5) !== 1;
            $segundoMotor = $conMotor && mt_rand(1, 4) === 1;
            $cantidadLlantas = mt_rand(1, 4) === 1 ? 10 : 8;

            $base = [
                'mov_boleta' => $boleta,
                'mov_recinto' => $recintos[array_rand($recintos)],
                'mov_condicionista' => $usuarios[array_rand($usuarios)],
                'mov_digitador' => $usuarios[array_rand($usuarios)],
                'mov_cabezal' => (string) mt_rand(400, 750),
                'mov_placacabezal' => 'C-' . mt_rand(100, 999) . chr(mt_rand(65, 90)) . chr(mt_rand(65, 90)) . chr(mt_rand(65, 90)),
                'mov_kilometraje' => mt_rand(10000, 300000),
                'mov_contenido' => $conContenedor ? $contenidos[mt_rand(0, 2)] : 'CHASSIS',
                'mov_cliente' => $clientes[array_rand($clientes)],
                'mov_conductor' => $conductores[array_rand($conductores)],
                'mov_chassis' => $unidad->chass_id,
                'mov_placachassis' => $unidad->chass_placa,
                'mov_pvchassis' => (string) mt_rand(100, 999),
                'mov_chassisfecha' => $fechaSalida->toDateString(),
                'mov_hubodometro' => mt_rand(10000, 99999),
                'mov_observaciones' => 'PRUEBA',
            ];

            if ($conContenedor) {
                $base += [
                    'mov_contenedor' => chr(mt_rand(65, 90)) . chr(mt_rand(65, 90)) . chr(mt_rand(65, 90)) . 'U' . mt_rand(1000000, 9999999),
                    'mov_pvcontenedor' => (string) mt_rand(100, 999),
                    'mov_contenedorfecha' => $fechaSalida->toDateString(),
                    'mov_naviera' => $navieras[array_rand($navieras)],
                    'mov_setpoint' => (string) mt_rand(2, 13),
                    'mov_damper' => (string) mt_rand(10, 30),
                    'mov_sellocontenedor' => (string) mt_rand(100000, 999999),
                ];
            }

            for ($n = 1; $n <= 12; $n++) {
                if ($n > $cantidadLlantas) {
                    break;
                }
                $base["mov_llanta{$n}_quemado"] = (string) mt_rand(6000, 6100);
                $base["mov_llanta{$n}_profundidad"] = (string) mt_rand(8, 22);
                $base["mov_llanta{$n}_marca"] = $marcasLlanta[array_rand($marcasLlanta)];
            }

            foreach (['suspension', 'guardafangos', 'patas', 'luces', 'seguridad', 'estructura_general'] as $campo) {
                $base["mov_ch_$campo"] = mt_rand(1, 10) === 1 ? 'malo' : 'bueno';
            }
            if ($conMotor) {
                foreach (['puertas', 'tapon', 'argolla', 'blindajes', 'estructura_general'] as $campo) {
                    $base["mov_gs_$campo"] = mt_rand(1, 10) === 1 ? 'malo' : 'bueno';
                }
            }

            $motores = [];
            if ($conMotor && $gensets->isNotEmpty()) {
                $motores[1] = $gensets->random();
                if ($segundoMotor) {
                    $motores[2] = $gensets->random();
                }
            }

            $salida = $base + [
                'mov_fecha' => $fechaSalida->toDateString(),
                'mov_hora' => sprintf('%02d:%02d:00', mt_rand(0, 23), mt_rand(0, 59)),
                'mov_tipomovimiento' => 'salida',
            ];
            foreach ($motores as $n => $genset) {
                $salidaGal = mt_rand(30, 50);
                $cargado = mt_rand(0, 20);
                $salida += [
                    "mov_genset_$n" => $genset->gen_id,
                    "mov_pvgenset_$n" => (string) mt_rand(100, 999),
                    "mov_gensetfecha_$n" => $fechaSalida->toDateString(),
                    "mov_horometro_salida_$n" => mt_rand(1000, 9000),
                    "mov_gal_salida_$n" => $salidaGal,
                    "mov_gal_diferencia_$n" => $salidaGal - $cargado,
                    "mov_marchamotanque_$n" => (string) mt_rand(7000, 7999),
                    "mov_marchamopuerta_$n" => (string) mt_rand(1000, 1999),
                    "mov_marchamopanel1_$n" => (string) mt_rand(1000, 1999),
                    "mov_marchamopanel2_$n" => (string) mt_rand(1000, 1999),
                ];
            }
            Movimiento::create($salida);
            $salidas++;

            // Aproximadamente la mitad de las salidas ya tiene su ingreso con la misma boleta
            if (mt_rand(0, 1) === 1) {
                $fechaIngreso = $fechaSalida->copy()->addDays(mt_rand(0, 2));
                if ($fechaIngreso->gt($hoy)) {
                    $fechaIngreso = $hoy->copy();
                }

                $ingreso = $base + [
                    'mov_fecha' => $fechaIngreso->toDateString(),
                    'mov_hora' => sprintf('%02d:%02d:00', mt_rand(0, 23), mt_rand(0, 59)),
                    'mov_tipomovimiento' => 'ingreso',
                ];
                foreach ($motores as $n => $genset) {
                    $ingreso += [
                        "mov_genset_$n" => $genset->gen_id,
                        "mov_pvgenset_$n" => $salida["mov_pvgenset_$n"],
                        "mov_gensetfecha_$n" => $fechaIngreso->toDateString(),
                        "mov_horometro_salida_$n" => $salida["mov_horometro_salida_$n"],
                        "mov_horometro_ingreso_$n" => $salida["mov_horometro_salida_$n"] + mt_rand(5, 60),
                        "mov_gal_ingreso_$n" => mt_rand(10, 40),
                    ];
                }
                Movimiento::create($ingreso);
                $ingresos++;
            }
        }

        $this->command->info("Movimientos de prueba creados: {$salidas} salidas y {$ingresos} ingresos.");
    }
}

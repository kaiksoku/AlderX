<?php

namespace App\Support;

use App\Models\Movimiento;
use Carbon\Carbon;

/**
 * Definición única de las columnas del historial de movimientos.
 * La usan tanto la tabla en pantalla como la exportación a Excel.
 */
class HistorialColumnas
{
    public const VACIO = '---';

    /**
     * @return array<int, array{0: string, 1: callable(Movimiento): string}>
     */
    public static function todas(): array
    {
        $dato = fn($valor) => ($valor === null || $valor === '') ? self::VACIO : (string) $valor;
        $fecha = fn($valor) => $valor ? Carbon::parse($valor)->format('d-m-Y') : self::VACIO;

        $columnas = [
            ['Boleta', fn($m) => $dato($m->mov_boleta)],
            ['Movimiento', fn($m) => $dato(ucfirst((string) $m->mov_tipomovimiento))],
            ['Recinto', fn($m) => $dato(optional($m->recinto)->reci_nombre)],
            ['Fecha', fn($m) => $fecha($m->mov_fecha)],
            ['Hora', fn($m) => $dato($m->mov_hora)],
            ['Condicionista', fn($m) => $dato(optional($m->condicionista)->name)],
            ['Digitador', fn($m) => $dato(optional($m->digitador)->name)],

            ['Cabezal', fn($m) => $dato($m->mov_cabezal)],
            ['Placa Cabezal', fn($m) => $dato($m->mov_placacabezal)],
            ['Kilometraje', fn($m) => $dato($m->mov_kilometraje)],

            ['Contenedor', fn($m) => $dato($m->mov_contenedor)],
            ['PV Contenedor', fn($m) => $dato($m->mov_pvcontenedor)],
            ['Fecha PV Contenedor', fn($m) => $fecha($m->mov_contenedorfecha)],
            ['Naviera', fn($m) => $dato($m->mov_naviera)],
            ['Setpoint', fn($m) => $dato($m->mov_setpoint)],
            ['Damper', fn($m) => $dato($m->mov_damper)],
            ['Sello Contenedor', fn($m) => $dato($m->mov_sellocontenedor)],

            ['Contenido', fn($m) => $dato($m->mov_contenido)],
            ['Cliente', fn($m) => $dato($m->mov_cliente)],
            ['Conductor', fn($m) => $dato($m->mov_conductor)],

            ['Chassis', fn($m) => $dato(optional($m->chassis)->chass_numero ?? $m->mov_chassis)],
            ['Placa Chassis', fn($m) => $dato($m->mov_placachassis)],
            ['PV Chassis', fn($m) => $dato($m->mov_pvchassis)],
            ['Fecha PV Chassis', fn($m) => $fecha($m->mov_chassisfecha)],
            ['Hubodómetro', fn($m) => $dato($m->mov_hubodometro)],
        ];

        // Genset 1 y 2, con su combustible y marchamos
        foreach ([1, 2] as $n) {
            $relacion = 'genset' . $n;
            $columnas = array_merge($columnas, [
                ["Genset $n", fn($m) => $dato(optional($m->$relacion)->gen_numero ?? $m->{"mov_genset_$n"})],
                ["PV Genset $n", fn($m) => $dato($m->{"mov_pvgenset_$n"})],
                ["Fecha PV Genset $n", fn($m) => $fecha($m->{"mov_gensetfecha_$n"})],
                ["Horómetro Ingreso $n", fn($m) => $dato($m->{"mov_horometro_ingreso_$n"})],
                ["Horómetro Salida $n", fn($m) => $dato($m->{"mov_horometro_salida_$n"})],
                ["Galones Salida $n", fn($m) => $dato($m->{"mov_gal_salida_$n"})],
                ["Galones Diferencia $n", fn($m) => $dato($m->{"mov_gal_diferencia_$n"})],
                ["Galones Ingreso $n", fn($m) => $dato($m->{"mov_gal_ingreso_$n"})],
                ["Marchamo Tanque $n", fn($m) => $dato($m->{"mov_marchamotanque_$n"})],
                ["Marchamo Puerta $n", fn($m) => $dato($m->{"mov_marchamopuerta_$n"})],
                ["Marchamo Panel 1 (G$n)", fn($m) => $dato($m->{"mov_marchamopanel1_$n"})],
                ["Marchamo Panel 2 (G$n)", fn($m) => $dato($m->{"mov_marchamopanel2_$n"})],
            ]);
        }

        // Llantas: quemado / profundidad / marca
        foreach (range(1, 12) as $n) {
            $columnas[] = ["Llanta $n (Quem. / Prof. / Marca)", function ($m) use ($n) {
                $partes = [
                    $m->{"mov_llanta{$n}_quemado"},
                    $m->{"mov_llanta{$n}_profundidad"},
                    $m->{"mov_llanta{$n}_marca"},
                ];
                if (collect($partes)->every(fn($p) => $p === null || $p === '')) {
                    return self::VACIO;
                }
                return implode(' / ', array_map(fn($p) => ($p === null || $p === '') ? '-' : $p, $partes));
            }];
        }

        // Inspecciones
        $chassis = ['suspension' => 'Suspensión', 'guardafangos' => 'Guardafangos', 'patas' => 'Patas', 'luces' => 'Luces', 'seguridad' => 'Seguridad', 'estructura_general' => 'Estructura General'];
        foreach ($chassis as $campo => $etiqueta) {
            $columnas[] = ["Chassis: $etiqueta", fn($m) => $dato(ucfirst((string) $m->{"mov_ch_$campo"}))];
        }
        $genset = ['puertas' => 'Puertas', 'tapon' => 'Tapón', 'argolla' => 'Argolla', 'blindajes' => 'Blindajes', 'estructura_general' => 'Estructura General'];
        foreach ($genset as $campo => $etiqueta) {
            $columnas[] = ["Genset: $etiqueta", fn($m) => $dato(ucfirst((string) $m->{"mov_gs_$campo"}))];
        }

        $columnas[] = ['Observaciones', fn($m) => $dato($m->mov_observaciones)];

        return $columnas;
    }
}

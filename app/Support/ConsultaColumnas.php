<?php

namespace App\Support;

use App\Models\Movimiento;
use Carbon\Carbon;

/**
 * Columnas de la consulta de equipos (genset, chassis, contenedor o cabezal).
 */
class ConsultaColumnas
{
    public const VACIO = '---';

    /**
     * @return array<int, array{0: string, 1: callable(Movimiento): string}>
     */
    public static function todas(): array
    {
        $dato = fn($valor) => ($valor === null || $valor === '') ? self::VACIO : (string) $valor;

        // Une los valores del genset 1 y 2 (si existen) con " / "
        $porGenset = function (callable $valor) use ($dato) {
            return function ($m) use ($valor, $dato) {
                $valores = collect([1, 2])
                    ->map(fn($n) => $valor($m, $n))
                    ->filter(fn($v) => $v !== null && $v !== '')
                    ->all();

                return $valores === [] ? self::VACIO : implode(' / ', $valores);
            };
        };

        return [
            ['Boleta', fn($m) => $dato($m->mov_boleta)],
            ['Movimiento', fn($m) => $dato(ucfirst((string) $m->mov_tipomovimiento))],
            ['Recinto', fn($m) => $dato(optional($m->recinto)->reci_nombre)],
            ['Fecha', fn($m) => $m->mov_fecha ? Carbon::parse($m->mov_fecha)->format('d-m-Y') : self::VACIO],
            ['Hora', fn($m) => $dato($m->mov_hora)],
            ['Cabezal', fn($m) => $dato(trim($m->mov_cabezal . ' ' . $m->mov_placacabezal))],
            ['Piloto', fn($m) => $dato($m->mov_conductor)],
            ['Contenedor', fn($m) => $dato($m->mov_contenedor)],
            ['Marchamo', fn($m) => $dato($m->mov_sellocontenedor)],
            ['Chassis', fn($m) => $dato(optional($m->chassis)->chass_numero ?? $m->mov_chassis)],
            ['PV Chassis', fn($m) => $dato($m->mov_pvchassis)],
            ['Genset', $porGenset(fn($m, $n) => optional($m->{"genset$n"})->gen_numero ?? $m->{"mov_genset_$n"})],
            ['PV Genset', $porGenset(fn($m, $n) => $m->{"mov_pvgenset_$n"})],
            ['Diesel de salida', $porGenset(fn($m, $n) => $m->{"mov_gal_salida_$n"})],
            ['Abasteció', $porGenset(fn($m, $n) => $m->{"mov_gal_diferencia_$n"})],
            ['Diesel ingreso', $porGenset(fn($m, $n) => $m->{"mov_gal_ingreso_$n"})],
            ['Horómetro salida', $porGenset(fn($m, $n) => $m->{"mov_horometro_salida_$n"})],
            ['Horómetro ingreso', $porGenset(fn($m, $n) => $m->{"mov_horometro_ingreso_$n"})],
            ['Marchamo Tanque', $porGenset(fn($m, $n) => $m->{"mov_marchamotanque_$n"})],
            ['Contenido', fn($m) => $dato($m->mov_contenido)],
            ['Destino', fn($m) => $dato($m->mov_cliente)],
            ['Condicionista', fn($m) => $dato(optional($m->condicionista)->name)],
            ['Digitador', fn($m) => $dato(optional($m->digitador)->name)],
        ];
    }
}

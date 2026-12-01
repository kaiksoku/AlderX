@php
    // Valor de un campo del movimiento; vacío si el movimiento aún no existe (lado en blanco para llenar a mano)
    $d = fn(string $campo) => $m ? $m->$campo : null;
    $fecha = fn($x) => $x ? \Carbon\Carbon::parse($x)->format('d/m/Y') : '';
    $hora = fn($x) => $x ? substr((string) $x, 0, 5) : '';

    // Sección: título opcional + campos con la etiqueta pequeña arriba y el valor debajo (rejilla de 24 columnas)
    $seccion = function (string $titulo, array $filas) {
        $span = [1 => 24, 2 => 12, 3 => 8, 4 => 6];
        $html = $titulo !== '' ? '<div class="sec">' . e($titulo) . '</div>' : '';
        $html .= '<table class="campos"><colgroup>' . str_repeat('<col style="width:4.1667%">', 24) . '</colgroup>';

        foreach ($filas as $pares) {
            $html .= '<tr>';
            foreach ($pares as [$etiqueta, $valor]) {
                $html .= '<td colspan="' . $span[count($pares)] . '"><div class="l">' . e($etiqueta) . '</div>'
                    . '<div class="v">' . e((string) $valor) . '</div></td>';
            }
            $html .= '</tr>';
        }

        return new \Illuminate\Support\HtmlString($html . '</table>');
    };

    $tipoChassis = $m && $m->chassis ? $m->chassis->chass_ejes . 'x' . $m->chassis->chass_medida : '';

    $genset = function (int $n) use ($m, $d, $fecha, $seccion) {
        $numero = $m ? (optional($m->{"genset$n"})->gen_numero ?? $m->{"mov_genset_$n"}) : '';

        return $seccion("GENSET / MOTOR $n", [
            [['Genset', $numero], ['PV Genset', $d("mov_pvgenset_$n")], ['Fecha PV', $fecha($d("mov_gensetfecha_$n"))]],
            [['Horómetro salida', $d("mov_horometro_salida_$n")], ['Horómetro ingreso', $d("mov_horometro_ingreso_$n")]],
            [['Diesel salida', $d("mov_gal_salida_$n")], ['Abasteció', $d("mov_gal_diferencia_$n")], ['Diesel ingreso', $d("mov_gal_ingreso_$n")]],
            [['M. tanque', $d("mov_marchamotanque_$n")], ['M. puerta', $d("mov_marchamopuerta_$n")], ['M. panel 1', $d("mov_marchamopanel1_$n")], ['M. panel 2', $d("mov_marchamopanel2_$n")]],
        ]);
    };

    $marca = fn($valor, $esperado) => $valor === $esperado ? 'X' : '';

    $inspeccionChassis = ['suspension' => 'Suspensión', 'guardafangos' => 'Guardafangos', 'patas' => 'Patas', 'luces' => 'Luces', 'seguridad' => 'Seguridad', 'estructura_general' => 'Estructura general'];
    $inspeccionGenset = ['puertas' => 'Puertas', 'tapon' => 'Tapón', 'argolla' => 'Argolla', 'blindajes' => 'Blindajes', 'estructura_general' => 'Estructura general'];
@endphp

<div class="tipo">{{ $tipo }}</div>

{!! $seccion('', [
    [['Fecha', $fecha($d('mov_fecha'))], ['Hora', $hora($d('mov_hora'))], ['Recinto', $m ? optional($m->recinto)->reci_nombre : '']],
    [['Condicionista', $m ? optional($m->condicionista)->name : ''], ['Digitador', $m ? optional($m->digitador)->name : '']],
    [['Cabezal', $d('mov_cabezal')], ['Placa cabezal', $d('mov_placacabezal')], ['Kilometraje', $d('mov_kilometraje')]],
    [['Piloto', $d('mov_conductor')]],
    [['Contenido', $d('mov_contenido')], ['Destino', $d('mov_cliente')]],
]) !!}

{!! $seccion('CONTENEDOR', [
    [['Contenedor', $d('mov_contenedor')], ['PV contenedor', $d('mov_pvcontenedor')], ['Fecha PV', $fecha($d('mov_contenedorfecha'))]],
    [['Naviera', $d('mov_naviera')], ['Sello', $d('mov_sellocontenedor')]],
    [['Setpoint', $d('mov_setpoint')], ['Damper', $d('mov_damper')]],
]) !!}

{!! $seccion('CHASSIS', [
    [['Chassis', $m ? (optional($m->chassis)->chass_numero ?? $m->mov_chassis) : ''], ['Placa', $d('mov_placachassis')], ['Tipo', $tipoChassis]],
    [['PV chassis', $d('mov_pvchassis')], ['Fecha PV', $fecha($d('mov_chassisfecha'))], ['Hubodómetro', $d('mov_hubodometro')]],
]) !!}

{!! $genset(1) !!}
{!! $genset(2) !!}

<div class="sec">LLANTAS</div>
<table class="llantas">
    <colgroup>
        <col style="width: 5%"><col style="width: 11%"><col style="width: 11%"><col style="width: 23%">
        <col style="width: 5%"><col style="width: 11%"><col style="width: 11%"><col style="width: 23%">
    </colgroup>
    <tr>
        @foreach([1, 2] as $grupo)
            <th>#</th><th>Quemado</th><th>Prof.</th><th>Marca</th>
        @endforeach
    </tr>
    @foreach(range(1, 6) as $fila)
        <tr>
            @foreach([$fila, $fila + 6] as $n)
                <td class="n">{{ $n }}</td>
                <td>{{ $d("mov_llanta{$n}_quemado") }}</td>
                <td>{{ $d("mov_llanta{$n}_profundidad") }}</td>
                <td>{{ $d("mov_llanta{$n}_marca") }}</td>
            @endforeach
        </tr>
    @endforeach
</table>

<div class="sec">INSPECCIÓN</div>
<table>
    <tr>
        <td style="width: 50%; vertical-align: top; padding-right: 2px;">
            <table class="insp">
                <tr><th style="text-align: left;">Chassis</th><th>Bueno</th><th>Malo</th></tr>
                @foreach($inspeccionChassis as $campo => $etiqueta)
                    <tr>
                        <td>{{ $etiqueta }}</td>
                        <td class="mk">{{ $marca($d("mov_ch_$campo"), 'bueno') }}</td>
                        <td class="mk">{{ $marca($d("mov_ch_$campo"), 'malo') }}</td>
                    </tr>
                @endforeach
            </table>
        </td>
        <td style="width: 50%; vertical-align: top; padding-left: 2px;">
            <table class="insp">
                <tr><th style="text-align: left;">Genset</th><th>Bueno</th><th>Malo</th></tr>
                @foreach($inspeccionGenset as $campo => $etiqueta)
                    <tr>
                        <td>{{ $etiqueta }}</td>
                        <td class="mk">{{ $marca($d("mov_gs_$campo"), 'bueno') }}</td>
                        <td class="mk">{{ $marca($d("mov_gs_$campo"), 'malo') }}</td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>

<div class="sec">OBSERVACIONES</div>
<div class="obs">{{ $d('mov_observaciones') }}</div>

<table class="firmas">
    <tr>
        <td>
            <div class="nombre">{{ $m ? optional($m->condicionista)->name : '' }}</div>
            <div class="linea">Condicionista</div>
        </td>
        <td>
            <div class="nombre">{{ $d('mov_conductor') }}</div>
            <div class="linea">Piloto</div>
        </td>
        <td>
            <div class="nombre">{{ $m ? optional($m->digitador)->name : '' }}</div>
            <div class="linea">Digitador</div>
        </td>
    </tr>
</table>

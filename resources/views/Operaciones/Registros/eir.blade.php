<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de inspección de equipo {{ $boleta }}</title>
    <style>
        @page { margin: 0.25in 0.3in; }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 7pt;
            line-height: 1;
            color: #000;
            margin: 0;
        }

        table { border-collapse: collapse; width: 100%; }

        .encabezado td { vertical-align: middle; }
        .encabezado .titulo { text-align: center; font-size: 14pt; font-weight: bold; padding-bottom: 3px; }
        .encabezado .codigo { text-align: center; }
        .encabezado .num { text-align: right; font-size: 7pt; }
        .encabezado .num .boleta { font-size: 14pt; font-weight: bold; }

        table.recintos td { border: 0.5px solid #000; padding: 3px 4px; font-size: 7.5pt; text-align: center; }
        table.recintos td.rotulo { background: #d9d9d9; font-weight: bold; }
        table.recintos td.x { width: 5%; font-weight: bold; font-size: 9pt; }

        .lados { table-layout: fixed; }
        .lados > tbody > tr > td { vertical-align: top; width: 50%; }
        .lados > tbody > tr > td.izq { padding-right: 4px; }
        .lados > tbody > tr > td.der { padding-left: 4px; }

        .tipo {
            background: #000; color: #fff; text-align: center;
            font-size: 10pt; font-weight: bold; padding: 3px 0; letter-spacing: 3px;
        }

        .sec {
            background: #d9d9d9; font-weight: bold; font-size: 6.5pt;
            padding: 2px 4px; margin-top: 4px; border: 0.5px solid #000;
        }

        table.campos, table.llantas, table.insp { margin-top: -0.5px; }
        table.campos { table-layout: fixed; }
        table.campos td, table.llantas td, table.llantas th, table.insp td, table.insp th {
            border: 0.5px solid #000; overflow: hidden; white-space: nowrap;
        }
        table.campos td { padding: 1px 3px 2px; }
        table.campos .l { font-size: 5.5pt; color: #444; height: 7px; }
        table.campos .v { font-size: 9pt; font-weight: bold; height: 11px; }

        table.llantas td, table.llantas th, table.insp td, table.insp th { padding: 2px 3px; }
        table.llantas th, table.insp th { background: #f2f2f2; font-size: 6pt; }
        table.llantas td { font-size: 7.5pt; }
        table.llantas td.n { text-align: center; font-weight: bold; background: #f2f2f2; }
        table.insp td { font-size: 7pt; }
        table.insp td.mk { text-align: center; font-weight: bold; width: 14%; }

        .obs { border: 0.5px solid #000; height: 44px; padding: 3px 4px; font-size: 8pt; overflow: hidden; margin-top: -0.5px; }

        table.firmas td { text-align: center; vertical-align: bottom; font-size: 6.5pt; width: 50%; }
        table.firmas td .espacio-firma { height: 62px; }
        table.firmas td .espacio-firma img { max-height: 60px; max-width: 90%; }
        table.firmas td .linea { border-top: 0.5px solid #000; margin: 0 8px; padding-top: 2px; }
        table.firmas td .nombre { font-size: 7pt; height: 10px; }
    </style>
</head>
<body>

    <table class="encabezado">
        <tr>
            <td style="width: 22%;">
                <img src="{{ public_path('Imagenes/LogoILG.png') }}" style="height: 42px;">
            </td>
            <td style="width: 56%;">
                <div class="titulo">REPORTE DE INSPECCIÓN DE EQUIPO</div>
                <div class="codigo"><img src="{{ $codigoBarras }}" style="height: 28px; width: 230px;"></div>
            </td>
            <td class="num" style="width: 22%;">
                N°<br><span class="boleta">{{ $boleta }}</span>
            </td>
        </tr>
    </table>

    <table class="recintos" style="margin-top: 5px;">
        <tr>
            <td class="rotulo" style="width: 12%;">RECINTO</td>
            @foreach($recintos as $recinto)
                <td>{{ $recinto->reci_nombre }}</td>
                <td class="x">{{ $recinto->reci_id == $recintoActual ? 'X' : '' }}</td>
            @endforeach
        </tr>
    </table>

    <table class="lados" style="margin-top: 5px;">
        <tbody>
            <tr>
                <td class="izq">
                    @include('operaciones.registros.eir-lado', ['m' => $salida, 'tipo' => 'SALIDA', 'boleta' => $boleta, 'firma' => $firmaSalida])
                </td>
                <td class="der">
                    @include('operaciones.registros.eir-lado', ['m' => $ingreso, 'tipo' => 'INGRESO', 'boleta' => $boleta, 'firma' => $firmaIngreso])
                </td>
            </tr>
        </tbody>
    </table>

</body>
</html>

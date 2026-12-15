@extends('layouts.app')

@section('content')

<style>
    /* Fila de filtros tipo Excel */
    tr.filtros th {
        padding: 1px 1px;
    }

    tr.filtros .filtro {
        height: 18px;
        padding: 0 4px;
        font-size: 10.5px;
        line-height: 1.1;
        border-radius: 3px;
    }

    /* Móvil: los campos y botones de fecha se apilan y ocupan todo el ancho */
    @media (max-width: 767.98px) {
        .historial-barra {
            flex-direction: column;
            align-items: stretch !important;
        }

        .historial-barra > small {
            margin-top: 8px;
            text-align: right;
        }

        .historial-form {
            flex-wrap: wrap;
        }

        .historial-form .historial-fecha {
            flex: 1 1 100%;
            margin: 0 0 8px 0 !important;
        }

        .historial-form .historial-fecha span {
            min-width: 52px;
        }

        .historial-form .historial-fecha input {
            flex: 1 1 auto;
            min-width: 0;
        }

        .historial-form .historial-accion {
            flex: 1 1 0;
            margin: 0 !important;
        }

        .historial-form .historial-accion + .historial-accion {
            margin-left: 8px !important;
        }

        .historial-form .historial-accion .btn {
            width: 100%;
            white-space: nowrap;
        }
    }
</style>

@php
    // Columnas compartidas con la exportación a Excel: [encabezado, función que obtiene el valor]
    $columnas = \App\Support\HistorialColumnas::todas();
@endphp

    <title>Historial de Movimientos</title>

    {{-- CSS --}}
    <head>
        <link rel="stylesheet" href="{{ asset('archivos/tables/table.css') }}">
        <link rel="stylesheet" href="{{ asset('archivos/tables/alerts.css') }}">
    </head>

    {{-- MENSAJES --}}
    @if(session('mensaje'))
        <div class="mensaje-alert success">
            {{ session('mensaje') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mensaje-alert danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="container-fluid">
        <div class="card card-outline card-success">

            {{-- HEADER --}}
            <div class="card-header">

                <div class="d-flex align-items-center w-100">
                    <h3 class="card-title mb-0">Historial de Movimientos</h3>
                </div>

                <br>

                <div class="d-flex align-items-center justify-content-between historial-barra">

                    {{-- FILTRO FECHAS --}}
                    <form method="GET" action="{{ route('historial') }}" class="d-flex align-items-center historial-form">
                        <div class="mr-2 d-flex align-items-center historial-fecha">
                            <span class="mr-1">Desde:</span>
                            <input type="date" name="desde" class="form-control" value="{{ $desde }}" required>
                        </div>

                        <div class="mr-2 d-flex align-items-center historial-fecha">
                            <span class="mr-1">Hasta:</span>
                            <input type="date" name="hasta" class="form-control" value="{{ $hasta }}" required>
                        </div>

                        <div class="historial-accion">
                            <button type="submit" class="btn btn-reporte">
                                Actualizar
                            </button>
                        </div>

                        <div class="ml-2 historial-accion">
                            <a id="btn-exportar"
                               href="{{ route('historial.exportar', ['desde' => $desde, 'hasta' => $hasta]) }}"
                               class="btn btn-success">
                                <i class="fas fa-file-excel"></i> Exportar a Excel
                            </a>
                        </div>
                    </form>

                    <small class="text-muted">{{ $movimientos->count() }} movimiento(s)</small>
                </div>
            </div>

            {{-- BODY --}}
            <div class="card-body">

                <div class="table-responsive" id="tabla-scroll">

                    {{-- ESTILOS DE TABLA --}}
                    <style>
                        /* Solo la tabla se desplaza (vertical y horizontal); la altura se ajusta por JS */
                        #tabla-scroll {
                            overflow: auto;
                            max-height: 70vh;
                        }

                        #tabla-scroll thead tr:first-child th {
                            position: sticky;
                            top: 0;
                            z-index: 3;
                            background-color: #343a40;
                            color: #fff;
                        }

                        #tabla-scroll thead tr.filtros th {
                            position: sticky;
                            top: var(--alto-encabezado, 30px);
                            z-index: 2;
                            background-color: #f8f9fa;
                        }

                        .tabla-ajustada {
                            font-size: 12px;
                            table-layout: auto;
                            white-space: nowrap;
                        }

                        .tabla-ajustada th,
                        .tabla-ajustada td {
                            padding: 4px 8px;
                        }

                        @media print {
                            .tabla-ajustada thead {
                                background-color: #f2f2f2 !important;
                            }

                            .tabla-ajustada th,
                            .tabla-ajustada td {
                                border: 1px solid #aaa !important;
                                padding: 4px 8px !important;
                            }

                            body {
                                -webkit-print-color-adjust: exact;
                                print-color-adjust: exact;
                            }
                        }
                    </style>

                    {{-- TABLA --}}
                    <table class="table table-striped tabla-ajustada" cellspacing="0">
                        <thead class="table-dark">
                            <tr>
                                @foreach($columnas as [$encabezado])
                                    <th>{{ $encabezado }}</th>
                                @endforeach
                            </tr>
                            <tr class="filtros">
                                @foreach($columnas as $columna)
                                    <th><input type="text" class="form-control form-control-sm filtro"></th>
                                @endforeach
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($movimientos as $movimiento)
                                <tr>
                                    @foreach($columnas as [$encabezado, $valor])
                                        <td>{{ $valor($movimiento) }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($columnas) }}" class="text-center">
                                        No hay movimientos en el rango de fechas seleccionado.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                </div>
            </div>

            {{-- JS --}}
            <script src="{{ asset('archivos/tables/table.js') }}"></script>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const filtros = document.querySelectorAll('.filtro');
                    const filas = document.querySelectorAll('tbody tr');

                    // Filtra por todas las columnas a la vez, sobre las filas de la página actual
                    function aplicarFiltros() {
                        const valores = Array.from(filtros).map(f => f.value.toLowerCase());

                        filas.forEach(fila => {
                            if (fila.children.length !== valores.length) return;

                            const visible = valores.every((valor, i) =>
                                fila.children[i].textContent.toLowerCase().includes(valor)
                            );

                            fila.style.display = visible ? '' : 'none';
                        });
                    }

                    filtros.forEach(input => input.addEventListener('keyup', aplicarFiltros));

                    // Ajusta la altura de la tabla al espacio disponible en pantalla
                    // y deja el encabezado de filtros pegado debajo del de títulos
                    const contenedor = document.getElementById('tabla-scroll');
                    const primeraFila = contenedor.querySelector('thead tr:first-child');

                    function ajustarAltura() {
                        const arriba = contenedor.getBoundingClientRect().top;
                        contenedor.style.maxHeight = Math.max(250, window.innerHeight - arriba - 30) + 'px';
                        contenedor.style.setProperty('--alto-encabezado', primeraFila.offsetHeight + 'px');
                    }

                    ajustarAltura();
                    window.addEventListener('resize', ajustarAltura);

                    // El botón de Excel siempre exporta las fechas que muestran los campos
                    const inputDesde = document.querySelector('input[name="desde"]');
                    const inputHasta = document.querySelector('input[name="hasta"]');
                    const botonExportar = document.getElementById('btn-exportar');
                    const urlExportar = "{{ route('historial.exportar') }}";

                    function actualizarEnlaceExportar() {
                        const parametros = new URLSearchParams({ desde: inputDesde.value, hasta: inputHasta.value });
                        botonExportar.href = urlExportar + '?' + parametros.toString();
                    }

                    inputDesde.addEventListener('change', actualizarEnlaceExportar);
                    inputHasta.addEventListener('change', actualizarEnlaceExportar);
                });
            </script>

        </div>
    </div>

@endsection

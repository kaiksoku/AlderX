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

    /* Móvil y tablet (incluido horizontal): cada campo ocupa su propia fila y el botón de Excel todo el ancho */
    @media (max-width: 1199.98px) {
        .consulta-barra {
            flex-direction: column;
            align-items: stretch !important;
        }

        .consulta-barra .consulta-envoltorio {
            width: 100%;
            flex-direction: column;
            align-items: stretch !important;
        }

        .card-body .consulta-barra .input-group-wrapper,
        .consulta-barra .input-group-wrapper {
            overflow: visible;
        }

        #search-form {
            flex-wrap: wrap !important;
            width: 100% !important;
            margin-bottom: 8px;
        }

        #search-form .input-group-prepend {
            flex: 0 0 70px;
            margin-bottom: 8px;
        }

        #search-form .input-group-prepend .input-group-text {
            width: 100%;
            border-radius: .25rem 0 0 .25rem;
        }

        #search-form input[type="date"] {
            flex: 1 1 calc(100% - 70px);
            min-width: 0 !important;
            margin: 0 0 8px 0 !important;
            border-radius: 0 .25rem .25rem 0 !important;
        }

        #search-form input[type="search"] {
            flex: 1 1 calc(100% - 48px);
            min-width: 0 !important;
            margin: 0 !important;
            border-radius: .25rem 0 0 .25rem !important;
        }

        #search-form .input-group-append {
            flex: 0 0 48px;
        }

        #search-form .input-group-append .btn {
            width: 100%;
            border-radius: 0 .25rem .25rem 0;
        }

        .consulta-barra .consulta-exportar {
            margin-left: 0 !important;
            text-align: center;
        }
    }
</style>


    <title>Consulta de Equipos</title>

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

@php
    $columnas = \App\Support\ConsultaColumnas::todas();
@endphp

    <div class="container-fluid">
        <div class="card card-outline card-success">

            {{-- HEADER --}}
            <div class="card-header">

                <div class="d-flex align-items-center w-100">
                    <h3 class="card-title mb-0">Consulta de Equipos</h3>

                </div>

                <br>
                <div class="d-flex align-items-center table-hover justify-content-between consulta-barra">


                <!-- Barra de búsqueda -->
                <div class="ms-auto d-flex align-items-center consulta-envoltorio">
                    <div class="input-group-wrapper d-flex align-items-center consulta-envoltorio">
                    <form action="{{ route('consultas') }}" method="GET" class="input-group flex-nowrap" id="search-form" style="max-width: none; width: auto;">
                            <div class="input-group-prepend"><span class="input-group-text">Desde</span></div>
                            <input type="date" name="desde" class="form-control" value="{{ $desde }}" required style="min-width: 150px;" />
                            <div class="input-group-prepend"><span class="input-group-text">Hasta</span></div>
                            <input type="date" name="hasta" class="form-control" value="{{ $hasta }}" required style="min-width: 150px;" />
                            <input type="search" id="form1" name="buscar" class="form-control" value="{{ $buscar }}" maxlength="50" autocomplete="off" placeholder="Genset (GS5362), equipo de arrastre (CH1001), cabezal (CA0572), contenedor o placa" style="min-width: 340px;" />
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>

                        {{-- Siempre visible; se habilita cuando la búsqueda tiene resultados --}}
                        @if($buscar !== '' && $movimientos->isNotEmpty())
                            <a href="{{ route('consultas.exportar', ['buscar' => $buscar, 'desde' => $desde, 'hasta' => $hasta]) }}" class="btn btn-success ml-2 consulta-exportar" style="white-space: nowrap;">
                                <i class="fas fa-file-excel"></i> Exportar a Excel
                            </a>
                        @else
                            <span class="btn btn-success ml-2 disabled consulta-exportar" style="white-space: nowrap;" title="Realice una búsqueda con resultados para exportar">
                                <i class="fas fa-file-excel"></i> Exportar a Excel
                            </span>
                        @endif
                    </div>
                </div>
            </div>
    
            </div>


            {{-- BODY --}}
            <div class="card-body">

                <div class="table-responsive" id="tabla-scroll">

                    {{-- ESTILOS DE TABLA --}}
                    <style>
                        /* Solo la tabla se desplaza; la altura se ajusta por JS */
                        #tabla-scroll {
                            overflow: auto;
                            max-height: 70vh;
                        }

                        #tabla-scroll thead th {
                            position: sticky;
                            top: 0;
                            z-index: 2;
                            background-color: #343a40;
                            color: #fff;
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
                                <th class="text-center">PDF</th>
                                @foreach($columnas as [$encabezado])
                                    <th>{{ $encabezado }}</th>
                                @endforeach
                            </tr>
                        </thead>

                         <tbody>
                            @forelse($movimientos as $movimiento)
                                <tr>
                                    <td class="text-center">
                                        <a href="{{ route('eir.pdf', ['boleta' => $movimiento->mov_boleta, 'tipo' => $movimiento->mov_tipomovimiento]) }}" target="_blank" class="text-danger" title="Hoja EIR de la boleta {{ $movimiento->mov_boleta }}">
                                            <i class="fas fa-file-pdf fa-lg"></i>
                                        </a>
                                    </td>
                                    @foreach($columnas as [$encabezado, $valor])
                                        <td>{{ $valor($movimiento) }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($columnas) + 1 }}" class="text-center text-muted">
                                        @if($buscar === '')
                                            Ingrese un genset (GS5362), un equipo de arrastre (CH1001), un cabezal (CA0572), un contenedor o una placa para consultar su historial.
                                        @else
                                            No se encontraron movimientos para "{{ $buscar }}" entre {{ $desde }} y {{ $hasta }}.
                                        @endif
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
    // table.js envía la búsqueda al perder el foco con el campo vacío, lo que impedía
    // salir de la vista sin buscar; se intercepta el evento antes de que llegue al campo.
    document.getElementById('search-form').addEventListener('focusout', e => e.stopPropagation(), true);

    // Ajusta la altura de la tabla al espacio disponible para que solo ella se desplace
    const contenedor = document.getElementById('tabla-scroll');

    function ajustarAltura() {
        const arriba = contenedor.getBoundingClientRect().top;
        contenedor.style.maxHeight = Math.max(250, window.innerHeight - arriba - 30) + 'px';
    }

    ajustarAltura();
    window.addEventListener('resize', ajustarAltura);
});
</script>

        </div>
    </div>

@endsection

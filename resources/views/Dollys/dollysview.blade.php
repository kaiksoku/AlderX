@extends('layouts.app')

@section('content')

<style>
    .filtro-btn {
        padding: 0 5px;
        margin-left: 4px;
        font-size: 10px;
        line-height: 16px;
    }

    .filtro-menu {
        position: fixed;
        z-index: 1050;
        width: 220px;
        padding: 8px;
        background: #fff;
        color: #212529;
        border: 1px solid #ced4da;
        border-radius: 4px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, .2);
        font-weight: normal;
        white-space: normal;
    }

    .filtro-menu[hidden] {
        display: none;
    }

    .filtro-lista {
        max-height: 220px;
        margin: 6px 0;
        overflow-y: auto;
        border: 1px solid #e9ecef;
        padding: 4px 6px;
    }

    .filtro-lista label {
        display: block;
        margin: 0;
        font-size: 12px;
        cursor: pointer;
    }

    /* Móvil: título arriba y botones en filas que se reparten el ancho */
    @media (max-width: 767.98px) {
        .dollys-barra {
            flex-direction: column;
            align-items: stretch !important;
        }

        .dollys-barra .card-title {
            float: none;
        }

        .dollys-acciones {
            flex-wrap: wrap;
            column-gap: 8px;
            margin-top: 10px;
        }

        .dollys-acciones small {
            flex: 1 1 100%;
            margin: 0 0 8px 0 !important;
        }

        .dollys-acciones .btn {
            flex: 1 1 auto;
            margin: 0 0 8px 0 !important;
            white-space: nowrap;
            text-align: center;
        }
    }
</style>

@php
    $columnas = [
        'chass_numero' => 'Dolly',
        'chass_ejes' => 'Ejes',
        'chass_estado' => 'Estado',
    ];
    $conVacios = [];
    $hayFiltros = collect(array_keys($columnas))->contains(fn($c) => filled(request($c)));
@endphp


    <title>Dollys</title>

    {{-- CSS --}}
    <head>
        <link rel="stylesheet" href="{{ asset('archivos/tables/table.css') }}">
        <link rel="stylesheet" href="{{ asset('archivos/tables/alerts.css') }}">
    </head>

    {{-- MENSAJE ÉXITO --}}
    @if(session('mensaje'))
        <div class="mensaje-alert success">
            {{ session('mensaje') }}
        </div>
    @endif

    {{-- MENSAJE ERROR PERSONALIZADO --}}
    @if(session('mensaje de error'))
        <div class="mensaje-alert danger">
            {{ session('mensaje de error') }}
        </div>
    @endif

    {{-- ERRORES DE VALIDACIÓN --}}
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
        <div class="card card-outline card-primary">

            {{-- HEADER --}}
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between w-100 dollys-barra">
                    <h3 class="card-title mb-0">Inventario de Dollys</h3>

                    <div class="d-flex align-items-center dollys-acciones">
                        <small class="text-muted mr-3">{{ $dollys->total() }} dollys</small>

                        @if($hayFiltros)
                            <a href="{{ route('dollys') }}" class="btn btn-outline-secondary btn-sm mr-2">
                                <i class="fas fa-filter"></i> Limpiar filtros
                            </a>
                        @endif

                        <a href="{{ route('dollys.exportar', request()->except('page')) }}" class="btn btn-success btn-sm mr-2">
                            <i class="fas fa-file-excel"></i> Exportar a Excel
                        </a>

                        @can('Crear Dollys')
                            <a href="{{ route('dollys.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> &nbsp &nbspREGISTRAR DOLLY  &nbsp
                            </a>
                        @endcan
                    </div>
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

                        #tabla-scroll thead th {
                            position: sticky;
                            top: 0;
                            z-index: 3;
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

                    {{-- Los filtros de cada columna se envían con este formulario --}}
                    <form id="form-filtros" method="GET" action="{{ route('dollys') }}"></form>

                    {{-- TABLA --}}
                    <table class="table table-striped tabla-ajustada" cellspacing="0">
                        <thead class="table-dark">
                            <tr>
                                @foreach($columnas as $columna => $titulo)
                                    @php
                                        $seleccion = array_map('strval', (array) request($columna, []));
                                    @endphp
                                    <th>
                                        {{ $titulo }}
                                        <button type="button"
                                                class="btn filtro-btn {{ $seleccion ? 'btn-warning' : 'btn-secondary' }}"
                                                title="Filtrar {{ $titulo }}">
                                            <i class="fas fa-filter"></i>
                                        </button>

                                        <div class="filtro-menu" hidden>
                                            <input type="text" class="form-control form-control-sm filtro-buscar" placeholder="Buscar...">

                                            <div class="filtro-lista">
                                                <label><input type="checkbox" class="filtro-todos"> <strong>(Seleccionar todo)</strong></label>

                                                @if(in_array($columna, $conVacios))
                                                    <label>
                                                        <input type="checkbox" form="form-filtros" name="{{ $columna }}[]"
                                                               value="{{ \App\Models\Chassis::VACIO }}"
                                                               {{ in_array(\App\Models\Chassis::VACIO, $seleccion, true) ? 'checked' : '' }}>
                                                        (Vacías)
                                                    </label>
                                                @endif

                                                @foreach($opciones[$columna] as $valor)
                                                    <label>
                                                        <input type="checkbox" form="form-filtros" name="{{ $columna }}[]"
                                                               value="{{ $valor }}"
                                                               {{ in_array((string) $valor, $seleccion, true) ? 'checked' : '' }}>
                                                        {{ $valor }}
                                                    </label>
                                                @endforeach
                                            </div>

                                            <div class="d-flex justify-content-between">
                                                <button type="button" class="btn btn-sm btn-outline-secondary filtro-limpiar">Limpiar</button>
                                                <button type="submit" form="form-filtros" class="btn btn-sm btn-primary">Aplicar</button>
                                            </div>
                                        </div>
                                    </th>
                                @endforeach
                                <th>Opciones</th>
                            </tr>
                        </thead>

                        <tbody>

                            {{-- DATOS --}}
                            @foreach($dollys as $item)
                                <tr>
                                    <td>{{ $item->chass_numero }}</td>
                                    <td>{{ $item->chass_ejes }}</td>
                                    <td>{{ $item->chass_estado }}</td>

                                    <td style="display: flex; align-items: center;">
                                        &nbsp;&nbsp;&nbsp;

                                        {{-- EDITAR --}}
                                        @can('Editar Dollys')
                                            <a href="{{ route('dollys.editar', $item->chass_id) }}"
                                               data-toggle="tooltip"
                                               title="Editar registro"
                                               style="margin: 0 8px;">
                                                <i class="far fa-edit text-primary"></i>
                                            </a>
                                        @endcan

                                        &nbsp;&nbsp;

                                        {{-- ELIMINAR --}}
                                        @can('Eliminar Dollys')
                                            <form action="{{ route('dollys.destroy', $item->chass_id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('¿Está seguro de eliminar este dolly?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" data-toggle="tooltip" title="Eliminar registro"
                                                        class="btn btn-link p-0" style="margin: 0 8px;">
                                                    <i class="far fa-trash-alt text-danger"></i>
                                                </button>
                                            </form>
                                        @endcan

                                    </td>
                                </tr>
                            @endforeach

                        </tbody>

                    </table>

                </div>
            </div>
            <div id="paginacion" class="d-flex justify-content-center mt-2">
                <nav>
                    {{ $dollys->links('pagination::bootstrap-4') }}
                </nav>
            </div>
            {{-- JS --}}
            <script src="{{ asset('archivos/tables/table.js') }}"></script>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const menus = document.querySelectorAll('.filtro-menu');

                    function cerrarMenus() {
                        menus.forEach(m => m.hidden = true);
                    }

                    document.querySelectorAll('.filtro-btn').forEach(boton => {
                        const menu = boton.parentElement.querySelector('.filtro-menu');

                        boton.addEventListener('click', function (e) {
                            e.stopPropagation();
                            const abierto = !menu.hidden;
                            cerrarMenus();
                            if (abierto) return;

                            // Posición fija bajo el botón para que no la recorte el scroll de la tabla
                            const caja = boton.getBoundingClientRect();
                            menu.style.top = caja.bottom + 4 + 'px';
                            menu.style.left = Math.min(caja.left, window.innerWidth - 240) + 'px';
                            menu.hidden = false;
                            ignorarHasta = Date.now() + 800;
                            menu.querySelector('.filtro-buscar').focus();
                        });

                        menu.addEventListener('click', e => e.stopPropagation());

                        const opciones = () => Array.from(menu.querySelectorAll('input[name$="[]"]'));

                        menu.querySelector('.filtro-buscar').addEventListener('input', function () {
                            const texto = this.value.toLowerCase();
                            opciones().forEach(op => {
                                op.closest('label').style.display =
                                    op.closest('label').textContent.toLowerCase().includes(texto) ? '' : 'none';
                            });
                        });

                        menu.querySelector('.filtro-todos').addEventListener('change', function () {
                            opciones().forEach(op => {
                                if (op.closest('label').style.display !== 'none') op.checked = this.checked;
                            });
                        });

                        menu.querySelector('.filtro-limpiar').addEventListener('click', function () {
                            opciones().forEach(op => op.checked = false);
                            document.getElementById('form-filtros').submit();
                        });
                    });

                    document.addEventListener('click', cerrarMenus);

                    // En móvil, el teclado virtual cambia solo el alto de la ventana (resize) y el
                    // navegador desplaza la tabla para mostrar el campo: no deben cerrar el menú.
                    let anchoVentana = window.innerWidth;
                    let ignorarHasta = 0;

                    function escribiendoEnFiltro() {
                        return !!document.activeElement && !!document.activeElement.closest('.filtro-menu');
                    }

                    // Ajusta la altura de la tabla al espacio libre, dejando visible la paginación
                    const contenedor = document.getElementById('tabla-scroll');
                    const paginacion = document.getElementById('paginacion');

                    function ajustarAltura() {
                        const arriba = contenedor.getBoundingClientRect().top;
                        const abajo = paginacion.offsetHeight + 60;
                        contenedor.style.maxHeight = Math.max(250, window.innerHeight - arriba - abajo) + 'px';
                    }

                    ajustarAltura();

                    window.addEventListener('resize', function () {
                        if (window.innerWidth === anchoVentana && escribiendoEnFiltro()) {
                            ignorarHasta = Date.now() + 800;
                            return;
                        }
                        anchoVentana = window.innerWidth;
                        cerrarMenus();
                        ajustarAltura();
                    });

                    contenedor.addEventListener('scroll', function () {
                        if (Date.now() < ignorarHasta || escribiendoEnFiltro()) return;
                        cerrarMenus();
                    });
                });
            </script>

        </div>
    </div>

@endsection

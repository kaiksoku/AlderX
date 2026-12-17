@extends('layouts.app')

@section('content')

<head>
    <link rel="stylesheet" href="{{ asset('archivos/despacho/formdespacho.css') }}">
    <link rel="stylesheet" href="{{ asset('archivos/tables/alerts.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
</head>

<style>
    /* Solo cambia el color del radio de Bueno a verde */
    input[type="radio"][value="bueno"] {
        accent-color: #28a745;
    }
    #firmaCanvas {
        display: block;
        width: 100%;
        height: auto;
        background: #fff;
        border: 1px solid #bbb;
        touch-action: none;
    }
    #firmaVistaPrevia {
        max-width: 180px;
        max-height: 60px;
        border: 1px solid #ddd;
        background: #fff;
    }
</style>

{{-- ================= ALERTAS DE MENSAJES ================= --}}
@if(session('mensaje'))
    <div class="mensaje-alert success">
        {{ session('mensaje') }}
    </div>
@endif

@if(session('error'))
    <div class="mensaje-alert danger">
        <ul>
            <li>{{ session('error') }}</li>
        </ul>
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

    {{-- ================= HEADER ================= --}}
    <div class="card-header text-center">
        <h4>REGISTRO DE SALIDA DE EQUIPO | PUERTO BARRIOS</h4>
    </div>

    <form method="POST" action="{{ route('salidas.store') }}">
        @csrf

        <div class="card-body">

            {{-- ================= DATOS GENERALES ================= --}}
            <div class="form-section">
                <h6>Datos Generales</h6>
                <div class="row">
                    <div class="col-md-3 text-left">
                        <label>Recinto</label>
                        <input
                            type="text"
                            class="form-control"
                            name="mov_recinto"
                            value="{{ auth()->user()->Nombre_Recinto->reci_nombre ?? '' }}"
                            readonly
                        >
                    </div>
                    <div class="col-md-3 text-left">
                        <label>Boleta / EIR</label>
                        <input 
                            type="text" 
                            class="form-control" 
                            name="mov_boleta" 
                            id="mov_boleta"
                            readonly
                            placeholder="Se genera automáticamente"
                        >
                    </div>
                    <div class="col-md-3 text-left">
                        <label>Fecha</label>
                        <input type="date" class="form-control" name="mov_fecha" value="{{ old('mov_fecha', now()->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3 text-left">
                        <label>Hora</label>
                        <input 
                        type="text" 
                        id="hora" 
                        name="mov_hora" 
                        class="form-control" 
                        placeholder="HH:mm (24h)" 
                        maxlength="5"
                        value="{{ old('mov_hora') }}"
                    />
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-md-4">
                        <label>Cabezal</label><small id="cabezal-feedback" style="font-size:10px;"></small>
                        <input class="form-control"
                                id="cabezal"
                                name="mov_cabezal"
                                required
                                maxlength="8"
                                autocomplete="off"
                                pattern="(AGREGADO|CA[0-9]{4})"
                                title="Ingrese el cabezal como CA0093 o la palabra AGREGADO"
                                placeholder="CA0093 o AGREGADO"
                                value="{{ old('mov_cabezal') }}"
                                style="text-transform: uppercase;" />
                    </div>
                    <div class="col-md-4">
                        <label>Placa Cabezal</label><small id="placa-cabezal-feedback" style="font-size:10px;"></small>
                        <input 
                            id="placa_cabezal"
                            name="mov_placa_cabezal"
                            class="form-control"
                            maxlength="8"
                            pattern="C-[0-9]{3}[A-Z]{3}"
                            placeholder="C-123ABC"
                            style="text-transform: uppercase;"
                            value="{{ old('mov_placa_cabezal') }}"
                            required
                        />
                    </div>
                    <div class="col-md-4">
                        <label>Kilometraje</label>
                        <input
                            type="number"
                            class="form-control"
                            name="mov_kilometraje"
                            min="0"
                            step="1"
                            placeholder="0"
                        >
                    </div>
                </div>
            </div>
            {{-- ================= BLOQUE PRINCIPAL ================= --}}
            <div class="row">

                {{-- ===== COLUMNA IZQUIERDA ===== --}}
                <div class="col-md-3">
                    <div class="form-section">
                        <h6>Contenedor</h6>
                        <label>Contenedor</label>
                        <input id="contenedor" class="form-control"
                            name="mov_contenedor"
                            pattern="[A-Za-z]{4}[0-9]{7}"
                            title="4 letras y 7 números"
                            value="{{ old('mov_contenedor') }}" />

                        <div class="row">
                            <div class="col-md-6">
                                <label>Previaje</label>
                                <input id="previaje" class="form-control" name="mov_pv_contenedor" value="{{ old('mov_pv_contenedor') }}" required />
                            </div>
                            <div class="col-md-6">
                                <label>Fecha PV</label>
                                <input id="fecha_pv" type="date" class="form-control" name="mov_pv_contenedor_fecha" value="{{ old('mov_pv_contenedor_fecha', now()->format('Y-m-d')) }}" required />
                            </div>
                        </div>

                        <label>Naviera</label>
                        <input id="naviera" class="form-control" name="mov_naviera" value="{{ old('mov_naviera') }}" required />

                        <div class="row">
                            <div class="col-md-6">
                                <label>Setpoint</label>
                                <input id="setpoint" class="form-control" name="mov_setpoint" value="{{ old('mov_setpoint') }}" required />
                            </div>
                            <div class="col-md-6">
                                <label>Damper</label>
                                <input id="damper" class="form-control" name="mov_damper" value="{{ old('mov_damper') }}" required />
                            </div>
                        </div>

                        <label>Marchamo</label>
                        <input id="sello_plastico" class="form-control" name="mov_sello_contenedor" value="{{ old('mov_sello_contenedor') }}" required />

                    </div>
                        <br>
                    <div class="form-section">
                        <h6>Comercial</h6>
                        <label>Contenido</label><input class="form-control" name="mov_contenido" value="{{ old('mov_contenido') }}" required />
                        <label>Cliente</label><input class="form-control" name="mov_cliente" value="{{ old('mov_cliente') }}" maxlength="100" pattern="[^,]*" title="El cliente no puede contener comas" required />
                        <label>Destino / Procedencia</label><input class="form-control" name="mov_destino" value="{{ old('mov_destino') }}" maxlength="150" required />
                        <label>Conductor</label><input class="form-control" name="mov_conductor" value="{{ old('mov_conductor') }}" required />
                    </div>
                </div>
                <div class="col-md-1">
                </div>

                {{-- ===== COLUMNA CENTRAL ===== --}}
                <div class="col-md-4">

                    <div class="form-section">
                        <h6>Equipo de arrastre</h6>
                        <label>Equipo de arrastre</label><small id="chassis-feedback" style="font-size:10px;"></small>
                            <input
                                type="text"
                                id="chass_numero"
                                class="form-control"
                                maxlength="6"
                                pattern="(CH|PL|DL|FU|PI)[0-9]{4}"
                                title="Ingrese el equipo con su prefijo y 4 dígitos: CH1001, PL0170, DL0021, FU0208 o PI0208"
                                placeholder="Ej: CH1001"
                                autocomplete="off"
                                required />
                            <input type="text" class="form-control" name="mov_chassis" id="mov_chassis_id" hidden />
                            
                        <div class="row">
                            <div class="col-6">
                                <label>Placa Chassis</label><input type="text" id="placa" name="mov_chass_placa" class="form-control" readonly />
                            </div>
                            <div class="col-6">
                                <label>Tipo de Chassis</label><input type="text" id="tipo_chassis" class="form-control" readonly />
                            </div>
                        </div>
                        <label>PV Chassis</label><input class="form-control" name="mov_pv_chassis" value="{{ old('mov_pv_chassis') }}" required />
                        <label>Fecha PV</label><input type="date" class="form-control" name="mov_fecha_pv_chassis" value="{{ old('mov_fecha_pv_chassis', now()->format('Y-m-d')) }}" required />
                        <label>Hubodómetro</label><input class="form-control" type="number" name="mov_hubodometro" value="{{ old('mov_hubodometro') }}" required />
                    </div>
                    <br>
                    <div class="form-section">
                        <h6>Interchange</h6>
                        @include('Operaciones._campo-condicionista')
                        <label>Digitador</label><input class="form-control" type="hidden" name="mov_digitador" value="{{ auth()->user()->id }}" readonly><input class="form-control" value="{{ auth()->user()->name ?? '' }}" readonly disabled>
                        <label>Movimiento</label><input value="Salida" class="form-control" name="mov_movimiento" readonly />
                        <div class="d-flex flex-wrap justify-content-center mt-3">
                                    <button type="button" 
                                        class="info-adicional-btn m-1"
                                        data-toggle="modal" 
                                        data-target="#llantasModal">
                                        Información Adicional <i class="fas fa-plus"></i>
                                    </button>
                                    <button type="button" class="info-adicional-btn m-1" data-toggle="modal" data-target="#firmaModal">
                                        Agregar firma <i class="fas fa-pen"></i>
                                    </button>
                        </div>
                        <div class="text-center mt-2">
                            <input type="hidden" name="firma_piloto" id="firmaPiloto" value="{{ old('firma_piloto') }}">
                            <img id="firmaVistaPrevia" alt="Firma del piloto" hidden>
                            <div id="firmaError" class="text-danger" role="alert"></div>
                        </div>
                    </div>
<!-- Modal firma del piloto -->
<div class="modal fade" id="firmaModal" tabindex="-1" role="dialog" aria-labelledby="firmaModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="firmaModalLabel">Firma del piloto</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Dibuje la firma en el espacio blanco.</p>
                <canvas id="firmaCanvas" width="900" height="300" aria-label="Espacio para la firma del piloto"></canvas>
                <div id="firmaModalError" class="text-danger mt-2" role="alert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="firmaReiniciar">Reiniciar</button>
                <button type="button" class="btn btn-success" id="firmaAceptar">Aceptar</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal Inspecciones extras -->
<div class="modal fade" id="llantasModal" tabindex="-1" role="dialog" aria-labelledby="llantasModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="llantasModalLabel">Inspecciones</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12"><!--Llantas ocultas -->
                            <div class="form-section">
                                <h6>Llantas</h6>
                                <div class="row">
                                    <div class="col-2">
                                        <label>Llanta 1</label>
                                        <input name="mov_llanta1_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta1_1') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta1_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta1_2') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta1_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta1_3') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 2</label>
                                        <input name="mov_llanta2_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta2_1') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta2_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta2_2') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta2_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta2_3') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 3</label>
                                        <input name="mov_llanta3_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta3_1') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta3_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta3_2') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta3_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta3_3') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 4</label>
                                        <input name="mov_llanta4_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta4_1') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta4_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta4_2') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta4_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta4_3') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 5</label>
                                        <input name="mov_llanta5_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta5_1') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta5_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta5_2') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta5_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta5_3') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 6</label>
                                        <input name="mov_llanta6_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta6_1') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta6_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta6_2') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta6_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta6_3') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 7</label>
                                        <input name="mov_llanta7_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta7_1') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta7_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta7_2') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta7_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta7_3') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 8</label>
                                        <input name="mov_llanta8_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta8_1') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta8_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta8_2') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta8_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta8_3') }}" required />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 9</label>
                                        <input name="mov_llanta9_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta9_1') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta9_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta9_2') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta9_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta9_3') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 10</label>
                                        <input name="mov_llanta10_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta10_1') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta10_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta10_2') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta10_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta10_3') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 11</label>
                                        <input name="mov_llanta11_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta11_1') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta11_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta11_2') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta11_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta11_3') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label>Llanta 12</label>
                                        <input name="mov_llanta12_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old('mov_llanta12_1') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta12_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old('mov_llanta12_2') }}" />
                                    </div>
                                    <div class="col-2">
                                        <label></label>
                                        <input name="mov_llanta12_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old('mov_llanta12_3') }}" />
                                    </div>
                                </div>
                            </div>

                            {{-- ================= INSPECCIONES ================= --}}
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-section">
                                        <h6>Revisión Chassis</h6>
                                        <table class="table table-bordered text-center">
                                            <thead>
                                                <tr>
                                                    <th>Sistema</th>
                                                    <th class="text-success">Bueno</th>
                                                    <th class="text-danger">Malo</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $chassisItems = ['Suspension','Guardafangos','Patas','Luces','Seguridad','Estructura General'];
                                                @endphp

                                                @foreach($chassisItems as $item)
                                                <tr>
                                                    <td>{{ $item }}</td>
                                                    <td>
                                                        <input type="radio" name="mov_ch_{{ strtolower(str_replace(' ', '_', $item)) }}" value="bueno" required style="accent-color:#28a745;">
                                                    </td>
                                                    <td>
                                                        <input type="radio" name="mov_ch_{{ strtolower(str_replace(' ', '_', $item)) }}" value="malo">
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-section">
                                        <h6>Revisión Genset</h6>
                                        <table id="revision_genset" class="table table-bordered text-center">
                                            <thead>
                                                <tr>
                                                    <th>Sistema</th>
                                                    <th class="text-success">Bueno</th>
                                                    <th class="text-danger">Malo</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $gensetItems = ['Puertas','Tapon','Argolla','Blindajes','Estructura General'];
                                                @endphp

                                                @foreach($gensetItems as $item)
                                                <tr>
                                                    <td>{{ $item }}</td>
                                                    <td>
                                                        <input type="radio" name="mov_gs_{{ strtolower(str_replace(' ', '_', $item)) }}" value="bueno" required style="accent-color:#28a745;">
                                                    </td>
                                                    <td>
                                                        <input type="radio" name="mov_gs_{{ strtolower(str_replace(' ', '_', $item)) }}" value="malo">
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal Inspecciones extras -->
                </div>
                <div class="col-md-1">
                </div>

                {{-- ===== COLUMNA DERECHA ===== --}}
                <div class="col-md-3">

                    <div style="margin-bottom: 15px; display: flex; gap: 10px; align-items: center;">
                        <div>
                            <input type="checkbox" id="toggle_genset_2" name="toggle_genset_2" value="1" {{ old('toggle_genset_2') ? 'checked' : '' }}>
                            <label for="toggle_genset_2" style="margin-left: 5px; display: inline;">Agregar segundo Genset/Motor</label>
                        </div>
                        <input type="checkbox" id="sin_motor" name="sin_motor" value="1" {{ old('sin_motor') ? 'checked' : '' }}>
                        <label for="sin_motor" style="margin-left: 5px; display: inline;">Despacho sin motor</label>
                    </div>

                    {{-- ===== CONTENEDOR FLEX PARA GENSETS ===== --}}
                    <div id="genset_container" style="display: flex; gap: 10px; align-items: flex-start;">
                        
                        <div class="form-section" id="genset_1_section" style="flex: 1;">
                            <h6>Genset / Motor</h6>
                            <label>Genset</label>
                            <small id="genset-feedback" style="font-size:10px;"></small>
                            <input
                                type="text"
                                id="gen_numero"
                                class="form-control"
                                maxlength="6"
                                pattern="GS[0-9]{4}"
                                title="Ingrese el genset con su prefijo y 4 dígitos: GS5362"
                                placeholder="Ej: GS5362"
                                autocomplete="off"
                                required />
                            <input type="text" class="form-control" name="gen_numero_1" id="gen_id_1" hidden />
                            <div class="row">
                                <div class="col-6">
                                    <label>PV Genset</label>
                                    <input class="form-control" name="gen_pv" value="{{ old('gen_pv') }}" required />
                                </div>
                                <div class="col-6">
                                    <label>Fecha PV</label>
                                    <input type="date" class="form-control" name="gen_fecha_pv" value="{{ old('gen_fecha_pv', now()->format('Y-m-d')) }}" required />
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6">
                                    <label>Horómetro Salida</label>
                                    <input class="form-control" name="gen_horometro_salida" value="{{ old('gen_horometro_salida') }}" required />
                                </div>
                                <div class="col-6">
                                    <label>Horómetro Ingreso</label>
                                    <input class="form-control" name="gen_horometro_ingreso" value="{{ old('gen_horometro_ingreso') }}" required />
                                </div>
                            </div>
                        </div>

                        {{-- ===== SEGUNDO GENSET (OCULTO POR DEFECTO) ===== --}}
                        <div class="form-section" id="genset_2_section" style="display: none; flex: 1;">
                            <h6>Genset / Motor 2</h6>
                            <label>Genset</label>
                            <small id="genset-feedback-2" style="font-size:10px;"></small>
                            <input
                                type="text"
                                id="gen_numero_2"
                                class="form-control"
                                maxlength="6"
                                pattern="GS[0-9]{4}"
                                title="Ingrese el genset con su prefijo y 4 dígitos: GS5362"
                                placeholder="Ej: GS5362"
                                autocomplete="off" />
                            <input type="text" class="form-control" name="gen_numero_2" id="gen_id_2" hidden />
                            <div class="row">
                                <div class="col-6">
                                    <label>PV Genset</label>
                                    <input class="form-control" name="gen_pv_2" value="{{ old('gen_pv_2') }}" />
                                </div>
                                <div class="col-6">
                                    <label>Fecha PV</label>
                                    <input type="date" class="form-control" name="gen_fecha_pv_2" value="{{ old('gen_fecha_pv_2', now()->format('Y-m-d')) }}" />
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6">
                                    <label>Horómetro Salida</label>
                                    <input class="form-control" name="gen_horometro_salida_2" value="{{ old('gen_horometro_salida_2') }}" />
                                </div>
                                <div class="col-6">
                                    <label>Horómetro Ingreso</label>
                                    <input class="form-control" name="gen_horometro_ingreso_2" value="{{ old('gen_horometro_ingreso_2') }}" />
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- ===== CONTENEDOR FLEX PARA COMBUSTIBLE ===== --}}
                    <div id="combustible_container" style="display: flex; gap: 10px; align-items: flex-start;">
                        
                        <div class="form-section" id="combustible_1_section" style="flex: 1;">
                            <h6>Combustible</h6>
                            <label>Galones Salida</label><input class="form-control" name="mov_comb_galones_salida" value="{{ old('mov_comb_galones_salida') }}" required />
                            <div class="row">
                                <div class="col-6">
                                    <label>Abastecimiento</label>
                                    <input class="form-control" name="mov_comb_carga" data-opcional value="{{ old('mov_comb_carga') }}" />
                                </div>
                                <div class="col-6">
                                    <label>Nivel Ingreso</label>
                                    <input class="form-control" name="mov_comb_nivel_ingreso" value="{{ old('mov_comb_nivel_ingreso') }}" required />
                                </div>
                            </div>
                            <h6>Marchamos de tanque</h6>
                            <div class="row">
                                <div class="col-6">
                                    <label>Tanque</label><input class="form-control" name="mov_comb_tanque" value="{{ old('mov_comb_tanque') }}" required />
                                </div>
                                <div class="col-6">
                                    <label>Puerta</label><input class="form-control" name="mov_comb_puerta" value="{{ old('mov_comb_puerta') }}" required />
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6">
                                    <label>Panel 1</label><input class="form-control" name="mov_comb_panel_1" value="{{ old('mov_comb_panel_1') }}" required />
                                </div>
                                <div class="col-6">
                                    <label>Panel 2</label><input class="form-control" name="mov_comb_panel_2" value="{{ old('mov_comb_panel_2') }}" required />
                                </div>
                            </div>
                        </div>

                        {{-- ===== SEGUNDO COMBUSTIBLE (OCULTO POR DEFECTO) ===== --}}
                        <div class="form-section" id="combustible_2_section" style="display: none; flex: 1;">
                            <h6>Combustible 2</h6>
                            <label>Galones Salida</label><input class="form-control" name="mov_comb_galones_salida_2" value="{{ old('mov_comb_galones_salida_2') }}" />
                            <div class="row">
                                <div class="col-6">
                                    <label>Abastecimiento</label>
                                    <input class="form-control" name="mov_comb_carga_2" data-opcional value="{{ old('mov_comb_carga_2') }}" />
                                </div>
                                <div class="col-6">
                                    <label>Nivel Ingreso</label>
                                    <input class="form-control" name="mov_comb_nivel_ingreso_2" value="{{ old('mov_comb_nivel_ingreso_2') }}" />
                                </div>
                            </div>
                            <h6>Marchamos de tanque</h6>
                            <div class="row">
                                <div class="col-6">
                                    <label>Tanque</label><input class="form-control" name="mov_comb_tanque_2" value="{{ old('mov_comb_tanque_2') }}" />
                                </div>
                                <div class="col-6">
                                    <label>Puerta</label><input class="form-control" name="mov_comb_puerta_2" value="{{ old('mov_comb_puerta_2') }}" />
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6">
                                    <label>Panel 1</label><input class="form-control" name="mov_comb_panel_1_2" value="{{ old('mov_comb_panel_1_2') }}" />
                                </div>
                                <div class="col-6">
                                    <label>Panel 2</label><input class="form-control" name="mov_comb_panel_2_2" value="{{ old('mov_comb_panel_2_2') }}" />
                                </div>
                            </div>
                        </div>

                    </div>


                </div>

            </div>
            {{-- ================= OBSERVACIONES ================= --}}
            <div class="form-section">
                <h6>Observaciones</h6>
                <textarea class="form-control" name="mov_observaciones" required>{{ old('mov_observaciones') }}</textarea>
            </div>

        </div>

        {{-- ================= FOOTER ================= --}}
        <div class="card-footer text-center">
            <button
                id="btn-guardar"
                type="submit"
                class="btn btn-success"
                style="background-color:#1f7734ff; border-color:#1f7734ff;">
                GUARDAR
            </button>

            <button type="button" class="btn btn-danger ml-3" onclick="window.history.back()">CANCELAR</button>
        </div>

    </form>

<script src="{{ asset('archivos/despacho/formdespacho.js') }}" defer></script>
<script src="{{ asset('archivos/despacho/firma-salida.js') }}" defer></script>
<style>
input, textarea {
    text-transform: uppercase !important;
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Forzar mayúsculas en todos los campos input y textarea
    document.querySelectorAll('input, textarea').forEach(function(input) {
        input.addEventListener('input', function() {
            if (this.type !== 'password' && this.type !== 'hidden') {
                this.value = this.value.toUpperCase();
            }
        });
    });

    // Configurar hora
    const inputHora = document.getElementById('hora');
    if (inputHora) {
        inputHora.addEventListener('input', () => {
            let valor = inputHora.value.replace(/\D/g, '');
            if (valor.length >= 3) {
                valor = valor.substring(0,2) + ':' + valor.substring(2,4);
            }
            inputHora.value = valor;
        });
    }
});

/**
 * Obtiene el último ingreso del chassis y pre-llena los campos del formulario
 */
function obtenerUltimoIngresoChassis(chassis_numero, sigueActual) {
    return fetch(`{{ route('obtener-ultimo-ingreso-chassis') }}?chass_numero=${encodeURIComponent(chassis_numero)}`)
        .then(response => response.json())
        .then(data => {
            if (!sigueActual()) return false;

            if (data.status === 'valido') {
                // Pre-llenar PV Chassis
                if (data.pv_chassis) {
                    document.querySelector('input[name="mov_pv_chassis"]').value = data.pv_chassis;
                }

                // Pre-llenar Hubodómetro
                if (data.hubodometro) {
                    document.querySelector('input[name="mov_hubodometro"]').value = data.hubodometro;
                }

                // Pre-llenar llantas según la cantidad detectada
                if (data.llantas && Object.keys(data.llantas).length > 0) {
                    // Limpiar primero todos los campos de llantas
                    for (let i = 1; i <= 12; i++) {
                        document.querySelector(`input[name="mov_llanta${i}_1"]`).value = '';
                        document.querySelector(`input[name="mov_llanta${i}_2"]`).value = '';
                        document.querySelector(`input[name="mov_llanta${i}_3"]`).value = '';
                    }

                    // Llenar solo las llantas que existen en el último ingreso
                    for (let i = 1; i <= data.cantidad_llantas; i++) {
                        if (data.llantas[i]) {
                            document.querySelector(`input[name="mov_llanta${i}_1"]`).value = data.llantas[i].quemado || '';
                            document.querySelector(`input[name="mov_llanta${i}_2"]`).value = data.llantas[i].profundidad || '';
                            document.querySelector(`input[name="mov_llanta${i}_3"]`).value = data.llantas[i].marca || '';
                        }
                    }

                    // Mostrar mensaje informativo
                    mostrarMensajeExito(`Se cargaron datos del último ingreso (${data.cantidad_llantas} llantas). Verifica que coincidan con el estado actual.`);
                }
            } else if (data.status === 'no_es_ingreso' || data.status === 'ingreso_otro_recinto' || data.status === 'sin_movimientos') {
                if (data.status === 'sin_movimientos') {
                    mostrarMensajeExito('El chassis no tiene movimientos. Puede registrar su primera salida.');
                } else {
                    mostrarMensajeError(data.mensaje);
                }
                // Limpiar campos de llantas
                for (let i = 1; i <= 12; i++) {
                    document.querySelector(`input[name="mov_llanta${i}_1"]`).value = '';
                    document.querySelector(`input[name="mov_llanta${i}_2"]`).value = '';
                    document.querySelector(`input[name="mov_llanta${i}_3"]`).value = '';
                }
                document.querySelector('input[name="mov_pv_chassis"]').value = '';
                document.querySelector('input[name="mov_hubodometro"]').value = '';
            }

            return data.status === 'valido' || data.status === 'sin_movimientos';
        })
        .catch(error => {
            console.error('Error:', error);
            if (sigueActual()) {
                mostrarMensajeError('Error al buscar el último ingreso del chassis');
            }
            return null;
        });
}

/**
 * Mostrar mensaje de éxito
 */
function mostrarMensajeExito(mensaje) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'mensaje-alert success';
    alertDiv.innerHTML = mensaje;
    
    const container = document.querySelector('.card-header');
    if (container) {
        container.parentNode.insertBefore(alertDiv, container.nextSibling);
        setTimeout(() => alertDiv.remove(), 5000);
    }
}

/**
 * Mostrar mensaje de error
 */
function mostrarMensajeError(mensaje) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'mensaje-alert danger';
    alertDiv.innerHTML = `<ul><li>${mensaje}</li></ul>`;
    
    const container = document.querySelector('.card-header');
    if (container) {
        container.parentNode.insertBefore(alertDiv, container.nextSibling);
        setTimeout(() => alertDiv.remove(), 7000);
    }
}
</script>

</div>
</div>


@endsection

@extends('layouts.app')

@section('content')

<head>
    <link rel="stylesheet" href="{{ asset('archivos/Despacho/formdespacho.css') }}">
    <link rel="stylesheet" href="{{ asset('archivos/tables/alerts.css') }}">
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
    input, textarea {
        text-transform: uppercase !important;
    }
    /* Todo el formulario menos la boleta queda bloqueado hasta validar la boleta */
    fieldset.bloqueo-boleta {
        border: 0;
        margin: 0;
        padding: 0;
        min-width: 0;
    }
    fieldset.bloqueo-boleta[disabled] {
        opacity: .6;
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
<div class="card card-outline card-warning">

    {{-- ================= HEADER ================= --}}
    <div class="card-header text-center">
        <h4>REGISTRO DE INGRESO DE EQUIPO | PUERTO BARRIOS</h4>
    </div>

    <form id="form-entrada"
          method="POST"
          action="{{ route('entradas.store') }}"
          data-url-buscar="{{ route('entradas.buscar-salida') }}"
          data-url-genset="{{ route('entradas.validar-genset') }}">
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
                        <label>Boleta / EIR</label><small id="boleta-feedback" style="font-size:10px;"></small>
                        <input
                            type="text"
                            class="form-control"
                            name="mov_boleta"
                            id="mov_boleta"
                            maxlength="12"
                            autocomplete="off"
                            placeholder="Ingrese el Número de Boleta"
                            value="{{ old('mov_boleta') }}"
                            required
                        >
                    </div>
                    <div class="col-md-3 text-left">
                        <fieldset class="bloqueo-boleta" disabled>
                            <label>Fecha</label>
                            <input type="date" class="form-control" name="mov_fecha" value="{{ old('mov_fecha', now()->format('Y-m-d')) }}" required>
                        </fieldset>
                    </div>
                    <div class="col-md-3 text-left">
                        <fieldset class="bloqueo-boleta" disabled>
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
                        </fieldset>
                    </div>
                </div>

                <fieldset class="bloqueo-boleta" disabled>
                <div class="row mt-2">
                    <div class="col-md-4">
                        <label>Cabezal</label>
                        <input class="form-control"
                                name="mov_cabezal"
                                required
                                pattern="(\d+|AGREGADO|CA[0-9]{4})"
                                title="Ingrese solo números, el formato CA0093 o la palabra AGREGADO"
                                value="{{ old('mov_cabezal') }}"
                                style="text-transform: uppercase;" />
                    </div>
                    <div class="col-md-4">
                        <label>Placa Cabezal</label>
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
                            value="{{ old('mov_kilometraje') }}"
                        >
                    </div>
                </div>
                </fieldset>
            </div>
            {{-- ================= BLOQUE PRINCIPAL ================= --}}
            <fieldset class="bloqueo-boleta" disabled>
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
                        <h6>Chassis</h6>
                        <label>Chassis</label>
                        <input
                            type="text"
                            id="chass_numero"
                            name="chass_numero"
                            class="form-control"
                            value="{{ old('chass_numero') }}"
                            placeholder="Se carga desde la boleta"
                            readonly />
                        <input type="hidden" name="mov_chassis" id="mov_chassis_id" value="{{ old('mov_chassis') }}" />
                        <input type="hidden" name="chass_ejes" id="chass_ejes" value="{{ old('chass_ejes') }}" />

                        <div class="row">
                            <div class="col-6">
                                <label>Placa Chassis</label><input type="text" id="placa" name="mov_chass_placa" class="form-control" value="{{ old('mov_chass_placa') }}" readonly />
                            </div>
                            <div class="col-6">
                                <label>Tipo de Chassis</label><input type="text" id="tipo_chassis" name="mov_chass_tipo" class="form-control" value="{{ old('mov_chass_tipo') }}" readonly />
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
                        <label>Movimiento</label><input value="Ingreso" class="form-control" name="mov_movimiento" readonly />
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
                        <div class="col-12">
                            <div class="form-section">
                                <h6>Llantas</h6>
                                <div class="row">
                                    {{-- Llantas 1-8 obligatorias; 9-12 solo en chassis de 3 ejes --}}
                                    @for($i = 1; $i <= 12; $i++)
                                        <div class="col-2">
                                            <label>Llanta {{ $i }}</label>
                                            <input name="mov_llanta{{ $i }}_1" class="form-control" type="number" min="0" max="999999" step="1" placeholder="QUEMADOS" value="{{ old("mov_llanta{$i}_1") }}" {{ $i <= 8 ? 'required' : '' }} />
                                        </div>
                                        <div class="col-2">
                                            <label></label>
                                            <input name="mov_llanta{{ $i }}_2" class="form-control" type="number" min="0" max="999999" step="1" placeholder="PROFUNDIDAD" value="{{ old("mov_llanta{$i}_2") }}" {{ $i <= 8 ? 'required' : '' }} />
                                        </div>
                                        <div class="col-2">
                                            <label></label>
                                            <input name="mov_llanta{{ $i }}_3" class="form-control" type="text" style="text-transform: uppercase;" placeholder="MARCA" value="{{ old("mov_llanta{$i}_3") }}" {{ $i <= 8 ? 'required' : '' }} />
                                        </div>
                                    @endfor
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
                                                @foreach(['suspension' => 'Suspensión', 'guardafangos' => 'Guardafangos', 'patas' => 'Patas', 'luces' => 'Luces', 'seguridad' => 'Seguridad', 'estructura_general' => 'Estructura General'] as $clave => $etiqueta)
                                                <tr>
                                                    <td>{{ $etiqueta }}</td>
                                                    <td><input type="radio" name="mov_ch_{{ $clave }}" value="bueno" required {{ old("mov_ch_{$clave}") === 'bueno' ? 'checked' : '' }}></td>
                                                    <td><input type="radio" name="mov_ch_{{ $clave }}" value="malo" {{ old("mov_ch_{$clave}") === 'malo' ? 'checked' : '' }}></td>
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
                                                @foreach(['puertas' => 'Puertas', 'tapon' => 'Tapón', 'argolla' => 'Argolla', 'blindajes' => 'Blindajes', 'estructura_general' => 'Estructura General'] as $clave => $etiqueta)
                                                <tr>
                                                    <td>{{ $etiqueta }}</td>
                                                    <td><input type="radio" name="mov_gs_{{ $clave }}" value="bueno" required {{ old("mov_gs_{$clave}") === 'bueno' ? 'checked' : '' }}></td>
                                                    <td><input type="radio" name="mov_gs_{{ $clave }}" value="malo" {{ old("mov_gs_{$clave}") === 'malo' ? 'checked' : '' }}></td>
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
                        <label for="sin_motor" style="margin-left: 5px; display: inline;">Ingreso sin motor</label>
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
                                name="gen_numero_visible_1"
                                class="form-control"
                                maxlength="6"
                                pattern="GS[0-9]{4}"
                                title="Ingrese el genset con su prefijo y 4 dígitos: GS5362"
                                placeholder="Ej: GS5362"
                                autocomplete="off"
                                value="{{ old('gen_numero_visible_1') }}"
                                required />
                            <input type="hidden" name="gen_numero_1" id="gen_id_1" value="{{ old('gen_numero_1') }}" />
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
                                    <input class="form-control" name="gen_horometro_salida" value="{{ old('gen_horometro_salida') }}" readonly required />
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
                                name="gen_numero_visible_2"
                                class="form-control"
                                maxlength="6"
                                pattern="GS[0-9]{4}"
                                title="Ingrese el genset con su prefijo y 4 dígitos: GS5362"
                                placeholder="Ej: GS5362"
                                autocomplete="off"
                                value="{{ old('gen_numero_visible_2') }}" />
                            <input type="hidden" name="gen_numero_2" id="gen_id_2" value="{{ old('gen_numero_2') }}" />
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
                                    <input class="form-control" name="gen_horometro_salida_2" value="{{ old('gen_horometro_salida_2') }}" readonly />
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
                            <label>Galones Salida</label><input class="form-control" name="mov_comb_galones_salida" value="{{ old('mov_comb_galones_salida') }}" readonly required />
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
                            <label>Galones Salida</label><input class="form-control" name="mov_comb_galones_salida_2" value="{{ old('mov_comb_galones_salida_2') }}" readonly />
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
            </fieldset>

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

<script src="{{ asset('archivos/Despacho/firma-salida.js') }}" defer></script>
<script src="{{ asset('archivos/Entradas/formentrada.js') }}" defer></script>

</div>
</div>

@endsection

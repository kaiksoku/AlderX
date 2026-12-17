@extends('layouts.app')

@section('content')

<style>
    .form-chassis {
        max-width: 900px;
        margin: 20px auto;
        font-size: 14px;
    }

    .form-chassis .form-label {
        font-weight: bold;
    }

    .mensaje-alert {
        margin-bottom: 20px;
    }

    .card-header h3 {
        margin: 0;
    }
</style>

<title>Editar Chassis</title>

<head>
    <link rel="stylesheet" href="{{ asset('archivos/tables/table.css') }}">
    <link rel="stylesheet" href="{{ asset('archivos/tables/alerts.css') }}">
</head>

<div class="container">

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

</div>


    <div class="card card-outline card-warning">
        <div class="card-header">
            <h3 class="card-title">Editar Chassis {{ $chassis->chass_numero }}</h3>
        </div>

        <form action="{{ route('chassis.actualizar', $chassis->chass_id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="card-body">
            <div class="form-chassis">

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="chass_digitos" class="form-label">Número de Chassis</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text font-weight-bold">{{ $chassis->chass_arrastre }}</span>
                            </div>
                            <input
                                type="text"
                                class="form-control"
                                name="chass_digitos"
                                id="chass_digitos"
                                value="{{ old('chass_digitos', substr($chassis->chass_numero, 2)) }}"
                                inputmode="numeric"
                                maxlength="4"
                                pattern="[0-9]{4}"
                                title="Ingrese 4 dígitos (por ejemplo 1001)"
                                autocomplete="off"
                                required
                            >
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="chass_placa" class="form-label">Placa</label>
                        <input
                            type="text"
                            class="form-control"
                            name="chass_placa"
                            id="chass_placa"
                            value="{{ old('chass_placa', $chassis->chass_placa) }}"
                            required
                        >
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="chass_ejes" class="form-label">Ejes</label>
                        <select
                            class="form-control"
                            name="chass_ejes"
                            id="chass_ejes"
                            required
                        >
                            <option value="">Seleccione una opción</option>
                            <option value="2" {{ old('chass_ejes', $chassis->chass_ejes) == 2 ? 'selected' : '' }}>2</option>
                            <option value="3" {{ old('chass_ejes', $chassis->chass_ejes) == 3 ? 'selected' : '' }}>3</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="chass_medida" class="form-label">Medida</label>
                        <select
                            class="form-control"
                            name="chass_medida"
                            id="chass_medida"
                            required
                        >
                            <option value="">Seleccione una opción</option>
                            <option value="20" {{ old('chass_medida', $chassis->chass_medida) == 20 ? 'selected' : '' }}>20</option>
                            <option value="40" {{ old('chass_medida', $chassis->chass_medida) == 40 ? 'selected' : '' }}>40</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="chass_estado" class="form-label">Estado</label>
                        <select
                            class="form-control"
                            name="chass_estado"
                            id="chass_estado"
                            required
                        >
                            @foreach(['Disponible', 'Taller'] as $opcion)
                                <option value="{{ $opcion }}" {{ old('chass_estado', $chassis->chass_estado) == $opcion ? 'selected' : '' }}>{{ $opcion }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="chass_tipo" class="form-label">Tipo</label>
                        <select class="form-control" name="chass_tipo" id="chass_tipo">
                            <option value="">Sin especificar</option>
                            @foreach(['Ganzo', 'Plano', 'Buchaca'] as $opcion)
                                <option value="{{ $opcion }}" {{ old('chass_tipo', $chassis->chass_tipo) == $opcion ? 'selected' : '' }}>{{ $opcion }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="chass_categoria" class="form-label">Categoría</label>
                        <select class="form-control" name="chass_categoria" id="chass_categoria">
                            <option value="">Sin especificar</option>
                            @foreach(['Madre', 'Normal', 'Extensible'] as $opcion)
                                <option value="{{ $opcion }}" {{ old('chass_categoria', $chassis->chass_categoria) == $opcion ? 'selected' : '' }}>{{ $opcion }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

            </div>
            </div>

            <div class="card-footer">
                <div class="row d-flex justify-content-center">
                    <div class="col-lg-4 text-center">
                        <a href="{{ route('chassis') }}" class="btn btn-outline-secondary mr-2">Cancelar</a>
                        <button type="submit" class="btn btn-warning">Actualizar Chassis</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

@endsection

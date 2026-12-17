@extends('layouts.app')

@section('content')

<style>
    .form-genset {
        max-width: 900px;
        margin: 20px auto;
        font-size: 14px;
    }

    .form-genset .form-label {
        font-weight: bold;
    }

    .mensaje-alert {
        margin-bottom: 20px;
    }

    .card-header h3 {
        margin: 0;
    }
</style>

<title>Editar Genset</title>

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
            <h3 class="card-title">Editar Genset {{ $genset->gen_numero }}</h3>
        </div>

        <form action="{{ route('genset.actualizar', $genset->gen_id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="card-body">
            <div class="form-genset">

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="gen_digitos" class="form-label">Número de Genset</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text font-weight-bold">GS</span>
                            </div>
                            <input
                                type="text"
                                class="form-control"
                                name="gen_digitos"
                                id="gen_digitos"
                                value="{{ old('gen_digitos', substr($genset->gen_numero, 2)) }}"
                                inputmode="numeric"
                                maxlength="4"
                                pattern="[0-9]{4}"
                                title="Ingrese 4 dígitos (por ejemplo 5362)"
                                autocomplete="off"
                                required
                            >
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="gen_estado" class="form-label">Estado</label>
                        <select
                            class="form-control"
                            name="gen_estado"
                            id="gen_estado"
                            required
                        >
                            @foreach(['Disponible', 'Taller'] as $opcion)
                                <option value="{{ $opcion }}" {{ strcasecmp(old('gen_estado', $genset->gen_estado), $opcion) === 0 ? 'selected' : '' }}>{{ $opcion }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="gen_pulgada" class="form-label">Pulgadas</label>
                        <select
                            class="form-control"
                            name="gen_pulgada"
                            id="gen_pulgada"
                            required
                        >
                            <option value="">Seleccione una opción</option>
                            @foreach([3, 4, 5, 6] as $opcion)
                                <option value="{{ $opcion }}" {{ old('gen_pulgada', $genset->gen_pulgada) == $opcion ? 'selected' : '' }}>{{ $opcion }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="gen_cuota" class="form-label">Cuota</label>
                        <select
                            class="form-control"
                            name="gen_cuota"
                            id="gen_cuota"
                            required
                        >
                            <option value="">Seleccione una opción</option>
                            @foreach([30, 35, 40, 45, 50, 55, 60, 65, 70] as $opcion)
                                <option value="{{ $opcion }}" {{ old('gen_cuota', $genset->gen_cuota) == $opcion ? 'selected' : '' }}>{{ $opcion }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

            </div>
            </div>

            <div class="card-footer">
                <div class="row d-flex justify-content-center">
                    <div class="col-lg-4 text-center">
                        <a href="{{ route('genset') }}" class="btn btn-outline-secondary mr-2">Cancelar</a>
                        <button type="submit" class="btn btn-warning">Actualizar Genset</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

@endsection

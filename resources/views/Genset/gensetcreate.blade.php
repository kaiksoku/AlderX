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

<title>Registrar Genset</title>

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


    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Registrar Genset</h3>
        </div>

        <form action="{{ route('genset.guardar') }}" method="POST">
            @csrf

            <div class="card-body">
            <div class="form-genset">

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="gen_numero" class="form-label">Número de Genset</label>
                        <input
                            type="number"
                            class="form-control"
                            name="gen_numero"
                            id="gen_numero"
                            value="{{ old('gen_numero') }}"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="gen_estado" class="form-label">Estado</label>
                        <input
                            type="text"
                            class="form-control"
                            name="gen_estado"
                            id="gen_estado"
                            value="{{ old('gen_estado', 'Disponible') }}"
                            readonly
                        >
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
                                <option value="{{ $opcion }}" {{ old('gen_pulgada') == $opcion ? 'selected' : '' }}>{{ $opcion }}</option>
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
                                <option value="{{ $opcion }}" {{ old('gen_cuota') == $opcion ? 'selected' : '' }}>{{ $opcion }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

            </div>
            </div>

            <div class="card-footer">
                <div class="row d-flex justify-content-center">
                    <div class="col-lg-4 text-center">
                        <button type="submit" class="btn btn-primary">Registrar Genset</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

@endsection

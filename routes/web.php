<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\VentasController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\Admin\UsuariosController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\RestaurantesController;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\ConsultasController;
use App\Http\Controllers\EirController;
use App\Http\Controllers\EmpleadosController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\ChassisController;
use App\Http\Controllers\ContenedoresController;
use App\Http\Controllers\DollysController;
use App\Http\Controllers\SalidasController;
use App\Http\Controllers\EntradasController;
use App\Http\Controllers\GensetController;
use App\Http\Controllers\CabezalesController;
use App\Http\Controllers\DepartamentosController;

// Principal---------------------------------------------------------------------------------------------------------------------------------
Route::get('/', function () { return view('welcome'); })->name('welcome');  // Asigna el nombre 'welcome' a la ruta
Auth::routes(['register' => false]);
// Principal---------------------------------------------------------------------------------------------------------------------------------


//Administrador------------------------------------------------------------------------------------------------------------------------------
Route::get('usuarios/create', [RegisterController::class, 'create'])->middleware('auth')->middleware('can:Crear Usuarios')->name('usuarios.create');
Route::get('usuarios', [UsuariosController::class, 'index'])->middleware(['auth', 'can:Ver Usuarios'])->name('usuarios.index');
Route::get('usuarios/{usuario}/edit', [UsuariosController::class, 'edit'])->middleware(['auth', 'can:Editar Usuarios'])->name('usuarios.edit');
Route::put('usuarios/{usuario}', [UsuariosController::class, 'update'])->middleware(['auth', 'can:Editar Usuarios'])->name('usuarios.update');
Route::get('usuarios/{usuario}', [UsuariosController::class, 'show'])->middleware(['auth', 'can:Ver Usuarios'])->name('usuarios.show');
Route::get('usuarios/eliminar/{id}', [UsuariosController::class, 'destroy'])->middleware(['auth', 'can:Eliminar Usuarios'])->name('usuarios.destroy');
Route::post('usuarios/guardar', [RegisterController::class, 'register'])->middleware('auth')->middleware('can:Crear Usuarios')->name('register.guardar');

Route::get('roles', [RolesController::class, 'show'])->middleware(['auth', 'can:Ver Roles'])->name('roles');
Route::get('roles/create', [RolesController::class, 'create'])->middleware(['auth', 'can:Crear Roles'])->name('roles.create');
Route::post('roles/guardar', [RolesController::class, 'store'])->middleware(['auth', 'can:Crear Roles'])->name('roles.guardar');
Route::get('roles/{role}/edit', [RolesController::class, 'edit'])->middleware(['auth', 'can:Editar Roles'])->name('roles.editar');
Route::put('roles/{role}', [RolesController::class, 'update'])->middleware(['auth', 'can:Editar Roles'])->name('roles.actualizar');
Route::get('roles/eliminar/{id}', [RolesController::class, 'destroy'])->middleware(['auth', 'can:Eliminar Roles'])->name('roles.eliminar');


// Inicia Rutas generales---------------------------------------------------------------------------------------------------------------------

// Módulo inicio de sesión
Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::get('home', [HomeController::class, 'index'])->middleware(['auth', 'can:Ver Dashboard'])->name('home');

// Módulo Chassis 
Route::get('chassis', [ChassisController::class, 'show'])->middleware(['auth', 'can:Ver Chassis'])->name('chassis');
Route::get('chassis/exportar', [ChassisController::class, 'exportar'])->middleware(['auth', 'can:Ver Chassis'])->name('chassis.exportar');
Route::get('chassis/create', [ChassisController::class, 'create'])->middleware(['auth', 'can:Crear Chassis'])->name('chassis.create');
Route::post('chassis/guardar', [ChassisController::class, 'store'])->middleware(['auth', 'can:Crear Chassis'])->name('chassis.guardar');
Route::get('chassis/edit/{id}', [ChassisController::class, 'edit'])->middleware(['auth', 'can:Editar Chassis'])->name('chassis.editar');
Route::put('chassis/update/{chassis}', [ChassisController::class, 'update'])->middleware(['auth', 'can:Editar Chassis'])->name('chassis.actualizar');
Route::delete('chassis/destroy/{id}', [ChassisController::class, 'destroy'])->middleware(['auth', 'can:Eliminar Chassis'])->name('chassis.destroy');

// Módulo Contenedores (solo vista por ahora)
Route::get('contenedores', [ContenedoresController::class, 'show'])->middleware(['auth', 'can:Ver Contenedores'])->name('contenedores');

// Módulo Dollys (se guardan en la tabla chassis con prefijo DL)
Route::get('dollys', [DollysController::class, 'show'])->middleware(['auth', 'can:Ver Dollys'])->name('dollys');
Route::get('dollys/exportar', [DollysController::class, 'exportar'])->middleware(['auth', 'can:Ver Dollys'])->name('dollys.exportar');
Route::get('dollys/create', [DollysController::class, 'create'])->middleware(['auth', 'can:Crear Dollys'])->name('dollys.create');
Route::post('dollys/guardar', [DollysController::class, 'store'])->middleware(['auth', 'can:Crear Dollys'])->name('dollys.guardar');
Route::get('dollys/edit/{id}', [DollysController::class, 'edit'])->middleware(['auth', 'can:Editar Dollys'])->name('dollys.editar');
Route::put('dollys/update/{id}', [DollysController::class, 'update'])->middleware(['auth', 'can:Editar Dollys'])->name('dollys.actualizar');
Route::delete('dollys/destroy/{id}', [DollysController::class, 'destroy'])->middleware(['auth', 'can:Eliminar Dollys'])->name('dollys.destroy');

// Módulo Genset
Route::get('genset', [GensetController::class, 'show'])->middleware(['auth', 'can:Ver Genset'])->name('genset');
Route::get('genset/exportar', [GensetController::class, 'exportar'])->middleware(['auth', 'can:Ver Genset'])->name('genset.exportar');
Route::get('genset/create', [GensetController::class, 'create'])->middleware(['auth', 'can:Crear Genset'])->name('genset.create');
Route::post('genset/guardar', [GensetController::class, 'store'])->middleware(['auth', 'can:Crear Genset'])->name('genset.guardar');
Route::get('genset/edit/{id}', [GensetController::class, 'edit'])->middleware(['auth', 'can:Editar Genset'])->name('genset.editar');
Route::put('genset/update/{genset}', [GensetController::class, 'update'])->middleware(['auth', 'can:Editar Genset'])->name('genset.actualizar');
Route::delete('genset/destroy/{id}', [GensetController::class, 'destroy'])->middleware(['auth', 'can:Eliminar Genset'])->name('genset.destroy');

// Módulo Cabezales (crear, editar y eliminar pendientes)
Route::get('cabezales', [CabezalesController::class, 'show'])->middleware(['auth', 'can:Ver Cabezales'])->name('cabezales');
Route::get('cabezales/exportar', [CabezalesController::class, 'exportar'])->middleware(['auth', 'can:Ver Cabezales'])->name('cabezales.exportar');

// Módulo Salidas
Route::get('salidas', [SalidasController::class, 'show'])->middleware(['auth', 'can:Crear Salidas'])->name('salidas');
Route::post('salidas', [SalidasController::class, 'store'])->middleware(['auth', 'can:Crear Salidas'])->name('salidas.store');
Route::get('ajax/validar-chassis', [SalidasController::class, 'validarChassis'])->middleware(['auth', 'can:Crear Salidas'])->name('validarchassis');
Route::get('ajax/validar-cabezal', [SalidasController::class, 'validarCabezal'])->middleware(['auth', 'can:Crear Salidas'])->name('validarcabezal');
Route::get('ajax/validar-placa-agregado', [SalidasController::class, 'validarPlacaAgregado'])->middleware(['auth', 'can:Crear Salidas'])->name('validarplacaagregado');
Route::get('ajax/validar-genset', [SalidasController::class, 'validarGenset'])->middleware(['auth', 'can:Crear Salidas'])->name('validargenset');
Route::get('ajax/obtener-ultimo-ingreso-chassis', [SalidasController::class, 'obtenerUltimoIngresoChassis'])->middleware(['auth', 'can:Crear Salidas'])->name('obtener-ultimo-ingreso-chassis');


// Módulo Entradas
Route::get('entradas', [EntradasController::class, 'show'])->middleware(['auth', 'can:Crear Entradas'])->name('entradas');
Route::post('entradas', [EntradasController::class, 'store'])->middleware(['auth', 'can:Crear Entradas'])->name('entradas.store');
Route::get('ajax/entradas/buscar-salida', [EntradasController::class, 'buscarSalida'])->middleware(['auth', 'can:Crear Entradas'])->name('entradas.buscar-salida');
Route::get('ajax/entradas/validar-genset', [EntradasController::class, 'validarGenset'])->middleware(['auth', 'can:Crear Entradas'])->name('entradas.validar-genset');


//Modulo Historial de Registros
Route::get('historial', [HistorialController::class, 'index'])->middleware(['auth', 'can:Ver Reportes'])->name('historial');
Route::get('historial/exportar', [HistorialController::class, 'exportar'])->middleware(['auth', 'can:Ver Reportes'])->name('historial.exportar');
Route::get('consultas', [ConsultasController::class, 'index'])->middleware(['auth', 'can:Ver Reportes'])->name('consultas');
Route::get('consultas/exportar', [ConsultasController::class, 'exportar'])->middleware(['auth', 'can:Ver Reportes'])->name('consultas.exportar');
Route::get('eir/{boleta}', [EirController::class, 'pdf'])->middleware(['auth', 'can:Ver Reportes'])->name('eir.pdf');


// Módulo Departamentos
Route::get('departamentos', [DepartamentosController::class, 'show'])->middleware(['auth', 'can:Ver Departamentos'])->name('departamentos');
Route::get('departamentos/create', [DepartamentosController::class, 'create'])->middleware(['auth', 'can:Crear Departamentos'])->name('departamentos.create');
Route::post('departamentos/guardar', [DepartamentosController::class, 'store'])->middleware(['auth', 'can:Crear Departamentos'])->name('departamentos.guardar');
Route::get('departamentos/eliminar/{id}', [DepartamentosController::class, 'destroy'])->middleware(['auth', 'can:Eliminar Departamentos'])->name('departamentos.eliminar');

// Módulo Empleados
Route::get('empleados', [EmpleadosController::class, 'show'])->middleware(['auth', 'can:Ver Empleados'])->name('empleados');
Route::get('empleados/create', [EmpleadosController::class, 'create'])->middleware(['auth', 'can:Crear Empleados'])->name('empleados.create');
Route::get('empleados/edit/{id}', [EmpleadosController::class, 'edit'])->middleware(['auth', 'can:Editar Empleados'])->name('empleados.edit');
Route::put('empleados/update/{id}', [EmpleadosController::class, 'update'])->middleware(['auth', 'can:Editar Empleados'])->name('empleados.update');
Route::post('empleados/store', [EmpleadosController::class, 'store'])->middleware(['auth', 'can:Crear Empleados'])->name('empleados.guardar');










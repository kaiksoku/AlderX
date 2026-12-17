<?php

namespace Tests\Feature;

use App\Models\Movimiento;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SalidaFormRequestTest extends TestCase
{
    private string $firmaTestDisk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->firmaTestDisk = 'firmas-' . bin2hex(random_bytes(12));
        Storage::set('local', Storage::fake($this->firmaTestDisk));

        config([
            'database.default' => 'salidas_test',
            'database.connections.salidas_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('salidas_test');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('chassis', function (Blueprint $table) {
            $table->id('chass_id');
            $table->string('chass_numero');
            $table->string('chass_estado');
            $table->unsignedTinyInteger('chass_ejes')->nullable();
        });
        Schema::create('cabezales', function (Blueprint $table) {
            $table->id('cab_id');
            $table->string('cab_numero');
            $table->string('cab_placas');
            $table->string('cab_estado');
        });
        Schema::create('genset', function (Blueprint $table) {
            $table->id('gen_id');
            $table->string('gen_numero');
            $table->string('gen_estado');
        });
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id('mov_id');
            foreach ((new Movimiento())->getFillable() as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
        Schema::create('boleta_counters', function (Blueprint $table) {
            $table->id();
            $table->integer('year')->unique();
            $table->integer('next_sequence');
            $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        DB::table('users')->insert([['id' => 1], ['id' => 2]]);
        DB::table('chassis')->insert(['chass_id' => 1, 'chass_numero' => 'CH1240', 'chass_estado' => 'Disponible']);
        DB::table('cabezales')->insert([
            ['cab_numero' => '0093', 'cab_placas' => 'C-939BFS', 'cab_estado' => 'Disponible'],
            ['cab_numero' => '0500', 'cab_placas' => 'C-500TAL', 'cab_estado' => 'Taller'],
        ]);
        DB::table('genset')->insert([
            ['gen_id' => 1, 'gen_numero' => 'GS1001', 'gen_estado' => 'disponible'],
            ['gen_id' => 2, 'gen_numero' => 'GS1002', 'gen_estado' => 'disponible'],
        ]);
        $user = new User();
        $user->id = 1;
        $user->recinto = 1;
        $this->actingAs($user)->withoutMiddleware();
    }

    protected function tearDown(): void
    {
        Storage::disk('local')->deleteDirectory('firmas-pilotos');
        $directory = storage_path('framework/testing/disks/' . $this->firmaTestDisk);
        if (is_dir($directory)) {
            rmdir($directory);
        }
        parent::tearDown();
    }

    public function test_requiere_una_firma_png_no_vacia(): void
    {
        foreach ([null, 'data:image/png;base64,invalid', $this->firma(false)] as $firma) {
            $datos = $this->datosSalida(1);
            $datos['firma_piloto'] = $firma;
            $this->from('/salidas')->post('/salidas', $datos)
                ->assertSessionHasErrors(['firma_piloto']);
        }

        $this->assertSame(0, DB::table('movimientos')->count());
        $this->assertSame([], Storage::disk('local')->allFiles('firmas-pilotos'));
    }

    public function test_guarda_firma_privada_asociada_a_la_salida(): void
    {
        $datos = $this->datosSalida(1);
        $this->post('/salidas', $datos)->assertSessionHasNoErrors();

        $ruta = DB::table('movimientos')->where('mov_tipomovimiento', 'salida')->value('mov_firma_piloto');
        $this->assertNotEmpty($ruta);
        $this->assertSame(base64_decode(substr($datos['firma_piloto'], strlen('data:image/png;base64,'))), Storage::disk('local')->get($ruta));
    }

    public function test_elimina_la_firma_si_falla_el_guardado_del_movimiento(): void
    {
        Movimiento::creating(function () {
            throw new \RuntimeException('Error de prueba');
        });

        try {
            $this->post('/salidas', $this->datosSalida(1))->assertSessionHas('error');
            $this->assertSame(0, DB::table('movimientos')->count());
            $this->assertSame(0, DB::table('boleta_counters')->count());
            $this->assertSame([], Storage::disk('local')->allFiles('firmas-pilotos'));
        } finally {
            Movimiento::flushEventListeners();
        }
    }

    public function test_eir_incluye_la_firma_guardada_de_la_salida(): void
    {
        Schema::create('recintos', function (Blueprint $table) {
            $table->id('reci_id');
            $table->string('reci_nombre');
        });
        DB::table('recintos')->insert(['reci_id' => 1, 'reci_nombre' => 'Recinto']);

        $this->post('/salidas', $this->datosSalida(1))->assertSessionHasNoErrors();
        $salida = Movimiento::where('mov_tipomovimiento', 'salida')->firstOrFail();
        $firma = 'data:image/png;base64,' . base64_encode(Storage::disk('local')->get($salida->mov_firma_piloto));

        $salida->load(['recinto', 'condicionista', 'digitador', 'chassis', 'genset1', 'genset2']);
        $html = (string) $this->view('Operaciones.Registros.eir-lado', [
            'm' => $salida,
            'tipo' => 'SALIDA',
            'boleta' => $salida->mov_boleta,
            'firma' => $firma,
        ]);
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(2, $xpath->query('//table[@class="firmas"]/tr/td')->length);
        $this->assertSame(1, $xpath->query('//table[@class="firmas"]/tr/td[1]/div[@class="nombre" and text()="Conductor"]')->length);
        $this->assertSame(1, $xpath->query('//table[@class="firmas"]/tr/td[1]/div[@class="linea" and text()="Piloto"]')->length);
        $this->assertSame(1, $xpath->query('//table[@class="firmas"]/tr/td[2]/div/img[@alt="Firma del piloto"]')->length);
        $this->assertSame(1, $xpath->query('//table[@class="firmas"]/tr/td[2]/div[@class="linea" and text()="Firma"]')->length);

        // Cada lado muestra solo la firma que recibe: sin firma, no hay imagen
        $this->view('Operaciones.Registros.eir-lado', [
            'm' => $salida,
            'tipo' => 'INGRESO',
            'boleta' => $salida->mov_boleta,
            'firma' => null,
        ])->assertDontSee($firma);

        $response = $this->get('/eir/' . $salida->mov_boleta)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $response->getContent()));
    }

    /**
     * @dataProvider chassisNoDisponible
     */
    public function test_rechaza_salida_si_chassis_no_cumple_condiciones(array $movimientos, ?string $estado, int $chassisId, string $mensaje, ?string $estadoIngreso): void
    {
        if ($estado !== null) {
            DB::table('chassis')->where('chass_id', 1)->update(['chass_estado' => $estado]);
        }

        foreach ($movimientos as $movimiento) {
            DB::table('movimientos')->insert(array_merge(['mov_chassis' => 1], $movimiento));
        }

        if ($estadoIngreso !== null) {
            $this->get('/ajax/obtener-ultimo-ingreso-chassis?chass_numero=CH1240')
                ->assertOk()->assertJson(['status' => $estadoIngreso, 'mensaje' => $mensaje]);
        }

        $this->from('/salidas')->post('/salidas', $this->datosSalida($chassisId))
            ->assertRedirect('/salidas')
            ->assertSessionHasErrors(['mov_chassis' => $mensaje])
            ->assertSessionHasInput('mov_cabezal', 'AGREGADO');

        $this->assertSame(count($movimientos), DB::table('movimientos')->count());
        $this->assertSame(0, DB::table('boleta_counters')->count());
    }

    public static function chassisNoDisponible(): array
    {
        return [
            'chassis inexistente' => [[], null, 999, 'El chassis no existe en el sistema', null],
            'chassis en taller' => [[['mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1]], 'Taller', 1, 'El chassis está en taller', null],
            'último movimiento salida' => [[
                ['mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1],
                ['mov_tipomovimiento' => 'salida', 'mov_recinto' => 1],
            ], null, 1, 'El chassis no ha ingresado al recinto. El último movimiento registrado no es un ingreso.', 'no_es_ingreso'],
            'ingreso en otro recinto' => [[['mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 2]], null, 1, 'El último ingreso del chassis fue en otro recinto, no en el actual.', 'ingreso_otro_recinto'],
        ];
    }

    public function test_valida_cabezal_por_ajax(): void
    {
        $this->get('/ajax/validar-cabezal?cabezal=CA0093')
            ->assertOk()->assertJson(['status' => 'valido', 'placa' => 'C-939BFS']);
        $this->get('/ajax/validar-cabezal?cabezal=CA0500')
            ->assertOk()->assertJson(['status' => 'taller']);
        $this->get('/ajax/validar-cabezal?cabezal=CA9999')
            ->assertOk()->assertJson(['status' => 'no_existe']);
    }

    public function test_valida_placa_de_agregado_por_ajax(): void
    {
        $this->get('/ajax/validar-placa-agregado?placa=C-939BFS')
            ->assertOk()->assertJson(['status' => 'es_cabezal', 'codigo' => 'CA0093']);
        $this->get('/ajax/validar-placa-agregado?placa=C-111AAA')
            ->assertOk()->assertJson(['status' => 'libre']);
    }

    public function test_cabezal_registrado_toma_la_placa_de_la_base_de_datos(): void
    {
        $datos = array_merge($this->datosSalida(1), ['mov_cabezal' => 'ca0093', 'mov_placa_cabezal' => 'C-111AAA']);

        $this->post('/salidas', $datos)->assertSessionHasNoErrors();

        $movimiento = DB::table('movimientos')->where('mov_tipomovimiento', 'salida')->first();
        $this->assertSame('CA0093', $movimiento->mov_cabezal);
        $this->assertEquals(1, $movimiento->mov_cabezal_id);
        $this->assertSame('C-939BFS', $movimiento->mov_placacabezal);
    }

    public function test_agregado_acepta_placa_escrita_a_mano(): void
    {
        $datos = array_merge($this->datosSalida(1), ['mov_cabezal' => 'agregado', 'mov_placa_cabezal' => 'C-111AAA', 'mov_cabezal_id' => '1']);

        $this->post('/salidas', $datos)->assertSessionHasNoErrors();

        $movimiento = DB::table('movimientos')->where('mov_tipomovimiento', 'salida')->first();
        $this->assertSame('AGREGADO', $movimiento->mov_cabezal);
        $this->assertNull($movimiento->mov_cabezal_id);
        $this->assertSame('C-111AAA', $movimiento->mov_placacabezal);
    }

    public function test_agregado_no_puede_usar_la_placa_de_un_cabezal_registrado(): void
    {
        $datos = array_merge($this->datosSalida(1), ['mov_cabezal' => 'AGREGADO', 'mov_placa_cabezal' => 'C-939BFS']);

        $this->from('/salidas')->post('/salidas', $datos)
            ->assertRedirect('/salidas')
            ->assertSessionHasErrors(['mov_placa_cabezal' => 'La placa C-939BFS pertenece al cabezal CA0093; escríbalo como CA0093 en lugar de AGREGADO']);

        $this->assertSame(0, DB::table('movimientos')->count());
    }

    /**
     * @dataProvider cabezalesInvalidos
     */
    public function test_rechaza_cabezal_invalido(string $cabezal, string $mensaje): void
    {
        $this->from('/salidas')->post('/salidas', array_merge($this->datosSalida(1), ['mov_cabezal' => $cabezal]))
            ->assertRedirect('/salidas')
            ->assertSessionHasErrors(['mov_cabezal' => $mensaje]);

        $this->assertSame(0, DB::table('movimientos')->count());
    }

    public static function cabezalesInvalidos(): array
    {
        return [
            'no existe' => ['CA9999', 'El cabezal no existe en el sistema'],
            'en taller' => ['CA0500', 'El cabezal está en taller'],
            'solo números' => ['0093', 'El cabezal debe escribirse como CA0093 o la palabra AGREGADO'],
        ];
    }

    public function test_permite_primera_salida_sin_ingreso_y_rechaza_otra_salida(): void
    {
        DB::table('movimientos')->insert(['mov_chassis' => 2, 'mov_tipomovimiento' => 'salida', 'mov_recinto' => 1]);

        $this->get('/ajax/obtener-ultimo-ingreso-chassis?chass_numero=CH1240')
            ->assertOk()->assertJson(['status' => 'sin_movimientos']);

        $this->post('/salidas', $this->datosSalida(1))
            ->assertRedirect('/salidas')
            ->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('movimientos')->where('mov_chassis', 1)->where('mov_tipomovimiento', 'salida')->count());
        $this->assertSame(2, (int) DB::table('boleta_counters')->value('next_sequence'));

        $this->from('/salidas')->post('/salidas', $this->datosSalida(1))
            ->assertSessionHasErrors(['mov_chassis' => 'El chassis no ha ingresado al recinto. El último movimiento registrado no es un ingreso.']);

        $this->assertSame(1, DB::table('movimientos')->where('mov_chassis', 1)->where('mov_tipomovimiento', 'salida')->count());
        $this->assertSame(2, (int) DB::table('boleta_counters')->value('next_sequence'));
    }

    public function test_permite_una_salida_y_rechaza_la_siguiente_sin_nuevo_ingreso(): void
    {
        DB::table('movimientos')->insert(['mov_chassis' => 1, 'mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1]);

        $this->get('/ajax/obtener-ultimo-ingreso-chassis?chass_numero=CH1240')
            ->assertOk()->assertJson(['status' => 'valido']);

        $this->post('/salidas', $this->datosSalida(1))
            ->assertRedirect('/salidas')
            ->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('movimientos')->where('mov_tipomovimiento', 'salida')->count());
        $this->assertSame(2, (int) DB::table('boleta_counters')->value('next_sequence'));

        $this->from('/salidas')->post('/salidas', $this->datosSalida(1))
            ->assertSessionHasErrors(['mov_chassis' => 'El chassis no ha ingresado al recinto. El último movimiento registrado no es un ingreso.']);

        $this->assertSame(1, DB::table('movimientos')->where('mov_tipomovimiento', 'salida')->count());
        $this->assertSame(2, (int) DB::table('boleta_counters')->value('next_sequence'));
    }

    public function test_despacho_sin_motor_no_requiere_revision_genset(): void
    {
        DB::table('movimientos')->insert(['mov_chassis' => 1, 'mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1]);

        $this->post('/salidas', $this->datosSalida(1))->assertSessionHasNoErrors();

        $salida = DB::table('movimientos')->where('mov_tipomovimiento', 'salida')->first();
        $this->assertNotNull($salida);
        $this->assertNull($salida->mov_gs_puertas);
        $this->assertNull($salida->mov_gs_tapon);
        $this->assertNull($salida->mov_gs_argolla);
        $this->assertNull($salida->mov_gs_blindajes);
        $this->assertNull($salida->mov_gs_estructura_general);
    }

    public function test_despacho_con_motor_requiere_revision_genset(): void
    {
        $this->from('/salidas')->post('/salidas', $this->datosConMotor())
            ->assertSessionHasErrors([
                'mov_gs_puertas',
                'mov_gs_tapon',
                'mov_gs_argolla',
                'mov_gs_blindajes',
                'mov_gs_estructura_general',
            ]);

        $this->assertSame(0, DB::table('movimientos')->count());
    }

    public function test_guarda_abastecimiento_tal_cual_y_cero_si_queda_vacio(): void
    {
        DB::table('movimientos')->insert(['mov_chassis' => 1, 'mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1]);
        $datos = array_merge($this->datosConMotorValidos(true), [
            'mov_comb_galones_salida' => '30', 'mov_comb_carga' => '5',
            'mov_comb_galones_salida_2' => '30', 'mov_comb_carga_2' => null,
        ]);

        $this->post('/salidas', $datos)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('movimientos', [
            'mov_tipomovimiento' => 'salida',
            'mov_gal_salida_1' => '30',
            'mov_gal_diferencia_1' => '5',
            'mov_gal_diferencia_2' => '0',
        ]);
    }

    public function test_despacho_con_motor_guarda_la_revision_genset(): void
    {
        DB::table('movimientos')->insert(['mov_chassis' => 1, 'mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1]);
        $datos = $this->datosConMotor() + [
            'mov_gs_puertas' => 'bueno',
            'mov_gs_tapon' => 'malo',
            'mov_gs_argolla' => 'bueno',
            'mov_gs_blindajes' => 'malo',
            'mov_gs_estructura_general' => 'bueno',
        ];

        $this->post('/salidas', $datos)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('movimientos', [
            'mov_tipomovimiento' => 'salida',
            'mov_gs_puertas' => 'bueno',
            'mov_gs_tapon' => 'malo',
            'mov_gs_argolla' => 'bueno',
            'mov_gs_blindajes' => 'malo',
            'mov_gs_estructura_general' => 'bueno',
        ]);
    }

    public function test_revisiones_se_muestran_en_el_modal_de_llantas_dentro_del_formulario(): void
    {
        auth()->user()->setRelation('Nombre_Recinto', null);
        config(['adminlte.menu' => []]);
        $html = (string) $this->view('Operaciones.Salidas.salidascreate', [
            'chassis' => [],
            'users' => [],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ]);
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);

        $this->assertSame(1, $xpath->query('//form//div[@id="llantasModal"]//input[@name="mov_llanta1_1"]')->length);
        $this->assertSame(1, $xpath->query('//form//div[@id="llantasModal"]//input[@name="mov_ch_suspension" and @value="bueno" and @required and preceding::input[@name="mov_llanta12_3"]]')->length);
        $this->assertSame(1, $xpath->query('//form//div[@id="llantasModal"]//table[@id="revision_genset"]//input[@name="mov_gs_puertas" and @value="bueno" and @required]')->length);
    }

    /**
     * @dataProvider historialGensetInvalido
     */
    public function test_rechaza_genset_con_historial_invalido(string $columna, string $tipo, int $recinto, bool $segundo, string $status): void
    {
        $id = $segundo ? 2 : 1;
        DB::table('movimientos')->insert([$columna => $id, 'mov_tipomovimiento' => $tipo, 'mov_recinto' => $recinto]);

        $this->get('/ajax/validar-genset?gen_numero=' . ($segundo ? 'GS1002' : 'GS1001'))
            ->assertOk()->assertJson(['status' => $status]);

        $this->from('/salidas')->post('/salidas', $this->datosConMotorValidos($segundo))
            ->assertSessionHasErrors([$segundo ? 'gen_numero_2' : 'gen_numero_1']);

        $this->assertSame(0, DB::table('movimientos')->where('mov_chassis', 1)->count());
        $this->assertSame(0, DB::table('boleta_counters')->count());
    }

    public static function historialGensetInvalido(): array
    {
        return [
            'primer genset en segunda posición, salida' => ['mov_genset_2', 'salida', 1, false, 'no_es_ingreso'],
            'primer genset en primer posición, otro recinto' => ['mov_genset_1', 'ingreso', 2, false, 'ingreso_otro_recinto'],
            'segundo genset en primera posición, salida' => ['mov_genset_1', 'salida', 1, true, 'no_es_ingreso'],
            'segundo genset en segunda posición, otro recinto' => ['mov_genset_2', 'ingreso', 2, true, 'ingreso_otro_recinto'],
        ];
    }

    public function test_permite_dos_gensets_sin_historial_o_con_ingreso_y_luego_bloquea_salida_repetida(): void
    {
        DB::table('movimientos')->insert([
            'mov_genset_2' => 2,
            'mov_tipomovimiento' => 'ingreso',
            'mov_recinto' => 1,
        ]);
        $this->get('/ajax/validar-genset?gen_numero=GS1001')
            ->assertOk()->assertJson(['status' => 'valido', 'sin_movimientos' => true]);
        $this->get('/ajax/validar-genset?gen_numero=GS1002')
            ->assertOk()->assertJson(['status' => 'valido', 'sin_movimientos' => false]);

        $this->post('/salidas', $this->datosConMotorValidos(true))
            ->assertRedirect('/salidas')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('movimientos', ['mov_tipomovimiento' => 'salida', 'mov_genset_1' => 1, 'mov_genset_2' => 2]);
        $this->assertSame(2, (int) DB::table('boleta_counters')->value('next_sequence'));

        DB::table('movimientos')->insert(['mov_chassis' => 1, 'mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1]);
        $this->from('/salidas')->post('/salidas', $this->datosConMotorValidos(true))
            ->assertSessionHasErrors(['gen_numero_1']);
        $this->assertSame(1, DB::table('movimientos')->where('mov_chassis', 1)->where('mov_tipomovimiento', 'salida')->count());
        $this->assertSame(2, (int) DB::table('boleta_counters')->value('next_sequence'));
    }

    public function test_rechaza_gensets_duplicados_o_inexistentes(): void
    {
        $datos = $this->datosConMotorValidos(true);
        $datos['gen_numero_2'] = '1';
        $this->from('/salidas')->post('/salidas', $datos)->assertSessionHasErrors(['gen_numero_2']);

        $datos['gen_numero_2'] = '999';
        $this->from('/salidas')->post('/salidas', $datos)->assertSessionHasErrors(['gen_numero_2' => 'El genset no existe en el sistema']);
        $this->assertSame(0, DB::table('movimientos')->count());
        $this->assertSame(0, DB::table('boleta_counters')->count());
    }

    public function test_considera_el_ultimo_movimiento_del_genset_en_cualquiera_de_las_dos_posiciones(): void
    {
        DB::table('movimientos')->insert([
            ['mov_genset_1' => 1, 'mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1],
            ['mov_genset_2' => 1, 'mov_tipomovimiento' => 'salida', 'mov_recinto' => 1],
        ]);
        $this->get('/ajax/validar-genset?gen_numero=GS1001')->assertJson(['status' => 'no_es_ingreso']);
        $this->from('/salidas')->post('/salidas', $this->datosConMotorValidos())
            ->assertSessionHasErrors(['gen_numero_1']);

        DB::table('movimientos')->insert(['mov_genset_1' => 1, 'mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1]);
        $this->get('/ajax/validar-genset?gen_numero=GS1001')->assertJson(['status' => 'valido', 'sin_movimientos' => false]);
        $this->flushSession();
        $this->post('/salidas', $this->datosConMotorValidos())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('movimientos', ['mov_chassis' => 1, 'mov_genset_1' => 1, 'mov_tipomovimiento' => 'salida']);
    }

    public function test_valida_genset_devuelve_datos_del_ultimo_ingreso_segun_su_posicion(): void
    {
        $this->get('/ajax/validar-genset?gen_numero=GS1001')
            ->assertJson(['status' => 'valido', 'sin_movimientos' => true])
            ->assertJsonMissing(['ultimo_ingreso']);

        DB::table('movimientos')->insert([
            'mov_genset_1' => 2, 'mov_genset_2' => 1, 'mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1,
            'mov_boleta' => 'B-1',
            'mov_pvgenset_1' => 'PV-A', 'mov_gensetfecha_1' => '2026-11-01', 'mov_horometro_ingreso_1' => '100.5', 'mov_gal_ingreso_1' => '10',
            'mov_gal_diferencia_1' => null,
            'mov_pvgenset_2' => 'PV-B', 'mov_gensetfecha_2' => '2026-11-02', 'mov_horometro_ingreso_2' => '250.5', 'mov_gal_ingreso_2' => '20',
            'mov_gal_diferencia_2' => '10',
        ]);

        $this->get('/ajax/validar-genset?gen_numero=GS1001')->assertJson(['status' => 'valido', 'ultimo_ingreso' => [
            'pv' => 'PV-B', 'fecha_pv' => '2026-11-02', 'horometro' => 250.5, 'gal_ingreso' => 30.0, 'boleta' => 'B-1',
        ]]);
        $this->get('/ajax/validar-genset?gen_numero=GS1002')->assertJson(['ultimo_ingreso' => [
            'pv' => 'PV-A', 'fecha_pv' => '2026-11-01', 'horometro' => 100.5, 'gal_ingreso' => 10.0,
        ]]);
    }

    public function test_ingreso_valida_genset_con_los_datos_de_su_ultima_salida(): void
    {
        $this->get('/ajax/entradas/validar-genset?gen_numero=GS1001')
            ->assertJson(['status' => 'valido', 'ultima_salida' => null]);

        DB::table('movimientos')->insert(['mov_genset_1' => 1, 'mov_tipomovimiento' => 'salida', 'mov_recinto' => 1, 'mov_boleta' => '2026-0000001',
            'mov_horometro_salida_1' => '90', 'mov_gal_salida_1' => '10', 'mov_gal_diferencia_1' => '0']);
        // Ingreso del chassis que lo dejó afuera: sin genset, no debe afectar
        DB::table('movimientos')->insert(['mov_tipomovimiento' => 'ingreso', 'mov_recinto' => 1, 'mov_boleta' => '2026-0000001']);
        // Última salida del genset, en la posición 2
        DB::table('movimientos')->insert(['mov_genset_1' => 2, 'mov_genset_2' => 1, 'mov_tipomovimiento' => 'salida', 'mov_recinto' => 1, 'mov_boleta' => '2026-0000002',
            'mov_horometro_salida_1' => '1', 'mov_gal_salida_1' => '1', 'mov_gal_diferencia_1' => '1',
            'mov_horometro_salida_2' => '250.5', 'mov_gal_salida_2' => '30', 'mov_gal_diferencia_2' => '5',
            'mov_pvgenset_2' => 'PV-B', 'mov_gensetfecha_2' => '2026-11-02',
            'mov_marchamotanque_2' => 'T-2', 'mov_marchamopuerta_2' => 'P-2', 'mov_marchamopanel1_2' => 'A-2', 'mov_marchamopanel2_2' => 'B-2']);

        $this->get('/ajax/entradas/validar-genset?gen_numero=GS1001')->assertJson(['status' => 'valido', 'ultima_salida' => [
            'boleta' => '2026-0000002', 'pv' => 'PV-B', 'fecha_pv' => '2026-11-02',
            'horometro' => '250.5', 'galones' => '30', 'abastecimiento' => '5',
            'tanque' => 'T-2', 'puerta' => 'P-2', 'panel_1' => 'A-2', 'panel_2' => 'B-2',
        ]]);
    }

    public function test_rechaza_genset_en_taller(): void
    {
        DB::table('genset')->where('gen_id', 1)->update(['gen_estado' => 'Taller']);
        $this->get('/ajax/validar-genset?gen_numero=GS1001')->assertJson(['status' => 'taller']);
        $this->from('/salidas')->post('/salidas', $this->datosConMotorValidos())
            ->assertSessionHasErrors(['gen_numero_1' => 'El genset está en taller']);
        $this->assertSame(0, DB::table('movimientos')->count());
    }

    public function test_sin_motor_no_guarda_gensets_enviados_manualmente(): void
    {
        DB::table('movimientos')->insert(['mov_genset_1' => 1, 'mov_tipomovimiento' => 'salida', 'mov_recinto' => 1]);
        $datos = array_merge($this->datosSalida(1), ['gen_numero_1' => '1', 'gen_numero_2' => '2', 'toggle_genset_2' => '1']);

        $this->post('/salidas', $datos)->assertSessionHasNoErrors();
        $salida = DB::table('movimientos')->where('mov_chassis', 1)->first();
        $this->assertNotNull($salida);
        $this->assertNull($salida->mov_genset_1);
        $this->assertNull($salida->mov_genset_2);
    }

    public function test_llantas_9_a_12_solo_son_obligatorias_en_chassis_de_3_ejes(): void
    {
        DB::table('chassis')->where('chass_id', 1)->update(['chass_ejes' => 2]);
        DB::table('chassis')->insert(['chass_id' => 2, 'chass_numero' => 'CH1241', 'chass_estado' => 'Disponible', 'chass_ejes' => 3]);

        $this->from('/salidas')->post('/salidas', $this->datosSalida(1) + ['mov_llanta9_1' => '5', 'mov_llanta9_3' => 'Marca'])
            ->assertSessionHasNoErrors();
        $this->assertNull(DB::table('movimientos')->where('mov_chassis', 1)->value('mov_llanta9_quemado'));
        $this->assertNull(DB::table('movimientos')->where('mov_chassis', 1)->value('mov_llanta9_marca'));
        $this->from('/salidas')->post('/salidas', $this->datosSalida(2))
            ->assertSessionHasErrors(['mov_llanta9_1', 'mov_llanta10_2', 'mov_llanta11_3', 'mov_llanta12_1']);
        $this->assertSame(1, DB::table('movimientos')->count());

        $datos = $this->datosSalida(2);
        for ($i = 9; $i <= 12; $i++) {
            $datos["mov_llanta{$i}_1"] = '10';
            $datos["mov_llanta{$i}_2"] = '10';
            $datos["mov_llanta{$i}_3"] = 'Marca';
        }
        $this->flushSession();
        $this->post('/salidas', $datos)->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('movimientos')->count());
    }

    public function test_condicionista_queda_registrado_como_el_condicionista_de_su_salida(): void
    {
        DB::table('roles')->insert(['id' => 1, 'name' => 'Condicionista', 'guard_name' => 'web']);
        DB::table('model_has_roles')->insert(['role_id' => 1, 'model_type' => User::class, 'model_id' => 1]);

        $this->post('/salidas', array_merge($this->datosSalida(1), ['mov_condicionista' => '2']))->assertSessionHasNoErrors();

        $this->assertSame('1', (string) DB::table('movimientos')->where('mov_chassis', 1)->value('mov_condicionista'));
    }

    public function test_cliente_y_destino_se_guardan_juntos_en_mov_cliente(): void
    {
        $this->post('/salidas', array_merge($this->datosSalida(1), [
            'mov_cliente' => 'Dole',
            'mov_destino' => 'Predio Puerto Barrios',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Dole, Predio Puerto Barrios', DB::table('movimientos')->where('mov_chassis', 1)->value('mov_cliente'));
    }

    public function test_cliente_no_admite_comas(): void
    {
        $this->from('/salidas')
            ->post('/salidas', array_merge($this->datosSalida(1), ['mov_cliente' => 'Dole, S.A.', 'mov_destino' => 'Puerto Barrios']))
            ->assertSessionHasErrors(['mov_cliente']);
    }

    public function test_quien_no_es_condicionista_elige_el_condicionista_de_la_salida(): void
    {
        $this->post('/salidas', array_merge($this->datosSalida(1), ['mov_condicionista' => '2']))->assertSessionHasNoErrors();

        $this->assertSame('2', (string) DB::table('movimientos')->where('mov_chassis', 1)->value('mov_condicionista'));
    }

    public function test_valida_chassis_devuelve_los_ejes(): void
    {
        DB::table('chassis')->where('chass_id', 1)->update(['chass_ejes' => 3]);
        $this->get('/ajax/validar-chassis?chass_numero=CH1240')->assertJson(['status' => 'valido', 'ejes' => 3]);
    }

    public function test_valida_genset_exige_prefijo_y_cuatro_digitos(): void
    {
        foreach (['1001', 'XX1001', 'GS100', 'GS10010'] as $codigo) {
            $this->getJson('/ajax/validar-genset?gen_numero=' . $codigo)->assertStatus(422);
            $this->getJson('/ajax/entradas/validar-genset?gen_numero=' . $codigo)->assertStatus(422);
        }

        $this->get('/ajax/validar-genset?gen_numero=GS9999')->assertJson(['status' => 'no_existe']);
    }

    public function test_valida_chassis_exige_prefijo_y_cuatro_digitos(): void
    {
        foreach (['1240', 'XX1240', 'CH124', 'CH12400'] as $codigo) {
            $this->getJson('/ajax/validar-chassis?chass_numero=' . $codigo)->assertStatus(422);
        }

        $this->get('/ajax/validar-chassis?chass_numero=FU1240')->assertJson(['status' => 'no_existe']);
    }

    private function datosConMotorValidos(bool $segundo = false): array
    {
        $datos = array_merge($this->datosConMotor(), [
            'mov_gs_puertas' => 'bueno',
            'mov_gs_tapon' => 'bueno',
            'mov_gs_argolla' => 'bueno',
            'mov_gs_blindajes' => 'bueno',
            'mov_gs_estructura_general' => 'bueno',
        ]);
        if ($segundo) {
            $datos = array_merge($datos, [
                'toggle_genset_2' => '1',
                'gen_numero_2' => '2',
                'gen_pv_2' => 'PV',
                'gen_fecha_pv_2' => '2026-12-01',
                'gen_horometro_salida_2' => '10',
                'gen_horometro_ingreso_2' => '9',
                'mov_comb_galones_salida_2' => '10',
                'mov_comb_carga_2' => '1',
                'mov_comb_nivel_ingreso_2' => '9',
                'mov_comb_tanque_2' => 'A',
                'mov_comb_puerta_2' => 'B',
                'mov_comb_panel_1_2' => 'C',
                'mov_comb_panel_2_2' => 'D',
            ]);
        }
        return $datos;
    }

    private function datosConMotor(): array
    {
        return array_merge($this->datosSalida(1), [
            'sin_motor' => '0',
            'gen_numero_1' => '1',
            'gen_pv' => 'PV',
            'gen_fecha_pv' => '2026-12-01',
            'gen_horometro_salida' => '10',
            'gen_horometro_ingreso' => '9',
            'mov_comb_galones_salida' => '10',
            'mov_comb_carga' => '1',
            'mov_comb_nivel_ingreso' => '9',
            'mov_comb_tanque' => 'A',
            'mov_comb_puerta' => 'B',
            'mov_comb_panel_1' => 'C',
            'mov_comb_panel_2' => 'D',
        ]);
    }

    private function datosSalida(int $chassisId): array
    {
        $datos = [
            'sin_motor' => '1',
            'mov_fecha' => '2026-12-01',
            'mov_hora' => '10:30',
            'mov_cabezal' => 'AGREGADO',
            'mov_placa_cabezal' => 'C-123ABC',
            'mov_contenido' => 'Carga',
            'mov_conductor' => 'Conductor',
            'firma_piloto' => $this->firma(),
            'mov_chassis' => (string) $chassisId,
            'mov_condicionista' => '1',
        ];

        for ($i = 1; $i <= 8; $i++) {
            $datos["mov_llanta{$i}_1"] = '10';
            $datos["mov_llanta{$i}_2"] = '10';
            $datos["mov_llanta{$i}_3"] = 'Marca';
        }

        return $datos;
    }

    private function firma(bool $dibujada = true): string
    {
        $image = imagecreatetruecolor(900, 300);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 255, 255, 255, 127));
        if ($dibujada) {
            imageline($image, 10, 10, 50, 50, imagecolorallocate($image, 0, 0, 0));
        }
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,' . base64_encode($png);
    }
}
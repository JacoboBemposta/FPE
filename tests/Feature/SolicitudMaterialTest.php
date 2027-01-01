<?php

namespace Tests\Feature;

use App\Mail\ComunicadoMail;
use App\Mail\FalloMaterialMail;
use App\Mail\SolicitudMaterialMail;
use App\Models\SolicitudMaterial;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SolicitudMaterialTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Base de datos en memoria: nunca toca la de trabajo.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'session.driver' => 'array']);
        DB::purge('sqlite');
        Mail::fake();
        Schema::create('users', function ($t) { $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); $t->string('rol')->nullable(); $t->timestamp('email_verified_at')->nullable(); $t->timestamps(); });
        Schema::create('emails_enviados', function ($t) { $t->id(); $t->integer('remitente_id'); $t->integer('curso_id')->nullable(); $t->string('destinatario_email'); $t->string('contexto'); $t->string('status'); $t->timestamp('created_at'); });
        Schema::create('familias_profesionales', function ($t) { $t->id(); $t->string('codigo'); $t->string('nombre'); $t->timestamps(); });
        Schema::create('cursos', function ($t) { $t->id(); $t->foreignId('familia_profesional_id'); $t->string('codigo'); $t->string('nombre'); $t->timestamps(); });
        Schema::create('curso_modulo', function ($t) { $t->id(); $t->foreignId('curso_id'); $t->foreignId('modulo_id'); $t->timestamps(); });
        foreach (['modulos', 'unidades_formativas'] as $tabla) {
            Schema::create($tabla, function ($t) { $t->id(); $t->string('codigo'); $t->string('nombre'); $t->integer('horas'); });
        }
        Schema::create('modulo_unidad', function ($t) { $t->id(); $t->foreignId('modulo_id'); $t->foreignId('unidad_formativa_id'); });
        (require database_path('migrations/2026_12_28_000000_create_solicitudes_material_table.php'))->up();
        (require database_path('migrations/2026_12_28_100000_add_detalle_to_solicitudes_material.php'))->up();
        (require database_path('migrations/2026_12_28_200000_add_parte_to_solicitudes_material.php'))->up();
        (require database_path('migrations/2026_12_28_300000_add_guardado_to_solicitudes_material.php'))->up();
        (require database_path('migrations/2026_12_28_400000_add_sin_novedades_to_users.php'))->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Prueba', 'email' => 'prueba@example.com', 'rol' => 'admin', 'email_verified_at' => now()]);
        DB::table('familias_profesionales')->insert([['id' => 1, 'codigo' => 'ADG', 'nombre' => 'Administración y gestión'], ['id' => 2, 'codigo' => 'VAC', 'nombre' => 'Familia sin cursos']]);
        DB::table('cursos')->insert(['id' => 1, 'familia_profesional_id' => 1, 'codigo' => 'ADGG0508', 'nombre' => 'Operaciones de grabación']);
        DB::table('modulos')->insert([['id' => 1, 'codigo' => 'MF0973_1', 'nombre' => 'Grabación', 'horas' => 90], ['id' => 2, 'codigo' => 'MF0974_1', 'nombre' => 'Tratamiento', 'horas' => 150], ['id' => 3, 'codigo' => 'MP0110', 'nombre' => 'Prácticas', 'horas' => 80]]);
        DB::table('unidades_formativas')->insert([['id' => 1, 'codigo' => 'UF0510', 'nombre' => 'Textos', 'horas' => 60], ['id' => 2, 'codigo' => 'UF0511.', 'nombre' => 'Datos', 'horas' => 50]]);
        foreach ([1, 2, 3] as $m) {
            DB::table('curso_modulo')->insert(['curso_id' => 1, 'modulo_id' => $m]);
        }
        foreach ([1, 2] as $u) {
            DB::table('modulo_unidad')->insert(['modulo_id' => 2, 'unidad_formativa_id' => $u]);
        }
    }

    private function usuario(string $rol, int $id = 1): User
    {
        return (new User)->forceFill(['id' => $id, 'name' => 'Prueba', 'email' => 'prueba@example.com', 'rol' => $rol, 'email_verified_at' => now()]);
    }

    public function test_solo_el_administrador_ve_los_botones(): void
    {
        $this->get('/')->assertOk()->assertSee('Próximamente')->assertDontSee('Generar material didáctico');
        foreach (['academia', 'profesor', 'alumno'] as $rol) {
            $this->actingAs($this->usuario($rol))->get('/')->assertOk()->assertDontSee('Generar material didáctico');
        }
        $this->actingAs($this->usuario('admin'))->get('/')->assertOk()
            ->assertSee('Generar material didáctico')->assertSee('Generar presentación')->assertSee('Enviar por correo')
            ->assertSee('Administración y gestión')->assertDontSee('Familia sin cursos');
    }

    public function test_carga_los_certificados_y_guarda_la_solicitud_una_sola_vez(): void
    {
        $this->actingAs($this->usuario('admin'));
        $this->getJson('/material/familias/1/cursos')->assertOk()->assertJsonFragment(['codigo' => 'ADGG0508']);
        $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material'])->assertCreated();
        $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material'])->assertOk();
        $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'presentacion'])->assertCreated();
        $this->assertSame(2, DB::table('solicitudes_material')->where('estado', 'pendiente')->count());
        $this->postJson('/material/solicitudes', ['curso_id' => 99, 'tipo' => 'otro'])->assertUnprocessable()->assertJsonValidationErrors(['curso_id', 'tipo']);
    }

    /** Agentes simulados: un vigilante.py falso en una carpeta temporal. */
    private function agentes(string $programa): string
    {
        $c = sys_get_temp_dir() . '/agentes_' . uniqid();
        mkdir("$c/datos", 0777, true);
        mkdir("$c/materiales/Administración y gestión/ADGG0508_Operaciones", 0777, true);
        file_put_contents("$c/vigilante.py", $programa);
        config(['agentes.carpeta' => $c, 'agentes.python' => PHP_OS_FAMILY === 'Windows' ? base_path('agentes/.venv/Scripts/python.exe') : 'python3']);

        return $c;
    }

    public function test_el_trabajador_procesa_la_solicitud_y_se_puede_descargar(): void
    {
        $this->agentes("open('materiales/Administración y gestión/ADGG0508_Operaciones/ADGG0508_Operaciones.zip','w').write('zip')");
        $this->actingAs($this->usuario('admin'));
        $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material'])->assertCreated();
        $this->get('/material/solicitudes/1/descargar')->assertNotFound();
        $this->artisan('material:trabajar --una')->assertSuccessful();
        $this->getJson('/material/solicitudes')->assertOk()->assertJsonCount(0, 'solicitudes'); // lo terminado sale de la lista
        $this->assertSame('terminada', SolicitudMaterial::find(1)->estado);
        $this->get('/material/solicitudes/1/descargar')->assertOk()->assertDownload('ADGG0508_Operaciones.zip');
        $this->actingAs($this->usuario('academia'))->get('/material/solicitudes/1/descargar')->assertForbidden();
        $this->getJson('/material/solicitudes')->assertForbidden();
    }

    public function test_el_trabajador_explica_los_errores(): void
    {
        $this->agentes("import json,sys; json.dump({'progreso':'2 de 28 temas','detalle':'el mismo fallo 3 veces'}, open('datos/estado.json','w')); sys.exit(1)");
        $this->actingAs($this->usuario('admin'));
        foreach (['presentacion', 'material'] as $tipo) {
            $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => $tipo])->assertCreated();
            $this->artisan('material:trabajar --una')->assertSuccessful();
        }
        $this->getJson('/material/solicitudes')
            ->assertJsonPath('solicitudes.0.estado', 'error')->assertJsonPath('solicitudes.0.detalle', '2 de 28 temas · el mismo fallo 3 veces')
            ->assertJsonPath('solicitudes.1.estado', 'error')->assertJsonPath('solicitudes.1.detalle', 'Primero hay que generar el material didáctico de este certificado.');
    }

    public function test_en_curso_muestra_solo_la_hora_de_inicio(): void
    {
        $this->travelTo(now()->setTime(21, 0));
        $this->actingAs($this->usuario('admin'));
        $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material'])->assertCreated();
        $hoy = now()->setTime(20, 0);
        foreach ([[$hoy, 'En curso · desde las 20:00'], [$hoy->copy()->subDay(), 'En curso · desde el ' . $hoy->copy()->subDay()->format('d/m') . ' a las 20:00']] as [$inicio, $rotulo]) {
            DB::table('solicitudes_material')->update(['estado' => 'en_curso', 'detalle' => '0 de 6 temas', 'iniciada_en' => $inicio]);
            $this->getJson('/material/solicitudes')->assertOk()->assertJsonPath('solicitudes.0.rotulo', $rotulo)->assertJsonPath('solicitudes.0.detalle', null);
        }
    }

    public function test_en_curso_muestra_la_hora_aproximada_de_finalizacion(): void
    {
        $c = storage_path('framework/testing/agentes_fin');
        @mkdir("{$c}/datos", 0777, true);
        config(['agentes.carpeta' => $c]);
        $hoy = now()->setTime(20, 0);
        $this->travelTo($hoy->copy()->setTime(21, 0));
        $this->actingAs($this->usuario('admin'));
        $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material', 'parte' => 'UF0510'])->assertCreated();
        DB::table('solicitudes_material')->update(['estado' => 'en_curso', 'iniciada_en' => $hoy]);
        $trabajo = 'ADGG0508 --manuales --solo UF0510';
        $manana = $hoy->copy()->addDay()->setTime(3, 1);
        foreach ([
            [$trabajo, $hoy->copy()->setTime(22, 12)->timestamp, ' · fin aproximado: las 22:20'],
            [$trabajo, $manana->timestamp, ' · fin aproximado: el ' . $manana->format('d/m') . ' a las 03:10'],
            [$trabajo, null, ''],
            ['ADGG0508 --manuales', $manana->timestamp, ''],
        ] as [$t, $acaba, $final]) {
            file_put_contents("{$c}/datos/estado.json", json_encode(['trabajo' => $t, 'acaba' => $acaba]));
            $this->getJson('/material/solicitudes')->assertOk()->assertJsonPath('solicitudes.0.rotulo', 'En curso · desde las 20:00' . $final);
        }
        file_put_contents("{$c}/datos/estado.json", json_encode(['trabajo' => $trabajo, 'acaba' => $manana->timestamp]));
        touch("{$c}/datos/estado.json", time() - 600); // sin noticias desde hace 10 minutos
        $this->getJson('/material/solicitudes')->assertJsonPath('solicitudes.0.rotulo', 'En curso · desde las 20:00');
        \Illuminate\Support\Facades\File::deleteDirectory($c);
    }

    public function test_se_puede_pedir_solo_un_modulo_o_una_unidad(): void
    {
        $c = $this->agentes("import sys; a=sys.argv; open('datos/orden.txt','a').write(' '.join(a[1:])+'\\n'); open('materiales/Administración y gestión/ADGG0508_Operaciones/ADGG0508_'+a[-1]+'.zip','w').write('zip')");
        $this->actingAs($this->usuario('admin'));
        $partes = $this->getJson('/material/cursos/1/partes')->assertOk()->assertJsonCount(2)->json();
        $this->assertSame(['UF0510', 'UF0511'], array_column($partes[1]['unidades'], 'codigo'));

        $pedir = fn ($parte, $tipo = 'material') => $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => $tipo, 'parte' => $parte]);
        $pedir('MF0973_1')->assertCreated();
        $pedir('MF0973_1')->assertOk();
        $pedir('UF0510')->assertCreated();
        $pedir('MP0110')->assertUnprocessable();
        $pedir('UF9999')->assertUnprocessable()->assertJsonValidationErrors('parte');
        $this->artisan('material:trabajar --una')->assertSuccessful();
        $this->artisan('material:trabajar --una')->assertSuccessful();
        $this->assertSame("ADGG0508 --manuales --solo MF0973_1\nADGG0508 --manuales --solo UF0510\n", str_replace("\r", '', file_get_contents("$c/datos/orden.txt")));
        $this->getJson('/material/solicitudes')->assertJsonCount(0, 'solicitudes');
        $this->assertSame('terminada', SolicitudMaterial::find(2)->estado);
        $this->get('/material/solicitudes/2/descargar')->assertDownload('ADGG0508_UF0510.zip');
    }

    public function test_la_tabla_anota_lo_generado_y_donde(): void
    {
        $this->agentes(<<<'PY'
import pathlib, sys
r = pathlib.Path('materiales/Administración y gestión/ADGG0508_Operaciones')
u = r / 'MF0974_1_Tratamiento' / 'UF0510_Textos'
u.mkdir(parents=True, exist_ok=True)
(r / 'MF0973_1_Grabación').mkdir(exist_ok=True)
(r / 'MF0973_1_Grabación' / 'MF0973_1_manual.docx').write_text('otro')
if '--manuales' in sys.argv:
    (u / 'UF0510_manual.docx').write_text('m')
    (r / 'ADGG0508_UF0510.zip').write_text('z')
else:
    (u / 'UF0510_presentacion.pptx').write_text('p')
PY);
        $this->actingAs($this->usuario('admin'));
        $cert = 'Administración y gestión/ADGG0508_Operaciones';
        $unidad = "$cert/MF0974_1_Tratamiento/UF0510_Textos";
        foreach (['material' => ["$unidad/UF0510_manual.docx", "$cert/ADGG0508_UF0510.zip"], 'presentacion' => ["$unidad/UF0510_presentacion.pptx"]] as $tipo => $archivos) {
            $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => $tipo, 'parte' => 'UF0510'])->assertCreated();
            $this->artisan('material:trabajar --una')->assertSuccessful();
            $s = SolicitudMaterial::latest('id')->first();
            $this->assertSame(['terminada', 'UF0510', $unidad, $archivos], [$s->estado, $s->parte, $s->carpeta, $s->archivos]);
            $this->assertTrue($s->iniciada_en && $s->terminada_en >= $s->iniciada_en);
        }
    }

    public function test_las_presentaciones_necesitan_el_material_de_lo_pedido(): void
    {
        $c = $this->agentes('');
        $tiene = fn ($parte) => (new SolicitudMaterial(['curso_id' => 1, 'tipo' => 'presentacion', 'parte' => $parte]))->tieneMaterial();
        $zip = fn ($n) => touch("$c/materiales/Administración y gestión/ADGG0508_Operaciones/$n.zip");
        $zip('ADGG0508_UF0510');
        $this->assertSame([true, false, false, false], array_map($tiene, ['UF0510', 'UF0511', 'MF0974_1', null]));
        $zip('ADGG0508_UF0511');
        $this->assertSame([true, false, false], array_map($tiene, ['MF0974_1', 'MF0973_1', null]));
        $zip('ADGG0508_MF0973_1');
        $this->assertTrue($tiene(null));
        $p = "$c/materiales/Administración y gestión/ADGG0508_Operaciones/MF0974_1_T/UF0510_X";
        mkdir($p, 0777, true);
        touch("$p/UF0510_presentacion.pptx");
        $hay = fn ($parte) => count((new SolicitudMaterial(['curso_id' => 1, 'tipo' => 'presentacion', 'parte' => $parte]))->archivos());
        $this->assertSame([1, 1, 0, 0, 1], array_map($hay, ['UF0510', 'MF0974_1', 'UF0511', 'MF0973_1', null]));
    }

    public function test_avisa_por_correo_al_solicitarlo_y_al_terminar(): void
    {
        $this->agentes("open('materiales/Administración y gestión/ADGG0508_Operaciones/ADGG0508_UF0510.zip','w').write('zip')");
        $this->actingAs($this->usuario('admin'));
        $pedir = fn ($parte) => $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material', 'parte' => $parte]);
        $pedir('UF0510')->assertCreated();
        $pedir('UF0510')->assertOk(); // repetida: sin otro correo
        $pedir('MF0973_1')->assertCreated();
        Mail::assertQueued(SolicitudMaterialMail::class, 2);
        Mail::assertQueued(SolicitudMaterialMail::class, fn ($m) => $m->hasTo('prueba@example.com') && $m->datos['corto'] === 'MF0973_1' && $m->datos['delante'] === 1);
        $primero = Mail::queued(SolicitudMaterialMail::class)->first();
        $primero->assertHasSubject('Solicitud recibida: Material didáctico de UF0510');
        foreach (['más de 24 horas', 'puede contener errores', 'Lee los comentarios del documento', 'UF0510 · Textos', 'recibirás el material'] as $texto) {
            $primero->assertSeeInHtml($texto)->assertSeeInText($texto);
        }

        $this->artisan('material:trabajar --una')->assertSuccessful();
        $final = Mail::queued(SolicitudMaterialMail::class)->last();
        $this->assertTrue($final->datos['terminada']);
        $this->assertCount(1, $final->attachments());
        $final->assertSeeInHtml('adjunto a este correo')->assertSeeInHtml('puede contener errores')->assertDontSeeInHtml('24 horas');
        $this->assertSame(['material_solicitado', 'material_solicitado', 'material_terminado'], DB::table('emails_enviados')->pluck('contexto')->all());
        $final->failed(new \RuntimeException('sin conexión'));
        $this->assertSame('failed', DB::table('emails_enviados')->latest('id')->value('status'));
    }

    public function test_abierto_a_docentes_y_academias_con_limites(): void
    {
        config(['agentes.abierto' => true, 'agentes.maximo_pendientes' => 3]);
        $c = $this->agentes('');
        DB::table('users')->insert(array_map(fn ($i) => ['id' => $i, 'name' => "U$i", 'email' => "u$i@example.com"], range(2, 7)));
        $pedir = function (int $id, $parte, $tipo = 'material', $rol = 'profesor') {
            return $this->actingAs($this->usuario($rol, $id))->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => $tipo, 'parte' => $parte]);
        };
        $pedir(2, null)->assertUnprocessable()->assertJsonValidationErrors('parte');
        $pedir(2, 'UF0510', 'presentacion')->assertUnprocessable();
        $pedir(2, 'UF0510', 'material', 'alumno')->assertForbidden();
        $this->actingAs($this->usuario('profesor', 2)->forceFill(['email_verified_at' => null]))->getJson('/material/solicitudes')->assertForbidden();

        $pedir(2, 'UF0510')->assertCreated();
        $pedir(2, 'UF0510')->assertOk(); // la misma otra vez
        $pedir(2, 'UF0511')->assertConflict()->assertJsonPath('mensaje', 'Ya tienes una solicitud en marcha. Podrás hacer otra cuando termine.');
        $pedir(3, 'UF0511', 'material', 'academia')->assertCreated();
        $pedir(4, 'UF0510')->assertCreated(); // lo mismo que otra persona: no ocupa otro hueco
        $pedir(5, 'MF0973_1')->assertCreated();
        $pedir(6, 'MF0974_1')->assertConflict();
        $this->getJson('/material/solicitudes')->assertJsonPath('cola.llena', true)->assertJsonCount(0, 'solicitudes');
        $pedir(6, 'MF0973_1')->assertCreated(); // ya estaba en la cola

        // Lo que está hecho se entrega en el momento, aunque la cola esté llena; y cada persona accede solo a lo suyo.
        file_put_contents("$c/materiales/Administración y gestión/ADGG0508_Operaciones/ADGG0508_MF0974_1.zip", 'zip');
        $pedir(7, 'MF0974_1')->assertCreated();
        $mia = SolicitudMaterial::latest('id')->first();
        $this->assertSame('terminada', $mia->estado);
        $this->get("/material/solicitudes/{$mia->id}/descargar")->assertDownload('ADGG0508_MF0974_1.zip');
        $this->getJson('/material/solicitudes')->assertJsonCount(0, 'solicitudes');
        $this->actingAs($this->usuario('profesor', 2))->get("/material/solicitudes/{$mia->id}/descargar")->assertForbidden();
        $this->actingAs($this->usuario('admin'))->get("/material/solicitudes/{$mia->id}/descargar")->assertOk();
        $this->get("/admin/solicitudes-material/{$mia->id}/descargar")->assertRedirect("/material/solicitudes/{$mia->id}/descargar");
        $this->getJson('/material/solicitudes')->assertJsonPath('cola.llena', true)->assertJsonCount(5, 'solicitudes');
        $pedir(1, null, 'material', 'admin')->assertConflict(); // el límite también es para el administrador

        $this->actingAs($this->usuario('profesor', 2))->get('/')->assertOk()->assertSee('Generar material didáctico')->assertDontSee('Generar presentación')->assertDontSee('Certificado completo');
        $this->actingAs($this->usuario('alumno'))->get('/')->assertOk()->assertDontSee('Generar material didáctico');
    }

    public function test_con_dos_pendientes_no_se_admiten_mas(): void
    {
        $this->agentes('');
        $this->actingAs($this->usuario('admin'));
        $pedir = fn ($parte) => $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material', 'parte' => $parte]);
        $pedir('MF0973_1')->assertCreated();
        SolicitudMaterial::query()->update(['estado' => 'en_curso']); // la que se está redactando no cuenta
        $pedir('UF0510')->assertCreated();
        $this->getJson('/material/solicitudes')->assertJsonPath('cola.llena', false);
        $pedir('UF0511')->assertCreated();
        $pedir('MF0974_1')->assertConflict();
        $this->getJson('/material/solicitudes')->assertJsonPath('cola.llena', true)
            ->assertJsonPath('cola.texto', 'Ahora no se admiten solicitudes nuevas: hay 2 solicitudes pendientes. Lo que ya esté hecho sí se entrega.');
        $this->assertSame(3, SolicitudMaterial::count());
        SolicitudMaterial::where('parte', 'UF0510')->update(['estado' => 'terminada']);
        $pedir('MF0974_1')->assertCreated();

        // Con dos cursos sin terminar tampoco, aunque uno ya se esté redactando.
        SolicitudMaterial::query()->delete();
        DB::table('cursos')->insert([['id' => 2, 'familia_profesional_id' => 1, 'codigo' => 'ADGD0108', 'nombre' => 'Contable'], ['id' => 3, 'familia_profesional_id' => 1, 'codigo' => 'ADGD0208', 'nombre' => 'Recursos']]);
        $pedir(null)->assertCreated();
        SolicitudMaterial::query()->update(['estado' => 'en_curso']);
        $curso = fn ($id) => $this->postJson('/material/solicitudes', ['curso_id' => $id, 'tipo' => 'material']);
        $curso(2)->assertCreated();
        $curso(3)->assertConflict()->assertJsonPath('mensaje', 'Ahora no se admiten solicitudes nuevas: hay 2 cursos sin terminar. Vuelve a intentarlo más adelante.');
    }

    public function test_muestra_el_estado_de_cada_modulo_y_unidad(): void
    {
        $c = $this->agentes('');
        mkdir("$c/datos/borradores/ADGG0508", 0777, true);
        $borrador = fn ($codigo, $completo, ...$temas) => file_put_contents("$c/datos/borradores/ADGG0508/$codigo.json", json_encode(['completo' => $completo, 'temas' => $temas]));
        $this->actingAs($this->usuario('admin'));
        $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material'])->assertCreated();
        $estados = fn () => collect($this->getJson('/material/solicitudes')->assertOk()->json('solicitudes.0.partes'))
            ->flatMap(fn ($m) => $m['unidades'] ?: [$m])->pluck('rotulo', 'codigo')->all();
        $this->assertSame(['MF0973_1' => 'Pendiente', 'UF0510' => 'Pendiente', 'UF0511' => 'Pendiente'], $estados());

        SolicitudMaterial::query()->update(['estado' => 'en_curso']);
        $this->assertSame(['MF0973_1' => 'En curso · preparando', 'UF0510' => 'Pendiente', 'UF0511' => 'Pendiente'], $estados()); // aún no han guardado nada
        $borrador('MF0973_1', true, ['revisado' => '2026-12-30'], ['revisado' => '2026-12-30']);
        $this->assertSame(['MF0973_1' => 'Revisado', 'UF0510' => 'En curso · preparando', 'UF0511' => 'Pendiente'], $estados());
        $borrador('UF0510', true, ['revisado' => '2026-12-30'], ['revision_externa' => true]);
        $borrador('UF0511', false, []);
        $this->assertSame(['MF0973_1' => 'Revisado', 'UF0510' => 'Terminado, sin revisar', 'UF0511' => 'En curso · 1 tema hecho'], $estados());

        SolicitudMaterial::query()->update(['estado' => 'terminada']);
        $borrador('UF0511', true, ['revisado' => '2026-12-31']);
        $this->getJson('/material/solicitudes')->assertJsonCount(1, 'solicitudes'); // sigue en la lista hasta que se revise todo
        $borrador('UF0510', true, ['revisado' => '2026-12-31'], ['revisado' => '2026-12-31', 'x' => 1]);
        $this->getJson('/material/solicitudes')->assertJsonCount(0, 'solicitudes');
        $solo = fn ($parte) => array_column((new SolicitudMaterial(['curso_id' => 1, 'tipo' => 'material', 'parte' => $parte]))->partesConEstado(), 'unidades', 'codigo');
        $this->assertSame(['UF0511'], array_column($solo('UF0511')['MF0974_1'], 'codigo'));
        $this->assertSame(['MF0973_1'], array_keys($solo('MF0973_1')));
    }

    public function test_muestra_el_avance_de_lo_que_se_redacta_en_otro_equipo(): void
    {
        $c = $this->agentes('');
        mkdir("$c/datos/borradores/ADGG0508", 0777, true);
        $borrador = fn ($codigo, $completo, ...$temas) => file_put_contents("$c/datos/borradores/ADGG0508/$codigo.json", json_encode(['completo' => $completo, 'temas' => $temas]));
        $this->actingAs($this->usuario('admin'));
        $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material'])->assertCreated();
        SolicitudMaterial::query()->update(['estado' => 'en_curso']);
        $estados = fn () => collect($this->getJson('/material/solicitudes')->assertOk()->json('solicitudes.0.partes'))
            ->flatMap(fn ($m) => $m['unidades'] ?: [$m])->pluck('rotulo', 'codigo')->all();

        $borrador('MF0973_1', true, ['revisado' => '2026-12-30']);
        $borrador('UF0510', false); // se quedó a medias en el servidor
        file_put_contents("$c/datos/avance_externo.json", json_encode(['ADGG0508' => [
            'MF0973_1' => ['temas' => 1, 'completo' => true], 'UF0510' => ['temas' => 7, 'completo' => true], 'UF0511' => ['temas' => 1, 'completo' => false],
        ]]));
        $this->assertSame(['MF0973_1' => 'Revisado', 'UF0510' => 'Redactado, en revisión', 'UF0511' => 'En curso · 1 tema hecho'], $estados());
        $this->assertNotContains('UF0510', array_column($this->getJson('/material/solicitudes')->json('generados.0.partes') ?? [], 'codigo')); // no se entrega hasta que se sube

        $borrador('UF0510', true, ['revisado' => '2026-12-31']); // ya subido
        $this->assertSame('Revisado', $estados()['UF0510']);

        // Sin temas hechos está en cola, salvo que ya se trabaje en el primero. Da igual que la solicitud siga pendiente, y no se marca otro como «preparando».
        unlink("$c/datos/borradores/ADGG0508/MF0973_1.json");
        $avance = fn (array $uf0511) => file_put_contents("$c/datos/avance_externo.json", json_encode(['ADGG0508' => ['UF0511' => ['temas' => 0, 'completo' => false, ...$uf0511]]]));
        foreach (['pendiente', 'en_curso'] as $estado) {
            SolicitudMaterial::query()->update(['estado' => $estado]);
            foreach ([[[], 'En cola'], [['empezado' => true], 'En curso'], [['temas' => 2], 'En curso · 2 temas hechos']] as [$dato, $rotulo]) {
                $avance($dato);
                $this->assertSame(['MF0973_1' => 'Pendiente', 'UF0510' => 'Revisado', 'UF0511' => $rotulo], $estados());
            }
        }
    }

    public function test_lo_generado_se_elige_y_llega_por_correo(): void
    {
        $c = $this->agentes('');
        mkdir("$c/datos/borradores/ADGG0508", 0777, true);
        $hacer = function ($codigo, $carpeta, $completo, ...$temas) use ($c) {
            file_put_contents("$c/datos/borradores/ADGG0508/$codigo.json", json_encode(['completo' => $completo, 'temas' => $temas]));
            $d = "$c/materiales/Administración y gestión/ADGG0508_Operaciones/$carpeta";
            is_dir($d) || mkdir($d, 0777, true);
            file_put_contents("$d/{$codigo}_manual.docx", $codigo);
        };
        $rev = ['revisado' => '2026-12-31'];
        $hechas = fn () => array_map(fn ($p) => $p['codigo'] ?? 'todo', $this->getJson('/material/solicitudes')->assertOk()->json('generados.0.partes') ?? []);
        $this->actingAs($this->usuario('admin'));
        $this->assertSame([], $hechas());

        $hacer('UF0510', 'MF0974_1_Tratamiento/UF0510_Textos', true, $rev);
        $hacer('UF0511', 'MF0974_1_Tratamiento/UF0511_Datos', false, $rev); // a medias
        $this->assertSame(['UF0510'], $hechas());
        $this->assertSame([1, 2], [$this->getJson('/material/solicitudes')->json('generados.0.familia'), $this->getJson('/material/solicitudes')->json('generados.0.faltan')]);
        $pide = fn ($parte) => $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material', 'parte' => $parte, 'hecho' => true]);
        $pide('UF0510')->assertCreated();
        Mail::assertQueued(SolicitudMaterialMail::class, 1);
        $this->get('/material/solicitudes/1/descargar')->assertOk()->assertDownload('ADGG0508_UF0510_manuales.zip');
        foreach (['UF0511', 'MF0974_1', 'MF0973_1', null] as $no) {
            $pide($no)->assertConflict(); // lo que falta no se pone a generar
        }
        $this->assertSame(['terminada'], SolicitudMaterial::pluck('estado')->all());

        $hacer('UF0511', 'MF0974_1_Tratamiento/UF0511_Datos', true, $rev, []); // terminada, sin revisar
        $this->assertSame(['MF0974_1', 'UF0510', 'UF0511'], $hechas());
        $this->assertSame([false, true, false], array_column($this->getJson('/material/solicitudes')->json('generados.0.partes'), 'revisado'));
        $pide('MF0974_1')->assertCreated();
        $this->get('/material/solicitudes/2/descargar')->assertOk()->assertDownload('ADGG0508_MF0974_1_manuales.zip');
        $hacer('MF0973_1', 'MF0973_1_Grabación', true, $rev);
        $this->assertSame(['todo', 'MF0973_1', 'MF0974_1', 'UF0510', 'UF0511'], $hechas());
        $this->assertSame(0, $this->getJson('/material/solicitudes')->json('generados.0.faltan'));
        $pide(null)->assertCreated();
        $this->get('/material/solicitudes/3/descargar')->assertOk()->assertDownload('ADGG0508_manuales.zip');
        Mail::assertQueued(SolicitudMaterialMail::class, 3);

        // A los demás, solo lo revisado, y nada mientras esté cerrado.
        $this->actingAs($this->usuario('profesor'));
        $pide('UF0510')->assertForbidden();
        config(['agentes.abierto' => true]);
        $this->assertSame(['MF0973_1', 'UF0510'], $hechas());
        $pide('UF0510')->assertCreated();
    }

    public function test_el_asistente_responde_sobre_el_material(): void
    {
        \Illuminate\Support\Facades\Http::fake(); // ninguna de estas preguntas necesita el modelo
        config(['chatbot.activo' => true, 'agentes.revision' => false]);
        $this->travelTo(now()->setTime(10, 0));
        $c = $this->agentes('');
        mkdir("$c/datos/borradores/ADGG0508", 0777, true);
        $borrador = fn ($codigo, $completo, ...$temas) => file_put_contents("$c/datos/borradores/ADGG0508/$codigo.json", json_encode(['completo' => $completo, 'temas' => $temas]));
        $borrador('MF0973_1', true, ['revisado' => '2026-12-30']);
        $borrador('UF0510', true, ['revision_externa' => true]);
        DB::table('cursos')->insert([['id' => 2, 'familia_profesional_id' => 1, 'codigo' => 'ADGD0108', 'nombre' => 'Contabilidad'], ['id' => 3, 'familia_profesional_id' => 1, 'codigo' => 'ADGD0208', 'nombre' => 'Recursos humanos']]);
        DB::table('curso_modulo')->insert([['curso_id' => 2, 'modulo_id' => 1], ['curso_id' => 3, 'modulo_id' => 1]]);
        DB::table('users')->insert(['id' => 2, 'name' => 'Otra', 'email' => 'otra@example.com', 'rol' => 'academia', 'email_verified_at' => now()]);
        SolicitudMaterial::insert([
            ['curso_id' => 1, 'user_id' => 1, 'tipo' => 'material', 'estado' => 'en_curso', 'iniciada_en' => now()->subHours(6)],
            ['curso_id' => 2, 'user_id' => 2, 'tipo' => 'material', 'estado' => 'pendiente', 'iniciada_en' => null],
        ]);
        file_put_contents("$c/datos/estado.json", json_encode(['trabajo' => 'ADGG0508 --manuales', 'acaba' => now()->addHours(2)->timestamp]));
        touch("$c/datos/estado.json", now()->timestamp + 86400);
        $preguntar = fn ($p) => $this->postJson('/chatbot', ['pregunta' => $p])->assertOk();

        // Sin permiso no se cuenta nada de lo que hay.
        foreach ([null, 'alumno', 'academia'] as $rol) {
            if ($rol) {
                $this->actingAs($this->usuario($rol));
            }
            $preguntar('qué manuales hay generados')->assertJsonPath('respuesta', config('chatbot.respuestas.material.respuesta'))->assertJsonMissingPath('tablas.0');
        }

        $this->actingAs($this->usuario('admin'));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->assertSame([['MF0973_1', 'Grabación', 'Revisado'], ['UF0510', 'Textos', 'Terminado, sin revisar'], ['UF0511', 'Datos', 'En curso · preparando']],
            $preguntar('cómo va el material de ADGG0508')->json('tablas.0.filas'));
        $this->assertSame(['ADGG0508', 'Operaciones de grabación', 'Generadas: 2 de 3 partes. Revisadas: 1'], $preguntar('qué material está pendiente de generar')->json('tablas.0.filas.0'));
        $this->assertCount(1, $preguntar('qué manuales están generados')->json('tablas.0.filas'));
        // 240 h de formación en 8 horas: las 90 h del siguiente son 3 horas más.
        $r = $preguntar('cuánto tarda en generarse el material')->json('respuesta');
        $this->assertStringContainsString('ADGG0508: en marcha, fin aproximado hoy hacia las 12:00', $r);
        $this->assertStringContainsString('ADGD0108: en espera, fin aproximado hoy hacia las 15:00', $r);
        $this->assertStringContainsString('unas 17 horas', $r);
        $this->assertStringContainsString('No se ha solicitado', $preguntar('cuándo estará el manual de recursos humanos')->json('respuesta'));
        $this->assertSame('UF0510', $preguntar('está terminada la UF0510')->json('tablas.0.filas.0.0'));
        $preguntar('cómo es el proceso de revisión')->assertJsonPath('respuesta', config('chatbot.material.revision.aparte'));
        $preguntar('cómo se genera el material didáctico')->assertJsonPath('respuesta', config('chatbot.material.proceso'));
        $preguntar('quién ha pedido el material')->assertJsonPath('respuesta', config('chatbot.material.personas'));

        foreach (['¿y cuándo acaba?', 'qué hay en la cola', 'qué certificados tienen material'] as $p) {
            $this->assertStringContainsString('ADGG0508: en marcha', $preguntar($p)->json('respuesta'), $p);
        }
        $this->assertStringContainsString('No encuentro un certificado', $preguntar('hay material de fontanería')->json('respuesta'));

        // Las demás personas autorizadas solo ven lo suyo.
        config(['agentes.abierto' => true]);
        $this->actingAs($this->usuario('academia', 2));
        $r = $preguntar('qué manuales hay');
        $this->assertSame(['ADGD0108'], array_column($r->json('tablas.0.filas'), 0));
        $this->assertStringNotContainsString('ADGG0508', $r->json('respuesta'));

        // Lo que no es del material sigue su camino.
        foreach (['horas del certificado de corte de materiales', 'manual de usuario de la web', 'quiero generar una factura', 'mantenimiento de material rodante', 'cómo me registro', 'módulos del certificado ADGG0508'] as $p) {
            $this->assertNull(app(\App\Services\MaterialDidactico::class)->responder($p), $p);
        }
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }

    public function test_la_espera_crece_con_lo_pendiente(): void
    {
        $this->assertSame(['más de 24 horas', 'más de 24 horas', 'más de 2 días', 'más de 4 días'], array_map([SolicitudMaterial::class, 'espera'], [0, 120, 220, 450]));
        config(['agentes.maximo_pendientes' => 3]);
        $this->actingAs($this->usuario('admin'));
        $this->getJson('/material/solicitudes')->assertJsonPath('cola.texto', 'No hay solicitudes por delante. Puede tardar más de 24 horas.');
        foreach ([null, 'MF0974_1'] as $parte) {
            $this->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material', 'parte' => $parte])->assertCreated();
        }
        $this->getJson('/material/solicitudes')->assertJsonPath('cola.texto', 'Hay 2 solicitudes por delante. Puede tardar más de 4 días, según lo que haya pendiente.');
        Mail::assertQueued(SolicitudMaterialMail::class, fn ($m) => $m->datos['corto'] === 'MF0974_1' && $m->datos['espera'] === 'más de 4 días');
    }

    public function test_un_fallo_avisa_solo_al_administrador_y_se_relanza(): void
    {
        $this->agentes("import sys\nsys.exit(1)\n");
        DB::table('users')->insert(['id' => 2, 'name' => 'Docente', 'email' => 'docente@example.com', 'rol' => 'profesor']);
        $s = SolicitudMaterial::create(['curso_id' => 1, 'tipo' => 'material', 'parte' => 'UF0510', 'estado' => 'pendiente', 'user_id' => 2]);
        $this->artisan('material:trabajar --una')->assertSuccessful();
        $this->assertSame('error', $s->fresh()->estado);
        Mail::assertQueued(FalloMaterialMail::class, 1);
        Mail::assertQueued(FalloMaterialMail::class, fn ($m) => $m->hasTo('prueba@example.com') && str_contains($m->render(), 'UF0510 (ADGG0508)'));
        Mail::assertNotQueued(SolicitudMaterialMail::class);

        $this->actingAs($this->usuario('profesor', 2))->post("/admin/solicitudes-material/{$s->id}/relanzar")->assertForbidden();
        $this->actingAs($this->usuario('admin'))->post("/admin/solicitudes-material/{$s->id}/relanzar")->assertSessionHas('success');
        $this->assertSame('pendiente', $s->fresh()->estado);
        $this->post("/admin/solicitudes-material/{$s->id}/relanzar")->assertSessionHas('error');
        $p = SolicitudMaterial::create(['curso_id' => 1, 'tipo' => 'presentacion', 'parte' => 'UF0510', 'estado' => 'error', 'user_id' => 1]);
        $this->post("/admin/solicitudes-material/{$p->id}/relanzar")->assertSessionHas('error');
    }

    public function test_comunicado_a_los_usuarios(): void
    {
        DB::table('users')->insert([
            ['id' => 2, 'name' => 'Ana', 'email' => 'ana@example.com', 'email_verified_at' => now(), 'sin_novedades' => false],
            ['id' => 3, 'name' => 'Luz', 'email' => 'luz@example.com', 'email_verified_at' => null, 'sin_novedades' => false],
            ['id' => 4, 'name' => 'Baja', 'email' => 'baja@example.com', 'email_verified_at' => now(), 'sin_novedades' => true],
        ]);
        $envio = ['asunto' => 'Felices fiestas', 'texto' => "Primera <b>línea</b>.\n\nMira https://redfpe.es/ayuda.", 'accion' => 'prueba'];
        $this->actingAs($this->usuario('profesor', 2))->post('/admin/comunicado', $envio)->assertForbidden();
        $this->actingAs($this->usuario('admin'))->post('/admin/comunicado', ['accion' => 'todos'])->assertSessionHasErrorsIn('comunicado', ['asunto', 'texto']);
        Mail::assertNothingQueued();

        $this->post('/admin/comunicado', $envio)->assertSessionHas('success');
        Mail::assertQueued(ComunicadoMail::class, 1);
        $this->post('/admin/comunicado', ['accion' => 'todos'] + $envio)->assertSessionHas('success');
        Mail::assertQueued(ComunicadoMail::class, 4); // la prueba y tres usuarios; quien se dio de baja, no
        Mail::assertNotQueued(ComunicadoMail::class, fn ($m) => $m->hasTo('baja@example.com'));
        $this->post('/admin/comunicado', ['accion' => 'todos'] + $envio)->assertSessionHas('error'); // repetido
        $this->post('/admin/comunicado', ['accion' => 'todos', 'verificados' => 1, 'asunto' => 'Otro'] + $envio)->assertSessionHas('success');
        Mail::assertQueued(ComunicadoMail::class, 6);

        $correo = Mail::queued(ComunicadoMail::class, fn ($m) => $m->hasTo('ana@example.com'))->first();
        $html = $correo->render();
        $this->assertStringContainsString('&lt;b&gt;línea&lt;/b&gt;', $html);
        $this->assertStringContainsString('<a href="https://redfpe.es/ayuda" style="color:#1D5B79;">https://redfpe.es/ayuda</a>.', $html);
        auth()->logout();
        $this->get($correo->baja)->assertOk()->assertSee('Darme de baja');
        $this->assertSame(0, (int) DB::table('users')->where('id', 2)->value('sin_novedades'));
        $this->post($correo->baja)->assertOk()->assertSee('no recibirás más novedades');
        $this->assertSame(1, (int) DB::table('users')->where('id', 2)->value('sin_novedades'));
        $this->get('/novedades/baja/3')->assertForbidden();
    }

    public function test_los_demas_no_pueden_solicitar(): void
    {
        $this->post('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material'])->assertRedirect('/login');
        $this->actingAs($this->usuario('profesor'))->getJson('/material/cursos/1/partes')->assertForbidden();
        $this->actingAs($this->usuario('profesor'))->postJson('/material/solicitudes', ['curso_id' => 1, 'tipo' => 'material'])->assertForbidden();
        $this->assertSame(0, DB::table('solicitudes_material')->count());
    }
}

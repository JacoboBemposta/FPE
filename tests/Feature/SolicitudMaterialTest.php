<?php

namespace Tests\Feature;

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
        Schema::create('users', function ($t) { $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); });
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
        DB::table('users')->insert(['id' => 1, 'name' => 'Prueba', 'email' => 'prueba@example.com']);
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

    private function usuario(string $rol): User
    {
        return (new User)->forceFill(['id' => 1, 'name' => 'Prueba', 'email' => 'prueba@example.com', 'rol' => $rol, 'email_verified_at' => now()]);
    }

    public function test_solo_el_administrador_ve_los_botones(): void
    {
        $this->get('/')->assertOk()->assertSee('Próximamente')->assertDontSee('Generar material didáctico');
        foreach (['academia', 'profesor', 'alumno'] as $rol) {
            $this->actingAs($this->usuario($rol))->get('/')->assertOk()->assertDontSee('Generar material didáctico');
        }
        $this->actingAs($this->usuario('admin'))->get('/')->assertOk()
            ->assertSee('Generar material didáctico')->assertSee('Generar presentación')
            ->assertSee('Administración y gestión')->assertDontSee('Familia sin cursos');
    }

    public function test_carga_los_certificados_y_guarda_la_solicitud_una_sola_vez(): void
    {
        $this->actingAs($this->usuario('admin'));
        $this->getJson('/admin/familias/1/cursos')->assertOk()->assertJsonFragment(['codigo' => 'ADGG0508']);
        $this->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'material'])->assertCreated();
        $this->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'material'])->assertOk();
        $this->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'presentacion'])->assertCreated();
        $this->assertSame(2, DB::table('solicitudes_material')->where('estado', 'pendiente')->count());
        $this->postJson('/admin/solicitudes-material', ['curso_id' => 99, 'tipo' => 'otro'])->assertUnprocessable()->assertJsonValidationErrors(['curso_id', 'tipo']);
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
        $this->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'material'])->assertCreated();
        $this->get('/admin/solicitudes-material/1/descargar')->assertNotFound();
        $this->artisan('material:trabajar --una')->assertSuccessful();
        $this->getJson('/admin/solicitudes-material')->assertOk()->assertJsonPath('0.estado', 'terminada');
        $this->get('/admin/solicitudes-material/1/descargar')->assertOk()->assertDownload('ADGG0508_Operaciones.zip');
        $this->actingAs($this->usuario('academia'))->get('/admin/solicitudes-material/1/descargar')->assertForbidden();
        $this->getJson('/admin/solicitudes-material')->assertForbidden();
    }

    public function test_el_trabajador_explica_los_errores(): void
    {
        $this->agentes("import json,sys; json.dump({'progreso':'2 de 28 temas','detalle':'el mismo fallo 3 veces'}, open('datos/estado.json','w')); sys.exit(1)");
        $this->actingAs($this->usuario('admin'));
        foreach (['presentacion', 'material'] as $tipo) {
            $this->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => $tipo])->assertCreated();
            $this->artisan('material:trabajar --una')->assertSuccessful();
        }
        $this->getJson('/admin/solicitudes-material')
            ->assertJsonPath('0.estado', 'error')->assertJsonPath('0.detalle', '2 de 28 temas · el mismo fallo 3 veces')
            ->assertJsonPath('1.estado', 'error')->assertJsonPath('1.detalle', 'Primero hay que generar el material didáctico de este certificado.');
    }

    public function test_se_puede_pedir_solo_un_modulo_o_una_unidad(): void
    {
        $c = $this->agentes("import sys; a=sys.argv; open('datos/orden.txt','a').write(' '.join(a[1:])+'\\n'); open('materiales/Administración y gestión/ADGG0508_Operaciones/ADGG0508_'+a[-1]+'.zip','w').write('zip')");
        $this->actingAs($this->usuario('admin'));
        $partes = $this->getJson('/admin/cursos/1/partes')->assertOk()->assertJsonCount(2)->json();
        $this->assertSame(['UF0510', 'UF0511'], array_column($partes[1]['unidades'], 'codigo'));

        $pedir = fn ($parte, $tipo = 'material') => $this->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => $tipo, 'parte' => $parte]);
        $pedir('MF0973_1')->assertCreated();
        $pedir('MF0973_1')->assertOk();
        $pedir('UF0510')->assertCreated();
        $pedir('MP0110')->assertUnprocessable();
        $pedir('UF9999')->assertUnprocessable()->assertJsonValidationErrors('parte');
        $this->artisan('material:trabajar --una')->assertSuccessful();
        $this->artisan('material:trabajar --una')->assertSuccessful();
        $this->assertSame("ADGG0508 --manuales --solo MF0973_1\nADGG0508 --manuales --solo UF0510\n", str_replace("\r", '', file_get_contents("$c/datos/orden.txt")));
        $this->getJson('/admin/solicitudes-material')->assertJsonPath('0.parte', 'UF0510')->assertJsonPath('0.estado', 'terminada');
        $this->get('/admin/solicitudes-material/2/descargar')->assertDownload('ADGG0508_UF0510.zip');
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
            $this->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => $tipo, 'parte' => 'UF0510'])->assertCreated();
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
        $pedir = fn ($parte) => $this->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'material', 'parte' => $parte]);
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

    public function test_los_demas_no_pueden_solicitar(): void
    {
        $this->post('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'material'])->assertRedirect('/login');
        $this->actingAs($this->usuario('profesor'))->getJson('/admin/cursos/1/partes')->assertForbidden();
        $this->actingAs($this->usuario('profesor'))->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'material'])->assertForbidden();
        $this->assertSame(0, DB::table('solicitudes_material')->count());
    }
}

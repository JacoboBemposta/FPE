<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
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
        Schema::create('users', fn ($t) => $t->id());
        Schema::create('familias_profesionales', function ($t) { $t->id(); $t->string('codigo'); $t->string('nombre'); $t->timestamps(); });
        Schema::create('cursos', function ($t) { $t->id(); $t->foreignId('familia_profesional_id'); $t->string('codigo'); $t->string('nombre'); $t->timestamps(); });
        Schema::create('curso_modulo', function ($t) { $t->id(); $t->foreignId('curso_id'); $t->foreignId('modulo_id'); });
        Schema::create('modulos', fn ($t) => $t->id());
        (require database_path('migrations/2026_12_28_000000_create_solicitudes_material_table.php'))->up();
        (require database_path('migrations/2026_12_28_100000_add_detalle_to_solicitudes_material.php'))->up();
        DB::table('users')->insert(['id' => 1]);
        DB::table('familias_profesionales')->insert([['id' => 1, 'codigo' => 'ADG', 'nombre' => 'Administración y gestión'], ['id' => 2, 'codigo' => 'VAC', 'nombre' => 'Familia sin cursos']]);
        DB::table('cursos')->insert(['id' => 1, 'familia_profesional_id' => 1, 'codigo' => 'ADGG0508', 'nombre' => 'Operaciones de grabación']);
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
        mkdir("$c/materiales/ADGG0508_Operaciones", 0777, true);
        file_put_contents("$c/vigilante.py", $programa);
        config(['agentes.carpeta' => $c, 'agentes.python' => PHP_OS_FAMILY === 'Windows' ? base_path('agentes/.venv/Scripts/python.exe') : 'python3']);

        return $c;
    }

    public function test_el_trabajador_procesa_la_solicitud_y_se_puede_descargar(): void
    {
        $this->agentes("open('materiales/ADGG0508_Operaciones/ADGG0508_Operaciones.zip','w').write('zip')");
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

    public function test_los_demas_no_pueden_solicitar(): void
    {
        $this->post('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'material'])->assertRedirect('/login');
        $this->actingAs($this->usuario('profesor'))->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'material'])->assertForbidden();
        $this->assertSame(0, DB::table('solicitudes_material')->count());
    }
}

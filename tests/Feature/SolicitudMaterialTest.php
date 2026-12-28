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

    public function test_los_demas_no_pueden_solicitar(): void
    {
        $this->post('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'material'])->assertRedirect('/login');
        $this->actingAs($this->usuario('profesor'))->postJson('/admin/solicitudes-material', ['curso_id' => 1, 'tipo' => 'material'])->assertForbidden();
        $this->assertSame(0, DB::table('solicitudes_material')->count());
    }
}

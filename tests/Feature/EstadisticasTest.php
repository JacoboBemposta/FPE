<?php

namespace Tests\Feature;

use Carbon\CarbonPeriod;
use App\Models\User;
use App\Services\EstadisticasMaterial;
use App\Services\EstadisticasWeb;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EstadisticasTest extends TestCase
{
    public function test_solo_se_miden_las_paginas_publicas_y_si_hay_identificador(): void
    {
        config(['services.cloudflare_analytics.token' => null]);
        $r = $this->get('/privacidad')->assertOk()->assertDontSee('cloudflareinsights');
        $this->assertStringNotContainsString('cloudflareinsights', $r->headers->get('Content-Security-Policy'));

        config(['services.cloudflare_analytics.token' => 'abc123']);
        $r = $this->get('/privacidad')->assertOk()->assertSee('data-cf-beacon=\'{"token":"abc123"}\'', false);
        $this->assertStringContainsString("script-src 'self' https://cdn.jsdelivr.net https://static.cloudflareinsights.com 'unsafe-inline'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("connect-src 'self' https://cloudflareinsights.com;", $r->headers->get('Content-Security-Policy'));

        $this->get('/password/reset/secreto?email=ana@example.com')->assertOk()->assertDontSee('data-cf-beacon', false);
        $this->get('/password/reset')->assertOk()->assertDontSee('data-cf-beacon', false);
    }

    private function configurar(): void
    {
        config(['cache.default' => 'array', 'services.cloudflare_analytics.cuenta' => 'cta', 'services.cloudflare_analytics.clave' => 'secreta']);
    }

    private function respuesta(): array
    {
        $g = fn ($valor, $vistas, $visitas) => ['count' => $vistas, 'sum' => ['visits' => $visitas], 'dimensions' => ['valor' => $valor]];

        return ['data' => ['viewer' => ['accounts' => [[
            // Llegan por semanas: las que haya se suman.
            'dias_0' => [$g(now('UTC')->toDateString(), 10, 3)],
            'dias_1' => [$g(now('UTC')->subDay()->toDateString(), 30, 12)],
            'anterior_0' => [['count' => 12, 'sum' => ['visits' => 6]]],
            'anterior_1' => [['count' => 8, 'sum' => ['visits' => 4]]],
            'paginas_0' => [$g('/<b>x</b>', 15, 5), $g('/', 5, 4)],
            'paginas_1' => [$g('/', 20, 6)],
            'origenes_0' => [$g('', 20, 9), $g('www.google.com', 20, 6), $g('redfpe.es', 9, 0)],
            'paises_0' => [$g('ES', 40, 15)],
            'dispositivos_0' => [$g('mobile', 30, 10), $g('desktop', 10, 5)],
        ]]]], 'errors' => null];
    }

    public function test_lee_las_visitas_de_cloudflare(): void
    {
        config(['services.cloudflare_analytics.cuenta' => null, 'services.cloudflare_analytics.clave' => null]);
        $this->assertNull(app(EstadisticasWeb::class)->resumen(7));

        $this->configurar();
        Http::fake(['api.cloudflare.com/*' => Http::response($this->respuesta())]);
        $r = app(EstadisticasWeb::class)->resumen(7);
        $this->assertSame([15, 40, 10, 7], [$r['visitas'], $r['vistas'], $r['anterior'], count($r['serie'])]);
        $this->assertSame([0, 12, 3], array_column(array_slice($r['serie'], -3), 'visitas'));
        $this->assertSame(['Directo o desconocido', 'www.google.com'], array_column($r['origenes'], 'nombre'));
        $this->assertSame(['Móvil', 'Ordenador'], array_column($r['dispositivos'], 'nombre'));
        $this->assertSame([['nombre' => 'Inicio', 'total' => 25], ['nombre' => '/<b>x</b>', 'total' => 15]], $r['paginas']);

        // Treinta días son cinco consultas de una semana como mucho: con más, Cloudflare solo da una muestra.
        app(EstadisticasWeb::class)->resumen(30);
        Http::assertSent(function ($p) {
            preg_match_all('/(dias|anterior)_\d: \w+\(.*?date_geq: "(.*?)", date_leq: "(.*?)"/', $p['query'], $m, PREG_SET_ORDER);
            $dias = array_merge(...array_map(fn ($x) => array_map(fn ($d) => $d->toDateString(), CarbonPeriod::create($x[2], $x[3])->toArray()), $m));

            return count($m) === 10 && count($dias) === 60 && count(array_unique($dias)) === 60 && max($dias) === now('UTC')->toDateString();
        });

        app(EstadisticasWeb::class)->resumen(7);
        Http::assertSentCount(2);
        Http::assertSent(fn ($p) => $p->hasHeader('Authorization', 'Bearer secreta') && $p['variables'] === ['cuenta' => 'cta'] && substr_count($p['query'], '{') === substr_count($p['query'], '}'));
    }

    public function test_un_fallo_de_cloudflare_no_rompe_la_pagina_ni_se_guarda(): void
    {
        $this->configurar();
        Http::fakeSequence()->push(['data' => null, 'errors' => [['message' => 'not authorized']]])->push('', 500)->push($this->respuesta());
        $this->assertArrayHasKey('error', app(EstadisticasWeb::class)->resumen(7));
        $this->assertArrayHasKey('error', app(EstadisticasWeb::class)->resumen(7));
        $this->assertSame(15, app(EstadisticasWeb::class)->resumen(7)['visitas']);
    }

    public function test_el_panel_muestra_las_visitas_solo_al_administrador(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array']);
        DB::purge('sqlite');
        Schema::create('users', function ($t) { $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); $t->string('rol')->nullable(); $t->boolean('activo')->default(true); $t->timestamp('email_verified_at')->nullable(); $t->timestamps(); });
        Schema::create('emails_enviados', function ($t) { $t->id(); $t->integer('remitente_id'); $t->string('destinatario_email'); $t->string('contexto'); $t->string('status'); $t->timestamp('created_at'); });
        Schema::create('solicitudes_material', function ($t) { $t->id(); $t->string('estado'); });
        DB::table('users')->insert(['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com', 'rol' => 'admin', 'email_verified_at' => now(), 'created_at' => now()]);
        DB::table('emails_enviados')->insert(['remitente_id' => 1, 'destinatario_email' => 'ana@example.com', 'contexto' => 'comunicado', 'status' => 'sent', 'created_at' => now()]);
        $this->configurar();
        Http::fake(['api.cloudflare.com/*' => Http::response($this->respuesta())]);

        $this->actingAs(User::find(1))->get('/admin/stats?dias=7')->assertOk()
            ->assertSee('Visitas por día')->assertSee('www.google.com')->assertSee('+50 %')->assertDontSee('<b>x</b>', false)
            ->assertSee('Comunicado')->assertSee('Todavía no hay suscripciones');
        $this->actingAs(User::find(1))->get('/admin/stats?dias=999')->assertOk()->assertSee('Frente a los 30 días previos')->assertDontSee('Página 1 de');

        DB::table('emails_enviados')->insert(array_map(fn ($i) => ['remitente_id' => 1, 'destinatario_email' => "u$i@example.com", 'contexto' => 'comunicado', 'status' => 'sent', 'created_at' => now()->subDays($i)], range(1, 11)));
        $this->get('/admin/stats?dias=7')->assertSee('Página 1 de 2')->assertSee('u9@example.com')->assertDontSee('u10@example.com')
            ->assertSee('dias=7&amp;correos=2#registro-correos', false)->assertDontSee('Quién recibe más correos');
        $this->get('/admin/stats?dias=7&correos=2')->assertOk()->assertSee('Página 2 de 2')->assertSee('u11@example.com')->assertDontSee('u9@example.com');

        $this->assertNotSame(200, $this->actingAs((new User)->forceFill(['id' => 2, 'rol' => 'profesor', 'email_verified_at' => now()]))->get('/admin/stats')->status());
    }

    private function manual(string $certificado, string $modulo, string $codigo, array $mas = []): array
    {
        return [...['certificado' => $certificado, 'certificado_nombre' => "Certificado $certificado", 'modulo' => $modulo, 'modulo_nombre' => "Nombre de $modulo", 'codigo' => $codigo, 'nombre' => "Nombre de $codigo",
            'horas' => 30, 'terminado' => '2026-12-28 20:00:00', 'temas' => 2, 'apartados' => 12, 'palabras' => 9000,
            'cobertura' => ['contenidos' => ['cubiertos' => 17, 'total' => 17], 'criterios' => ['cubiertos' => 5, 'total' => 6]], 'incompletos' => ['CE2.1 <b>Identificar</b>'],
            'corregidos' => 14, 'comentarios' => 20, 'sin_comprobar' => 0,
            'tiempo' => ['total' => 7200, 'fases' => ['redaccion' => 1200, 'programa' => 0, 'revision' => 6000, 'repaso' => 0, 'otros' => 0], 'veces' => 4]], ...$mas];
    }

    public function test_el_panel_reune_los_manuales_por_certificado_modulo_y_unidad(): void
    {
        $raiz = sys_get_temp_dir() . '/redfpe-est-' . uniqid();
        config(['agentes.carpeta' => $raiz]);
        $this->assertSame([], app(EstadisticasMaterial::class)->certificados());

        foreach ([$this->manual('MAPN0109', 'MF0733_1', 'UF0794'), $this->manual('MAPN0109', 'MF0733_1', 'UF0795', ['tiempo' => null]),
            $this->manual('ADGG0508', 'MF0973_1', 'MF0973_1', ['terminado' => '2026-12-27 10:00:00'])] as $m) {
            @mkdir("$raiz/datos/estadisticas/{$m['certificado']}", 0777, true);
            file_put_contents("$raiz/datos/estadisticas/{$m['certificado']}/{$m['codigo']}.json", json_encode($m));
        }
        file_put_contents("$raiz/datos/estadisticas/ADGG0508/roto.json", '{"certificado":');

        $c = app(EstadisticasMaterial::class)->certificados();
        $html = view('admin.partials.manuales', ['manuales' => $c, 'n' => fn ($v) => number_format($v, 0, ',', '.')])->render();
        \Illuminate\Support\Facades\File::deleteDirectory($raiz);

        $this->assertSame(['MAPN0109', 'ADGG0508'], array_column($c, 'codigo'));
        $d = $c[0]['modulos'][0]['datos'];
        $this->assertSame([2, 18000, 28, 34, 7200, 1, 3], [$d['manuales'], $d['palabras'], $d['corregidos'], $d['cobertura']['contenidos']['total'], $d['segundos'], $d['sin_tiempo'], $d['interrumpido']]);
        $this->assertSame(['UF0794', 'UF0795'], array_column($c[0]['modulos'][0]['unidades'], 'codigo'));
        $this->assertSame([], $c[1]['modulos'][0]['unidades']);
        $this->assertStringContainsString('data-ficha="MAPN0109/MF0733_1/UF0794"', $html);
        $this->assertStringContainsString('2 h 0 min', $html);
        $this->assertStringContainsString('UF0794: CE2.1 &lt;b&gt;Identificar', $html);
        $this->assertStringNotContainsString('<b>Identificar', $html);
    }
}

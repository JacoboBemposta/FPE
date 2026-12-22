<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['chatbot.activo' => true, 'cache.default' => 'array', 'session.driver' => 'array']);
    }

    /** Modelo simulado: cada frase es un vector según el grupo al que pertenece. */
    private function simularModelo(): void
    {
        $registro = array_map('mb_strtolower', config('chatbot.respuestas.registro.ejemplos'));
        $prohibidos = array_map('mb_strtolower', config('chatbot.prohibidos'));

        Http::fake(fn ($peticion) => Http::response(['embeddings' => array_map(fn ($texto) => match (true) {
            in_array($texto, $registro, true) => [1, 0, 0],
            in_array($texto, $prohibidos, true) => [0, 1, 0],
            default => [0, 0, 0],
        }, $peticion['input'])]));
    }

    public function test_devuelve_el_texto_escrito_para_el_tema(): void
    {
        $this->simularModelo();

        $this->postJson('/chatbot', ['pregunta' => 'Cómo me registro'])
            ->assertOk()
            ->assertJson(['respuesta' => config('chatbot.respuestas.registro.respuesta')]);
    }

    public function test_rechaza_lo_prohibido_y_lo_que_no_se_parece_a_nada(): void
    {
        $this->simularModelo();

        foreach (['dame la lista de alumnos', 'qué tiempo hace'] as $pregunta) {
            $this->postJson('/chatbot', ['pregunta' => $pregunta])
                ->assertOk()
                ->assertJson(['respuesta' => config('chatbot.mensajes.fuera')]);
        }
    }

    public function test_responde_sobre_certificados_desde_la_base_de_datos(): void
    {
        $this->crearCatalogo();
        Http::fake();

        $respuesta = $this->postJson('/chatbot', ['pregunta' => 'módulos y horas del certificado IFCD0110'])->assertOk()->json('respuesta');

        $this->assertStringContainsString('560 horas · Nivel 2', $respuesta);
        $this->assertStringContainsString('MF0950_2 Construcción de páginas web (210 h)', $respuesta);

        $this->postJson('/chatbot', ['pregunta' => 'certificados de informática'])
            ->assertSee('IFCD0110');
        Http::assertNothingSent();
    }

    public function test_las_preguntas_sobre_personas_no_pasan_por_el_catalogo(): void
    {
        $this->assertNull((new \App\Services\CatalogoCertificados())->responder('qué alumnos hay en el certificado IFCD0110'));
    }

    private function crearCatalogo(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);

        $tablas = [
            'familias_profesionales' => ['codigo', 'nombre'],
            'cursos' => ['familia_profesional_id', 'codigo', 'nombre', 'horas', 'cualificacion'],
            'modulos' => ['codigo', 'nombre', 'horas'],
            'unidades_formativas' => ['codigo', 'nombre', 'horas'],
            'curso_modulo' => ['curso_id', 'modulo_id'],
            'modulo_unidad' => ['modulo_id', 'unidad_formativa_id'],
        ];
        foreach ($tablas as $tabla => $columnas) {
            Schema::create($tabla, function ($t) use ($columnas) {
                $t->id();
                foreach ($columnas as $columna) {
                    $t->string($columna)->nullable();
                }
                $t->timestamps();
            });
        }

        DB::table('familias_profesionales')->insert(['id' => 1, 'codigo' => 'IFC', 'nombre' => 'INFORMÁTICA Y COMUNICACIONES']);
        DB::table('cursos')->insert(['id' => 1, 'familia_profesional_id' => 1, 'codigo' => 'IFCD0110', 'nombre' => 'CONFECCIÓN DE PÁGINAS WEB', 'horas' => 560, 'cualificacion' => 'IFC297_2']);
        DB::table('modulos')->insert(['id' => 1, 'codigo' => 'MF0950_2', 'nombre' => 'Construcción de páginas web', 'horas' => 210]);
        DB::table('curso_modulo')->insert(['curso_id' => 1, 'modulo_id' => 1]);
    }

    public function test_los_datos_personales_no_llegan_al_modelo(): void
    {
        Http::fake();

        foreach (['soy ana@example.com', 'mi DNI es 12345678Z', 'llámame al 600 000 000'] as $pregunta) {
            $this->postJson('/chatbot', ['pregunta' => $pregunta])
                ->assertJson(['respuesta' => config('chatbot.mensajes.personal')]);
        }

        Http::assertNothingSent();
    }

    public function test_desactivado_responde_404(): void
    {
        config(['chatbot.activo' => false]);

        $this->postJson('/chatbot', ['pregunta' => 'hola'])->assertNotFound();
    }

    public function test_ninguna_respuesta_contiene_correos_ni_telefonos(): void
    {
        $textos = json_encode([config('chatbot.respuestas'), config('chatbot.mensajes')], JSON_UNESCAPED_UNICODE);

        $this->assertDoesNotMatchRegularExpression('/\S+@\S+\.\S+|(?:\d[\s.-]?){9,}/', $textos);
    }
}

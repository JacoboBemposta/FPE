<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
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

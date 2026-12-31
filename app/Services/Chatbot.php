<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Asistente de respuestas cerradas. El modelo solo compara la pregunta con
 * frases de ejemplo y el texto sale de config/chatbot.php. Las preguntas sobre el catálogo las
 * resuelve CatalogoCertificados, y las del material didáctico, MaterialDidactico. No guarda las preguntas.
 */
class Chatbot
{
    private const NINGUNA = 'ninguna';

    public function responder(string $pregunta): array
    {
        if ($this->contieneDatosPersonales($pregunta)) {
            return $this->mensaje('personal');
        }

        try {
            $material = app(MaterialDidactico::class)->responder($pregunta);
        } catch (\Throwable $e) {
            logger()->warning('Chatbot sin material: '.get_class($e));

            return $this->mensaje('error');
        }
        if ($material !== null) {
            return $material + ['enlace' => null];
        }

        // Catálogo de certificados: se responde desde la base de datos, sin modelo.
        try {
            $catalogo = app(CatalogoCertificados::class)->responder($pregunta);
        } catch (\Throwable $e) {
            logger()->warning('Chatbot sin catálogo: '.get_class($e));
            $catalogo = null;
        }

        if ($catalogo !== null) {
            return $catalogo + ['enlace' => null];
        }

        // Una sola inferencia a la vez para no dejar sin CPU a la web.
        $lock = Cache::lock('chatbot', (int) config('chatbot.timeout'));
        if (! $lock->get()) {
            return $this->mensaje('ocupado');
        }

        try {
            $id = $this->clasificar($pregunta);
        } catch (\Throwable $e) {
            // Sin el texto de la excepción: podría incluir la pregunta.
            logger()->warning('Chatbot no disponible: '.get_class($e));

            return $this->mensaje('error');
        } finally {
            $lock->release();
        }

        $entrada = config('chatbot.respuestas')[$id] ?? null;

        if ($entrada === null) {
            return $this->mensaje('fuera');
        }

        if ($id === 'material') {
            try {
                return app(MaterialDidactico::class)->contestar($pregunta) + ['enlace' => null];
            } catch (\Throwable $e) {
                logger()->warning('Chatbot sin material: '.get_class($e));

                return $this->mensaje('error');
            }
        }

        return [
            'respuesta' => $entrada['respuesta'],
            'enlace' => $entrada['enlace'] ? route($entrada['enlace']) : null,
        ];
    }

    private function contieneDatosPersonales(string $texto): bool
    {
        return preg_match('/[^\s@]+@[^\s@]+\.[^\s@]+/u', $texto)          // correo
            || preg_match('/\b[XYZ]?[\s.-]?\d{7,8}[\s.-]?[A-Z]\b/i', $texto) // DNI / NIE
            || preg_match('/(?:\d[\s.-]?){9,}/', $texto);                  // teléfono, cuentas
    }

    /** Tema cuyo ejemplo más se parece a la pregunta, o "ninguna". */
    private function clasificar(string $pregunta): string
    {
        $vector = $this->vectores([mb_strtolower($pregunta)])[0];
        $mejor = [self::NINGUNA, (float) config('chatbot.umbral')];
        $prohibido = 0.0;

        foreach ($this->vectoresDeEjemplos() as [$id, $ejemplo]) {
            $parecido = array_sum(array_map(fn ($a, $b) => $a * $b, $vector, $ejemplo));

            if ($id === self::NINGUNA) {
                $prohibido = max($prohibido, $parecido);
            } elseif ($parecido >= $mejor[1]) {
                $mejor = [$id, $parecido];
            }
        }

        // Ante la duda entre un tema y una frase prohibida, se rechaza.
        return $prohibido >= $mejor[1] ? self::NINGUNA : $mejor[0];
    }

    private function vectoresDeEjemplos(): array
    {
        $frases = [];
        foreach (config('chatbot.respuestas') as $id => $entrada) {
            foreach ($entrada['ejemplos'] as $frase) {
                $frases[] = [$id, mb_strtolower($frase)];
            }
        }
        foreach (config('chatbot.prohibidos') as $frase) {
            $frases[] = [self::NINGUNA, mb_strtolower($frase)];
        }

        $clave = 'chatbot:ejemplos:'.md5(config('chatbot.modelo').json_encode($frases));

        return Cache::rememberForever($clave, fn () => array_map(
            fn ($frase, $vector) => [$frase[0], $vector],
            $frases,
            $this->vectores(array_column($frases, 1)),
        ));
    }

    /** Vectores normalizados de cada texto. */
    private function vectores(array $textos): array
    {
        return Http::timeout((int) config('chatbot.timeout'))
            ->connectTimeout(3)
            ->post(rtrim(config('chatbot.url'), '/').'/api/embed', [
                'model' => config('chatbot.modelo'),
                'input' => $textos,
                'keep_alive' => -1,
            ])
            ->throw()
            ->json('embeddings');
    }

    private function mensaje(string $clave): array
    {
        return [
            'respuesta' => config("chatbot.mensajes.{$clave}"),
            'enlace' => in_array($clave, ['fuera', 'error'], true) ? route('ayuda') : null,
        ];
    }
}

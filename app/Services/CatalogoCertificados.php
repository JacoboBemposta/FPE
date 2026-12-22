<?php

namespace App\Services;

use App\Models\Curso;
use App\Models\FamiliaProfesional;
use App\Models\Modulo;
use App\Models\UnidadFormativa;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Respuestas sobre el catálogo oficial, montadas con datos de la base de datos.
 * Solo consulta familias, certificados (tabla "cursos"), módulos y unidades:
 * nunca usuarios, alumnos ni cursos de academias. No usa el modelo.
 */
class CatalogoCertificados
{
    private const MAXIMO = 40;

    /** Palabras que sacan la pregunta del catálogo: hablan de personas o cuentas. */
    private const PERSONAS = '/\b(alumn|docente|profesor|usuario|matricul|nota|calificaci|correo|email|telefono|dni|contrasena|academia)/';

    /** Palabras de la pregunta que no sirven para buscar un nombre. */
    private const RELLENO = [
        'a', 'al', 'algun', 'alguna', 'certificado', 'certificados', 'certificacion', 'profesionalidad', 'profesional', 'profesionales',
        'familia', 'familias', 'curso', 'cursos', 'modulo', 'modulos', 'unidad', 'unidades', 'formativa', 'formativas', 'formativo', 'formativos',
        'hora', 'horas', 'duracion', 'dura', 'duran', 'cuanto', 'cuantos', 'cuanta', 'cuantas', 'que', 'cual', 'cuales', 'como', 'es', 'son',
        'hay', 'tiene', 'tienen', 'contiene', 'incluye', 'compone', 'componen', 'forman', 'de', 'del', 'la', 'las', 'el', 'los', 'en', 'un', 'una',
        'unos', 'unas', 'y', 'o', 'para', 'por', 'con', 'sobre', 'se', 'me', 'mi', 'su', 'sus', 'dime', 'dame', 'quiero', 'saber', 'ver', 'lista',
        'listado', 'existen', 'existe', 'disponibles', 'disponible', 'nombre', 'codigo', 'area', 'sector', 'rama', 'catalogo', 'total', 'informacion',
        'redfpe', 'web', 'muestra', 'muestrame', 'ensename', 'explica', 'explicas', 'explicame', 'eso', 'esto', 'puedo', 'hacer', 'estudiar', 'relacionados', 'tipo', 'tipos',
    ];

    /** Devuelve el texto de la respuesta, o null si la pregunta no es del catálogo. */
    public function responder(string $pregunta): ?string
    {
        $texto = $this->normalizar($pregunta);

        if (preg_match(self::PERSONAS, $texto)) {
            return null;
        }

        if ($porCodigo = $this->porCodigo($texto)) {
            return $porCodigo;
        }

        $nombraCatalogo = (bool) preg_match('/\b(certificad|modulo|unidad|unidades|familia|curso)/', $texto);
        $pideDuracion = (bool) preg_match('/\b(horas?|duracion|duran?)\b/', $texto);

        if (! $nombraCatalogo && ! $pideDuracion) {
            return null;
        }

        $claves = $this->claves($texto);

        if ($claves === []) {
            return $this->general($texto);
        }

        $familia = $this->familia($claves);
        if ($familia) {
            return $this->fichaFamilia($familia);
        }

        // En plural se piden todos los que coincidan, no solo el de nombre exacto.
        $certificados = $this->buscarCertificados($claves, ! preg_match('/\b(certificados|cursos)\b/', $texto));

        if ($certificados->count() === 1) {
            return $this->fichaCertificado($certificados->first(), $texto);
        }

        if ($certificados->count() > 1) {
            return "He encontrado {$certificados->count()} certificados. Pregúntame por el código del que te interese:\n"
                .$this->lista($certificados);
        }

        // Sin coincidencias: solo se contesta si la pregunta hablaba claramente del catálogo.
        return preg_match('/\b(modulo|unidad formativa|unidades formativas|familia profesional|horas|duracion)/', $texto)
            ? 'No encuentro eso en el catálogo. Prueba con el código (por ejemplo, IFCD0110) o con el nombre de la familia profesional.'
            : null;
    }

    /** Preguntas sin ningún nombre concreto: totales y lista de familias. */
    private function general(string $texto): ?string
    {
        $cuantos = (bool) preg_match('/\b(cuant[oa]s|numero|total)\b/', $texto);
        $cuales = (bool) preg_match('/\b(cuales|que|lista|listado|dime|muestra|muestrame)\b/', $texto);
        $definicion = (bool) preg_match('/\b(que es|que son|que significa|para que sirven?)\b/', $texto);

        if ($definicion) {
            return null; // la definición está escrita en config/chatbot.php
        }

        if (str_contains($texto, 'familia') && ($cuantos || $cuales)) {
            $familias = FamiliaProfesional::orderBy('nombre')->get(['codigo', 'nombre']);

            return "Hay {$familias->count()} familias profesionales:\n"
                .$familias->map(fn ($f) => "• {$f->nombre} ({$f->codigo})")->implode("\n");
        }

        if ($cuantos && preg_match('/\bmodulos?\b/', $texto)) {
            return 'El catálogo tiene '.Modulo::distinct()->count('codigo').' módulos formativos distintos. Pregúntame por un certificado para ver los suyos.';
        }

        if ($cuantos && preg_match('/\bunidad(es)?\b/', $texto)) {
            return 'El catálogo tiene '.UnidadFormativa::distinct()->count('codigo').' unidades formativas distintas. Pregúntame por un certificado para ver las suyas.';
        }

        if (str_contains($texto, 'certificad') && ($cuantos || $cuales)) {
            return 'El catálogo tiene '.Curso::count().' certificados de profesionalidad en '.FamiliaProfesional::count()
                .' familias profesionales. Pregúntame, por ejemplo, «certificados de informática».';
        }

        return null;
    }

    private function porCodigo(string $texto): ?string
    {
        if (preg_match('/\b(uf\d{4})\b/', $texto, $m)) {
            $unidad = UnidadFormativa::with('modulo')->where('codigo', strtoupper($m[1]))->first();

            return $unidad
                ? "{$unidad->codigo} · {$unidad->nombre}\nDuración: {$unidad->horas} horas."
                    .($unidad->modulo->isNotEmpty() ? "\nPertenece a:\n".$this->lista($unidad->modulo->unique('codigo'), false) : '')
                : "No encuentro la unidad formativa {$m[1]} en el catálogo.";
        }

        if (preg_match('/\b(mf\d{4}_\d)\b/', $texto, $m)) {
            $modulos = Modulo::with(['unidades', 'cursos'])->where('codigo', strtoupper($m[1]))->get();
            if ($modulos->isEmpty()) {
                return 'No encuentro el módulo '.strtoupper($m[1]).' en el catálogo.';
            }
            $modulo = $modulos->first();
            $unidades = $modulos->flatMap->unidades->unique('codigo');
            $cursos = $modulos->flatMap->cursos->unique('codigo');

            return "{$modulo->codigo} · {$modulo->nombre}\nDuración: {$modulo->horas} horas."
                .($unidades->isNotEmpty() ? "\nUnidades formativas:\n".$this->lista($unidades) : '')
                .($cursos->isNotEmpty() ? "\nCertificados que lo incluyen:\n".$this->lista($cursos) : '');
        }

        if (preg_match('/\b([a-z]{4}\d{4})\b/', $texto, $m)) {
            $curso = Curso::where('codigo', strtoupper($m[1]))->first();

            return $curso
                ? $this->fichaCertificado($curso, $texto)
                : 'No encuentro el certificado '.strtoupper($m[1]).' en el catálogo.';
        }

        return null;
    }

    private function fichaCertificado(Curso $curso, string $texto): string
    {
        $curso->load(['FamiliaProfesional', 'modulos.unidades']);
        $nivel = preg_match('/_(\d)$/', (string) $curso->cualificacion, $m) ? " · Nivel {$m[1]}" : '';
        $conUnidades = (bool) preg_match('/\bunidad(es)?\b/', $texto);

        $ficha = "{$curso->codigo} · {$curso->nombre}\nDuración: {$curso->horas} horas{$nivel}."
            .($curso->FamiliaProfesional ? "\nFamilia: {$curso->FamiliaProfesional->nombre}." : '');

        foreach ($curso->modulos->unique('codigo')->sortBy('codigo') as $i => $modulo) {
            $ficha .= "\n• {$modulo->codigo} {$modulo->nombre} ({$modulo->horas} h)";
            if ($conUnidades) {
                foreach ($modulo->unidades->unique('codigo') as $unidad) {
                    $ficha .= "\n    – {$unidad->codigo} {$unidad->nombre} ({$unidad->horas} h)";
                }
            }
        }

        return $ficha;
    }

    private function fichaFamilia(FamiliaProfesional $familia): string
    {
        $cursos = $familia->cursos()->orderBy('codigo')->get();

        return "La familia {$familia->nombre} tiene {$cursos->count()} certificados:\n".$this->lista($cursos);
    }

    private function lista(Collection $elementos, bool $horas = true): string
    {
        $lineas = $elementos->take(self::MAXIMO)
            ->map(fn ($e) => "• {$e->codigo} {$e->nombre}".($horas ? " ({$e->horas} h)" : ''))
            ->implode("\n");
        $resto = $elementos->count() - self::MAXIMO;

        return $resto > 0 ? "{$lineas}\n…y {$resto} más." : $lineas;
    }

    /** La familia cuyo nombre contiene todas las palabras buscadas, si es solo una. */
    private function familia(array $claves): ?FamiliaProfesional
    {
        $familias = FamiliaProfesional::all()->filter(function ($familia) use ($claves) {
            if (count($claves) === 1 && $claves[0] === strtolower($familia->codigo)) {
                return true;
            }

            return $this->contieneTodas($familia->nombre, $claves);
        });

        return $familias->count() === 1 ? $familias->first() : null;
    }

    private function buscarCertificados(array $claves, bool $preferirExacto): Collection
    {
        $todos = Curso::orderBy('codigo')->get()->filter(fn ($curso) => $this->contieneTodas($curso->nombre, $claves));

        // Si se ha escrito el nombre completo de uno, es ese.
        $exactos = $todos->filter(fn ($curso) => count($this->claves($this->normalizar($curso->nombre))) === count($claves));

        return $preferirExacto && $exactos->count() === 1 ? $exactos->values() : $todos->values();
    }

    private function contieneTodas(string $nombre, array $claves): bool
    {
        $palabras = $this->claves($this->normalizar($nombre));

        return array_diff($claves, $palabras) === [];
    }

    /** Palabras con significado, sin plural. */
    private function claves(string $texto): array
    {
        preg_match_all('/[a-z0-9]+/', $texto, $m);

        return array_values(array_unique(array_map(
            fn ($p) => strlen($p) > 4 ? preg_replace('/(es|s)$/', '', $p) : $p,
            array_diff($m[0], self::RELLENO),
        )));
    }

    private function normalizar(string $texto): string
    {
        return Str::lower(Str::ascii($texto));
    }
}

<?php

namespace App\Services;

use App\Models\Curso;
use App\Models\SolicitudMaterial;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Respuestas del asistente sobre el material didáctico: qué está hecho, qué falta, cuánto tarda y cómo se genera y se revisa.
 * Los estados salen de las solicitudes y de los borradores; los textos fijos, de config/chatbot.php. No usa el modelo.
 * Solo contesta a quien puede pedir material, y cada persona ve lo suyo; el administrador, todo. Nunca dice quién pidió algo.
 */
class MaterialDidactico
{
    private const CODIGO = '/\b([a-z]{4}\d{4}|mf\d{4}(?:_\d)?|uf\d{4})\b/';

    /** Palabras que se quitan antes de buscar el nombre de un certificado en la pregunta. */
    private const COMUNES = '/\b(material\w*|didactic\w*|manual\w*|temario\w*|tema|temas|presentacion\w*|diapositiva\w*|borrador\w*|contenido\w*|gener\w*|redact\w*|revis\w*|termin\w*|acab\w*'
        . '|falt\w*|pendiente\w*|solicit\w*|cola|cuando|estar\w*|esta|estan|estado|hecho\w*|list[oa]s?|ya|va|van|tard\w*|tiempo\w*|aproximad\w*|queda\w*|hoy|si|descarg\w*|proceso|ahora)\b/';

    /** La respuesta, o null si la pregunta no es del material didáctico. */
    public function responder(string $pregunta): ?array
    {
        $t = Str::lower(Str::ascii($pregunta));

        return $this->esDelMaterial($t) ? $this->contestar($t) : null;
    }

    /** Para una pregunta que ya se sabe que es del material, aunque no lo nombre. */
    public function contestar(string $pregunta): array
    {
        $t = Str::lower(Str::ascii($pregunta));
        if (! Gate::allows('solicitar-material')) {
            return $this->texto(config('chatbot.respuestas.material.respuesta'));
        }

        $es = fn (string $patron) => (bool) preg_match("/{$patron}/", $t);
        $tiempo = $es('\b(cuando|cuanto (tiempo|tarda|falta|queda)|tardan?|tardais|tiempos?|plazos?|a que hora|duracion)\b');

        return match (true) {
            $es('\bquien(es)?\b.*\b(pid|ped|solicit|encarg|descarg)') => $this->texto(config('chatbot.material.personas')),
            $es(trim(self::CODIGO, '/')) => $this->porCodigo($t),
            $es('\brevis') && $es('\b(como|quien|quienes|proceso|procesos|pasos|consiste|que es|que significa|en que|funciona|explica\w*)\b') => $this->texto($this->revision()),
            ! $tiempo && $es('\b(fiable|fiar|confiar|errores|usar|utilizar|imprimir)\b') => $this->texto(config('chatbot.material.uso')),
            ! $tiempo && $es('\b(como|donde|puedo|quiero)\b.*\b(pid|ped|solicit|descarg|consig|recib)') => $this->texto(config('chatbot.material.pedir')),
            ! $tiempo && $es('\b(como|proceso|procesos|pasos|funciona|explica\w*)\b.*\b(gener|hace|redact|cre|elabor|funciona)|\bproceso') => $this->texto(config('chatbot.material.proceso')),
            ($porNombre = $this->porNombre($t)) !== null => $porNombre,
            $tiempo => $this->tiempos(),
            default => $this->resumen($t, preg_match('/\b(material(es)?|manual(es)?|temarios?) (de|del|sobre)\b/', $t) && app(CatalogoCertificados::class)->nombra(preg_replace(self::COMUNES, ' ', $t))),
        };
    }

    private function esDelMaterial(string $t): bool
    {
        // «manual de usuario», «revisar mi solicitud de información»: son de la web, no de los agentes.
        if (preg_match('/\b(manual(es)? de (uso|usuario|la web|ayuda)|curriculum|cv|candidatura|matricul\w*|nota|notas|calificacion\w*|contrasena|perfil|cuenta|informe de|facturas?|claves?)\b/', $t)) {
            return false;
        }
        if (preg_match('/\b(material(es)? didacticos?|manual(es)?|temarios?|gener(a|an|ar|ado|ada|ados|adas|ando|acion|aciones|ais)|redact\w+|revis(ion|iones|ado|ada|ados|adas|ar|a|an|ais|ando|or|ores))\b/', $t)) {
            return true;
        }
        // La cola, «¿cuándo acaba?» a secas y «certificados con material».
        if (preg_match('/\b(la|en) cola\b|^\W*(y |entonces )?(cuando|a que hora|cuanto) (acaban?|terminan?|falta|queda|tardan?)\W*$|\b(tienen?|con|sin|hay|falta) (el |su )?material\b(?! rodante)/', $t)) {
            return true;
        }
        $materia = preg_match('/\b(material(es)?|presentacion(es)?|diapositivas?|borrador(es)?)\b/', $t);
        // Hay certificados con «materiales» en el nombre: si la palabra va detrás de «certificado…», o se piden horas, es del catálogo.
        if ($materia && ! preg_match('/\b(certificad|modulo|familia|curso|unidad)\w*\b.*\bmaterial|\bhoras?\b|\b(corte|ensamblaje|ensayos?|control) de material|\bmaterial rodante/', $t)) {
            return true;
        }

        return preg_match(self::CODIGO, $t)
            && preg_match('/\b(cuando|falta|faltan|termin\w+|acab\w+|estado|pendientes?|list[oa]|hech[oa]|solicitad[oa]|cola|tarda\w*|descarg\w*|como va)\b/', $t);
    }

    /** Lo que puede ver quien pregunta. */
    private function solicitudes(): Collection
    {
        $usuario = auth()->user();

        return SolicitudMaterial::with('curso')->where('tipo', 'material')
            ->when($usuario->rol !== 'admin', fn ($c) => $c->where('user_id', $usuario->id))->orderBy('id')->get();
    }

    private function porCodigo(string $t): array
    {
        preg_match(self::CODIGO, $t, $m);
        $codigo = Str::upper($m[1]);
        $solicitudes = $this->solicitudes();

        if (! preg_match('/^(MF|UF)\d{4}(_\d)?$/', $codigo)) {
            $curso = Curso::where('codigo', $codigo)->first();

            return $curso ? $this->ficha($curso, $solicitudes) : $this->texto("No encuentro el certificado {$codigo} en el catálogo.");
        }

        $lineas = [];
        foreach ($solicitudes->unique('curso_id') as $s) {
            foreach ($this->bloques($s->curso, $solicitudes) as $modulo) {
                $partes = str_starts_with($modulo['codigo'], $codigo) ? ($modulo['unidades'] ?: [$modulo])
                    : array_filter($modulo['unidades'], fn ($u) => $u['codigo'] === $codigo);
                foreach ($partes as $b) {
                    $lineas["{$s->curso_id} {$b['codigo']}"] = [$b['codigo'], "{$b['nombre']} ({$s->curso->codigo})", $b['rotulo']];
                }
            }
        }
        if (! $lineas) {
            return $this->texto("No hay ninguna solicitud de material que incluya {$codigo}. " . config('chatbot.material.pedir'));
        }

        return $this->texto("Así está el material de {$codigo}:" . $this->notaDeFin($solicitudes->whereIn('curso_id', array_map('intval', array_keys($lineas)))), $this->tabla(array_values($lineas)));
    }

    /** Un certificado nombrado sin su código. Null si la pregunta no nombra ninguno. */
    private function porNombre(string $t): ?array
    {
        $encontrados = app(CatalogoCertificados::class)->porNombre(preg_replace(self::COMUNES, ' ', $t));
        $solicitudes = $this->solicitudes();
        $conMaterial = $encontrados->whereIn('id', $solicitudes->pluck('curso_id'));
        $elegidos = $conMaterial->isNotEmpty() ? $conMaterial : $encontrados;

        return match (true) {
            $elegidos->isEmpty() => null,
            $elegidos->count() === 1 => $this->ficha($elegidos->first(), $solicitudes),
            default => $this->texto('Hay varios certificados con ese nombre. Pregúntame por el código del que te interese.',
                ['titulo' => null, 'columnas' => ['Código', 'Nombre'], 'filas' => $elegidos->take(20)->map(fn ($c) => [$c->codigo, $c->nombre])->values()->all()]),
        };
    }

    private function ficha(Curso $curso, Collection $solicitudes): array
    {
        $suyas = $solicitudes->where('curso_id', $curso->id);
        if ($suyas->isEmpty()) {
            $horas = (new SolicitudMaterial(['tipo' => 'material']))->setRelation('curso', $curso)->horas();
            $tarda = $this->duracion($horas);

            return $this->texto("{$curso->codigo} · {$curso->nombre}\nNo se ha solicitado su material didáctico."
                . ($tarda ? " Generarlo completo tardaría {$tarda}, sin contar la espera en la cola." : ''));
        }
        $bloques = $this->bloques($curso, $solicitudes);
        $hojas = $this->hojas($bloques);
        $filas = collect($bloques)->flatMap(fn ($m) => $m['unidades'] ?: [$m])->unique('codigo')->map(fn ($b) => [$b['codigo'], $b['nombre'], $b['rotulo']])->values()->all();

        return $this->texto("{$curso->codigo} · {$curso->nombre}\n" . $this->recuento($hojas) . $this->notaDeFin($suyas), $this->tabla($filas));
    }

    /** Módulos y unidades con su estado. Lo que nadie ha pedido no está «pendiente»: está sin solicitar. */
    private function bloques(Curso $curso, Collection $solicitudes): array
    {
        $suyas = $solicitudes->where('curso_id', $curso->id);
        $todo = (new SolicitudMaterial(['tipo' => 'material', 'estado' => $suyas->contains('estado', 'en_curso') ? 'en_curso' : 'terminada']))->setRelation('curso', $curso);
        $entero = $suyas->contains(fn ($s) => $s->estado === 'en_curso' && ! $s->parte); // si se pidió una parte suelta, el primero sin empezar no es el que toca
        $marcar = function ($b, $modulo) use ($suyas) {
            $pedido = $suyas->contains(fn ($s) => ! $s->parte || in_array($s->parte, [$b['codigo'], $modulo], true));
            $sinPedir = ($b['estado'] ?? '') === 'pendiente' && ! $pedido;

            return $sinPedir ? [...$b, 'estado' => 'sin_solicitar', 'rotulo' => 'Sin solicitar'] : $b;
        };

        return array_map(fn ($m) => [...$marcar($m, $m['codigo']), 'unidades' => array_map(fn ($u) => $marcar($u, $m['codigo']), $m['unidades'])], $todo->partesConEstado($entero));
    }

    /** Lo que se redacta: las unidades, y los módulos que no tienen. Una unidad repetida en varios módulos cuenta una vez. */
    private function hojas(array $bloques): Collection
    {
        return collect($bloques)->flatMap(fn ($m) => $m['unidades'] ?: [$m])->unique('codigo')->where('estado', '!=', 'sin_solicitar')->values();
    }

    private function recuento(Collection $hojas): string
    {
        $n = fn (string ...$estados) => $hojas->whereIn('estado', $estados)->count();
        $partes = array_filter([
            $n('revisado') ? "revisadas: {$n('revisado')}" : null,
            $n('sin_revisar') ? "terminadas sin revisar: {$n('sin_revisar')}" : null,
            $n('en_curso') ? "empezadas: {$n('en_curso')}" : null,
            $n('en_cola') ? "en cola: {$n('en_cola')}" : null,
            $n('pendiente') ? "pendientes: {$n('pendiente')}" : null,
        ]);

        return "Partes solicitadas (unidades, o módulos sin unidades): {$hojas->count()}" . ($partes ? ' (' . implode(', ', $partes) . ').' : '.');
    }

    /** Qué hay hecho y qué falta, una fila por certificado. */
    private function resumen(string $t, bool $otroNombre = false): array
    {
        $solicitudes = $this->solicitudes();
        if ($solicitudes->isEmpty()) {
            return $this->texto('Todavía no hay material solicitado. ' . config('chatbot.material.pedir'));
        }
        $certificados = $solicitudes->unique('curso_id')->map(fn ($s) => ['curso' => $s->curso, 'hojas' => $this->hojas($this->bloques($s->curso, $solicitudes))]);

        // «qué falta» o «qué está hecho»: solo esa parte. Si se pregunta por las dos cosas, o por ninguna, todo.
        $faltan = (bool) preg_match('/\b(pendientes?|faltan?|quedan?|sin (revisar|generar|terminar|hacer)|cola)\b/', $t);
        $hechos = (bool) preg_match('/\b(ya|generad[oa]s?|hech[oa]s|terminad[oa]s?|list[oa]s?|disponibles?|revisad[oa]s?)\b/', $t);
        $listo = fn ($c) => $c['hojas']->isNotEmpty() && $c['hojas']->every(fn ($h) => $h['estado'] === 'revisado');
        [$ver, $titulo] = match (true) {
            $faltan && ! $hechos => [$certificados->reject($listo), 'Sin terminar o sin revisar'],
            $hechos && ! $faltan => [$certificados->filter(fn ($c) => $c['hojas']->whereIn('estado', ['revisado', 'sin_revisar'])->isNotEmpty()), 'Con material generado'],
            default => [$certificados, 'Material solicitado'],
        };
        if ($ver->isEmpty()) {
            return $this->texto($faltan ? 'No queda nada pendiente: todo lo solicitado está generado y revisado.' : 'Todavía no hay ninguna unidad terminada.');
        }
        $filas = $ver->map(fn ($c) => [
            $c['curso']->codigo, $c['curso']->nombre,
            $listo($c) ? 'Revisado' : 'Generadas: ' . $c['hojas']->whereIn('estado', ['revisado', 'sin_revisar'])->count() . " de {$c['hojas']->count()} partes. Revisadas: {$c['hojas']->where('estado', 'revisado')->count()}",
        ])->values()->all();

        return $this->texto(($otroNombre ? 'No encuentro un certificado con ese nombre. Esto es lo que hay solicitado. ' : '') . 'Pregúntame por un código para ver sus módulos y unidades.' . $this->notaDeFin($solicitudes), [...$this->tabla($filas), 'titulo' => $titulo]);
    }

    private function tiempos(): array
    {
        $solicitudes = $this->solicitudes();
        $texto = config('chatbot.material.tiempos');
        if ($r = $this->ritmo()) {
            $texto .= ' Al ritmo ' . ($r['actual'] ? 'del trabajo actual' : 'del último trabajo') . ', un certificado de 500 horas de formación tarda ' . $this->duracion(500) . '.';
        }

        return $this->texto($texto . ($this->notaDeFin($solicitudes) ?: "\nAhora no hay nada en marcha."));
    }

    /** Fin aproximado de lo que está en marcha y de lo que espera, con el ritmo actual. */
    private function notaDeFin(Collection $solicitudes): string
    {
        $visibles = $solicitudes->pluck('id');
        $nota = '';
        $momento = now();
        foreach (SolicitudMaterial::trabajos(['pendiente', 'en_curso'])->sortBy(fn ($s) => [$s->estado !== 'en_curso', $s->id]) as $s) {
            $que = $s->curso->codigo . ($s->parte ? " {$s->parte}" : '') . ($s->tipo === 'presentacion' ? ' (presentación)' : '');
            $fin = $s->finPrevisto();
            if ($s->estado === 'pendiente') {
                $ritmo = $s->tipo === 'material' ? $this->ritmo() : null;
                $fin = $momento && $ritmo ? $momento->copy()->addSeconds((int) round($s->horas() * $ritmo['segundos'])) : null;
            }
            $momento = $fin; // sin una hora fiable, tampoco se calcula la de lo que va detrás
            if ($visibles->contains($s->id)) {
                $nota .= "\n{$que}: " . ($s->estado === 'en_curso' ? 'en marcha' : 'en espera')
                    . ($fin ? ', fin aproximado ' . $this->cuando($fin) : ', sin hora de fin calculada') . '.';
            }
        }

        return $nota ? "{$nota}\nLa hora es la de todo lo solicitado, no la de cada unidad. Es aproximada y supone que el equipo que presta el modelo sigue encendido. La revisión va aparte." : '';
    }

    /** Segundos de trabajo por hora de formación: del trabajo en marcha o, si no, del último terminado. */
    private function ritmo(): ?array
    {
        return once(function () {
            $actual = SolicitudMaterial::with('curso')->where('estado', 'en_curso')->where('tipo', 'material')->first();
            if ($actual?->iniciada_en && ($fin = $actual->finPrevisto()) && $actual->horas()) {
                return ['segundos' => $actual->iniciada_en->diffInSeconds($fin, true) / $actual->horas(), 'actual' => true];
            }
            // Lo que ya estaba hecho se entrega en el momento: no sirve para medir.
            $ultimo = SolicitudMaterial::with('curso')->where('estado', 'terminada')->where('tipo', 'material')->latest('terminada_en')->limit(20)->get()
                ->first(fn ($s) => $s->iniciada_en && $s->terminada_en && $s->iniciada_en->diffInMinutes($s->terminada_en, true) > 10 && $s->horas());

            return $ultimo ? ['segundos' => $ultimo->iniciada_en->diffInSeconds($ultimo->terminada_en, true) / $ultimo->horas(), 'actual' => false] : null;
        });
    }

    private function duracion(int $horasFormacion): ?string
    {
        if (! $horasFormacion || ! $ritmo = $this->ritmo()) {
            return null;
        }
        $horas = max(1, (int) ceil($horasFormacion * $ritmo['segundos'] / 3600));

        return $horas === 1 ? 'alrededor de una hora' : "unas {$horas} horas";
    }

    private function cuando(Carbon $t): string
    {
        $t = Carbon::createFromTimestamp((int) ceil($t->timestamp / 600) * 600, config('app.timezone')); // a los 10 minutos siguientes

        return match (true) {
            $t->isToday() => 'hoy',
            $t->isTomorrow() => 'mañana',
            default => 'el ' . $t->format('d/m'),
        } . ' hacia las ' . $t->format('H:i');
    }

    private function revision(): string
    {
        return config('chatbot.material.revision.' . (config('agentes.revision') ? 'agentes' : 'aparte'));
    }

    private function tabla(array $filas): array
    {
        return ['titulo' => null, 'columnas' => ['Código', 'Nombre', 'Estado'], 'filas' => $filas];
    }

    private function texto(string $texto, array ...$tablas): array
    {
        return ['respuesta' => $texto, 'tablas' => $tablas];
    }
}

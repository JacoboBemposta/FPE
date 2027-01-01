<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SolicitudMaterial extends Model
{
    public const TIPOS = ['material' => 'Material didáctico', 'presentacion' => 'Presentación'];
    public const ESTADOS = ['pendiente' => 'Pendiente', 'en_curso' => 'En curso', 'terminada' => 'Terminada', 'error' => 'Error'];

    protected $table = 'solicitudes_material';
    protected $fillable = ['curso_id', 'user_id', 'tipo', 'parte', 'estado', 'detalle', 'carpeta', 'archivos', 'iniciada_en', 'terminada_en'];
    protected $casts = ['archivos' => 'array', 'iniciada_en' => 'datetime', 'terminada_en' => 'datetime'];

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    /** Módulos de un certificado con sus unidades: lo que se puede pedir por separado. Las prácticas en empresa no llevan manual. */
    public static function partes(Curso $curso): array
    {
        $datos = fn ($b) => preg_match('/^(MF\d{4}(?:_\d)?|UF\d{4})\W*$/', trim($b->codigo), $m)
            ? ['codigo' => $m[1], 'nombre' => $b->nombre, 'horas' => (int) $b->horas] : null;

        return $curso->modulos()->with('unidades')->get()
            ->map(fn ($m) => ($d = $datos($m)) ? [...$d, 'unidades' => $m->unidades->map($datos)->filter()->values()->all()] : null)
            ->filter()->values()->all();
    }

    /** materiales/Familia profesional/CODIGO_Certificado */
    private function raiz(): string
    {
        $codigo = $this->curso->codigo;

        return preg_match('/^[A-Z]{4}\d{4}$/', $codigo) ? (glob(config('agentes.carpeta') . "/materiales/*/{$codigo}_*", GLOB_ONLYDIR)[0] ?? '') : '';
    }

    /** Documentos ya generados: el .zip con los manuales o las presentaciones de lo que se pidió. */
    public function archivos(): array
    {
        if (! $raiz = $this->raiz()) {
            return [];
        }
        if ($this->tipo === 'material') {
            $zip = $raiz . '/' . ($this->parte ? "{$this->curso->codigo}_{$this->parte}" : basename($raiz)) . '.zip';

            if (is_file($zip)) {
                return [$zip];
            }

            // Terminado como parte de algo mayor, o por unidades: se entregan sus manuales. Una unidad repetida en varios módulos, una vez.
            return $this->tieneMaterial() || in_array($this->parte, array_column(self::generadoDe($this->curso), 'codigo'), true) ? $this->manuales() : [];
        }

        return $this->documentos('_presentacion.pptx');
    }

    /** Documentos sueltos de lo que se pidió, cada uno en la carpeta de su módulo o unidad. */
    private function documentos(string $final): array
    {
        $raiz = $this->raiz();
        $p = $this->parte ?? '';

        return ! $raiz ? [] : (str_starts_with($p, 'UF')
            ? glob("{$raiz}/*/{$p}_*/*{$final}")
            : [...glob("{$raiz}/{$p}*/*{$final}"), ...glob("{$raiz}/{$p}*/*/*{$final}")]);
    }

    /**
     * Cómo va cada módulo y unidad de lo pedido, según los borradores de los agentes. Cada tema se guarda al terminarlo;
     * quien lo revisa después anota en él la fecha («revisado»).
     */
    public function partesConEstado(bool $preparando = true): array
    {
        if ($this->tipo !== 'material') {
            return [];
        }
        $p = $this->parte;
        $bloque = fn ($b) => ['codigo' => $b['codigo'], 'nombre' => $b['nombre'], ...$this->estadoDe($b['codigo'])];

        $modulos = collect(self::partes($this->curso))
            ->map(fn ($m) => ! $p || $m['codigo'] === $p ? $m : [...$m, 'unidades' => array_values(array_filter($m['unidades'], fn ($u) => $u['codigo'] === $p))])
            ->filter(fn ($m) => ! $p || $m['codigo'] === $p || $m['unidades'])
            ->map(fn ($m) => $m['unidades']
                ? ['codigo' => $m['codigo'], 'nombre' => $m['nombre'], 'unidades' => array_map($bloque, $m['unidades'])]
                : [...$bloque($m), 'unidades' => []])
            ->values()->all();

        return $preparando && $this->estado === 'en_curso' ? $this->marcarElQueToca($modulos) : $modulos;
    }

    /**
     * Antes de guardar nada de un manual, los agentes preparan la lista de lo que exige el programa oficial, y tardan varios minutos.
     * Si no hay ningún otro empezado ni en cola en otro equipo, el primero sin empezar es el que están preparando.
     */
    private function marcarElQueToca(array $modulos): array
    {
        $toca = null;
        foreach ($modulos as $i => $m) {
            foreach ($m['unidades'] ?: [null] as $j => $u) {
                $estado = ($u ?? $m)['estado'];
                if (in_array($estado, ['en_curso', 'en_cola'], true)) {
                    return $modulos;
                }
                if ($estado === 'pendiente') {
                    $toca ??= [$i, $u ? $j : null];
                }
            }
        }
        if ($toca) {
            $marca = ['estado' => 'en_curso', 'rotulo' => 'En curso · preparando'];
            [$i, $j] = $toca;
            if ($j === null) {
                $modulos[$i] = [...$modulos[$i], ...$marca];
            } else {
                $modulos[$i]['unidades'][$j] = [...$modulos[$i]['unidades'][$j], ...$marca];
            }
        }

        return $modulos;
    }

    /**
     * Certificados con algo ya generado y, de cada uno, lo que se puede entregar: las unidades terminadas, los módulos con todas
     * las suyas y el certificado si no falta nada. Con $soloRevisado (quien no es administrador),
     * únicamente lo que ya está revisado, y sin el certificado completo.
     */
    public static function generados(bool $soloRevisado = false): array
    {
        $codigos = array_map('basename', glob(config('agentes.carpeta') . '/datos/borradores/*', GLOB_ONLYDIR) ?: []);

        return Curso::whereIn('codigo', $codigos)->orderBy('codigo')->get()->unique('codigo')
            ->map(fn ($c) => ['id' => $c->id, 'faltan' => $soloRevisado ? 0 : self::faltan($c), 'familia' => $c->familia_profesional_id, 'codigo' => $c->codigo, 'nombre' => $c->nombre, 'partes' => self::generadoDe($c, $soloRevisado)])
            ->filter(fn ($c) => $c['partes'])->values()->all();
    }

    /** Unidades, o módulos sin unidades, que faltan para poder entregar el certificado completo. */
    private static function faltan(Curso $curso): int
    {
        $todas = collect(self::partes($curso))->flatMap(fn ($m) => $m['unidades'] ?: [$m])->pluck('codigo')->unique();

        return $todas->diff(array_column(self::generadoDe($curso), 'codigo'))->count();
    }

    public static function generadoDe(Curso $curso, bool $soloRevisado = false): array
    {
        $todo = (new self(['curso_id' => $curso->id, 'tipo' => 'material']))->setRelation('curso', $curso);
        $sirve = fn ($b) => ($b['estado'] === 'revisado' || (! $soloRevisado && $b['estado'] === 'sin_revisar'))
            && (new self(['curso_id' => $curso->id, 'tipo' => 'material', 'parte' => $b['codigo']]))->setRelation('curso', $curso)->manuales();
        $dato = fn ($tipo, $codigo, $nombre, $bloques) => ['tipo' => $tipo, 'codigo' => $codigo, 'nombre' => $nombre,
            'revisado' => collect($bloques)->every(fn ($b) => $b['estado'] === 'revisado')];
        $partes = [];
        $bloques = [];
        $completo = true;
        foreach ($todo->partesConEstado() as $m) {
            $suyos = $m['unidades'] ?: [$m];
            $hechos = array_values(array_filter($suyos, $sirve));
            $entero = count($hechos) === count($suyos);
            $completo = $completo && $entero;
            $bloques = [...$bloques, ...$hechos];
            if ($entero) {
                $partes[] = $dato('modulo', $m['codigo'], $m['nombre'], $hechos);
            }
            if ($m['unidades']) {
                foreach ($hechos as $u) {
                    $partes[] = $dato('unidad', $u['codigo'], $u['nombre'], [$u]);
                }
            }
        }

        return $completo && $bloques && ! $soloRevisado ? [$dato('certificado', null, 'Certificado completo', $bloques), ...$partes] : $partes;
    }

    /** Manuales de lo pedido, aunque el resto del certificado siga sin terminar. Una unidad repetida en varios módulos, una vez. */
    public function manuales(): array
    {
        return collect($this->documentos('_manual.docx'))->unique(fn ($f) => basename($f))->values()->all();
    }

    private function estadoDe(string $codigo): array
    {
        $ruta = config('agentes.carpeta') . "/datos/borradores/{$this->curso->codigo}/{$codigo}.json";
        clearstatcache(true, $ruta);
        $fuera = $this->avanceExterno($codigo);
        if (! is_file($ruta)) {
            return $fuera ?? ['estado' => 'pendiente', 'rotulo' => 'Pendiente'];
        }
        // El borrador pesa cientos de KB y se consulta cada medio minuto: solo se lee cuando cambia.
        $d = Cache::remember('borrador:' . md5($ruta . filemtime($ruta) . filesize($ruta)), 86400, function () use ($ruta) {
            $j = json_decode((string) file_get_contents($ruta), true);

            return $j ? ['completo' => ! empty($j['completo']), 'temas' => count($j['temas'] ?? []),
                'revisado' => collect($j['temas'] ?? [])->every(fn ($t) => ! empty($t['revisado']))] : null; // null, que no se guarda: se estaba escribiendo
        });
        $temas = $d['temas'] ?? 0;
        $hechos = $temas ? " · {$temas} " . ($temas === 1 ? 'tema hecho' : 'temas hechos') : '';

        return match (true) {
            $d && $d['completo'] && $d['revisado'] => ['estado' => 'revisado', 'rotulo' => 'Revisado'],
            $d && $d['completo'] => ['estado' => 'sin_revisar', 'rotulo' => 'Terminado, sin revisar'],
            $fuera !== null => $fuera, // el borrador del servidor se quedó a medias y sigue en otro equipo
            default => ['estado' => 'en_curso', 'rotulo' => 'En curso' . $hechos],
        };
    }

    /**
     * Lo que se está redactando en otro equipo, que envía su avance en datos/avance_externo.json: {certificado: {bloque: {temas, completo, empezado}}}.
     * Sin temas hechos está en cola, salvo que «empezado» diga que ya se trabaja en el primero.
     * Terminado allí no es entregable: hasta que se revisa y se sube, sigue en curso.
     */
    private function avanceExterno(string $codigo): ?array
    {
        $ruta = config('agentes.carpeta') . '/datos/avance_externo.json';
        $a = is_file($ruta) ? (json_decode((string) file_get_contents($ruta), true)[$this->curso->codigo][$codigo] ?? null) : null;
        if (! is_array($a)) {
            return null;
        }
        $temas = (int) ($a['temas'] ?? 0);
        $hechos = $temas ? " · {$temas} " . ($temas === 1 ? 'tema hecho' : 'temas hechos') : '';

        return match (true) {
            ! empty($a['completo']) => ['estado' => 'en_curso', 'rotulo' => 'Redactado, en revisión'],
            ! $temas && empty($a['empezado']) => ['estado' => 'en_cola', 'rotulo' => 'En cola'],
            default => ['estado' => 'en_curso', 'rotulo' => 'En curso' . $hechos],
        };
    }

    /** Lo que se anota en la tabla: la carpeta de lo pedido y los documentos que ya hay en ella, con rutas desde materiales/. */
    public function guardado(): array
    {
        if (! $raiz = $this->raiz()) {
            return ['carpeta' => null, 'archivos' => []];
        }
        $p = $this->parte;
        $carpeta = ! $p ? $raiz : (glob(str_starts_with($p, 'UF') ? "{$raiz}/*/{$p}_*" : "{$raiz}/{$p}_*", GLOB_ONLYDIR)[0] ?? $raiz);
        $archivos = $this->tipo === 'material' ? [...$this->documentos('_manual.docx'), ...$this->archivos()] : $this->archivos();
        $corta = fn ($ruta) => mb_substr($ruta, mb_strlen(config('agentes.carpeta') . '/materiales/'));

        return ['carpeta' => $corta($carpeta), 'archivos' => array_values(array_unique(array_map($corta, $archivos)))];
    }

    /** Qué puede hacer el administrador cuando se para, según el motivo que dan los agentes. */
    public function consejo(): string
    {
        $es = fn (string ...$textos) => \Illuminate\Support\Str::contains((string) $this->detalle, $textos, true);

        return match (true) {
            $es('Primero hay que generar') => 'Genera antes el material didáctico y relanza después la presentación.',
            $es('no distingue temas', 'no está en el programa oficial', 'código oficial', 'El código debe tener', 'SIN visto bueno del programa')
                => 'Relanzarlo no basta: falta información en el programa oficial y hay que revisar ese certificado.',
            $es('Ollama', 'modelo') => 'Comprueba que el PC del modelo está encendido y que Ollama funciona. Después, relánzalo.',
            $es('2 GB libres') => 'Libera espacio en el servidor y relánzalo.',
            default => 'Relánzalo: continúa donde se quedó. Si vuelve a fallar por lo mismo, hay que revisar el motivo.',
        };
    }

    /** Hora aproximada de finalización que calcula el vigilante, redondeada a los 10 minutos siguientes. Null si no la hay o está parado. */
    public function finPrevisto(): ?Carbon
    {
        $ruta = config('agentes.carpeta') . '/datos/estado.json';
        clearstatcache(true, $ruta);
        if ($this->estado !== 'en_curso' || ! is_file($ruta) || filemtime($ruta) < time() - 300) {
            return null;
        }
        $e = json_decode((string) file_get_contents($ruta), true) ?: [];
        $trabajo = $this->curso->codigo . ($this->tipo === 'material' ? ' --manuales' : ' --diapositivas') . ($this->parte ? " --solo {$this->parte}" : '');

        return ($e['trabajo'] ?? '') === $trabajo && ! empty($e['acaba'])
            ? Carbon::createFromTimestamp((int) ceil($e['acaba'] / 600) * 600, config('app.timezone')) : null;
    }

    public function scopeAbiertas($consulta)
    {
        return $consulta->whereIn('estado', ['pendiente', 'en_curso']);
    }

    /** Lo que ocupa a los agentes: si varias personas piden lo mismo, cuenta una vez. */
    public static function trabajos(array $estados, ?int $antesDe = null)
    {
        return self::with('curso')->whereIn('estado', $estados)->when($antesDe, fn ($c) => $c->where('id', '<', $antesDe))
            ->orderBy('id')->get()->unique(fn ($s) => "{$s->curso_id} {$s->parte} {$s->tipo}")->values();
    }

    /** Horas de formación de lo pedido, según el catálogo. */
    public function horas(): int
    {
        $modulos = collect(self::partes($this->curso));

        return (int) ($this->parte
            ? $modulos->flatMap(fn ($m) => [$m, ...$m['unidades']])->firstWhere('codigo', $this->parte)['horas'] ?? 0
            : $modulos->sum('horas'));
    }

    /**
     * Cuánto puede tardar, por lo alto: una hora de trabajo por cada 10 h de formación (un tema son entre 15 y 20 y tarda alrededor
     * de una hora), y el doble porque el equipo que presta el modelo no está siempre encendido. Nunca se promete menos de un día.
     */
    public static function espera(int $horasFormacion): string
    {
        $dias = max(1, (int) ceil($horasFormacion / 10 * 2 / 24));

        return $dias === 1 ? 'más de 24 horas' : "más de {$dias} días";
    }

    /** ¿Están terminados los manuales de lo pedido, juntos o por separado? Las presentaciones salen de ellos. */
    public function tieneMaterial(): bool
    {
        if (! $raiz = $this->raiz()) {
            return false;
        }
        $hay = fn ($parte) => is_file("{$raiz}/{$this->curso->codigo}_{$parte}.zip");
        $modulo = fn ($m) => $hay($m['codigo']) || ($m['unidades'] && collect($m['unidades'])->every(fn ($u) => $hay($u['codigo'])));
        if (is_file("{$raiz}/" . basename($raiz) . '.zip') || ($this->parte && $hay($this->parte))) {
            return true;
        }
        $modulos = collect(self::partes($this->curso));
        if (! $this->parte) {
            return $modulos->isNotEmpty() && $modulos->every($modulo);
        }

        return $modulos->contains(fn ($m) => str_starts_with($this->parte, 'UF')
            ? $hay($m['codigo']) && in_array($this->parte, array_column($m['unidades'], 'codigo'))
            : $m['codigo'] === $this->parte && $modulo($m));
    }
}

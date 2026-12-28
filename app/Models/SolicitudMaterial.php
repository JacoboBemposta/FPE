<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

            return is_file($zip) ? [$zip] : [];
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

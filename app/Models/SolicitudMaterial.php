<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitudMaterial extends Model
{
    public const TIPOS = ['material' => 'Material didáctico', 'presentacion' => 'Presentación'];
    public const ESTADOS = ['pendiente' => 'Pendiente', 'en_curso' => 'En curso', 'terminada' => 'Terminada', 'error' => 'Error'];

    protected $table = 'solicitudes_material';
    protected $fillable = ['curso_id', 'user_id', 'tipo', 'estado', 'detalle'];

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    /** Documentos ya generados: el .zip con los manuales o las presentaciones de cada módulo. */
    public function archivos(): array
    {
        $codigo = $this->curso->codigo;
        if (! preg_match('/^[A-Z]{4}\d{4}$/', $codigo)) {
            return [];
        }
        $raiz = config('agentes.carpeta') . "/materiales/{$codigo}_*";

        return $this->tipo === 'material'
            ? glob("{$raiz}/{$codigo}_*.zip")
            : [...glob("{$raiz}/*/*_presentacion.pptx"), ...glob("{$raiz}/*/*/*_presentacion.pptx")];
    }
}

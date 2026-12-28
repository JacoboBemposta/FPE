<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitudMaterial extends Model
{
    public const TIPOS = ['material' => 'Material didáctico', 'presentacion' => 'Presentación'];

    protected $table = 'solicitudes_material';
    protected $fillable = ['curso_id', 'user_id', 'tipo', 'estado'];

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }
}

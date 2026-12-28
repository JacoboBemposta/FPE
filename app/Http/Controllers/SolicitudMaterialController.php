<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\SolicitudMaterial;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SolicitudMaterialController extends Controller
{
    /** Guarda la petición como pendiente. La generación no ocurre en la web. */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'curso_id' => 'required|integer|exists:cursos,id',
            'tipo' => ['required', Rule::in(array_keys(SolicitudMaterial::TIPOS))],
        ]);

        $solicitud = SolicitudMaterial::firstOrCreate(
            [...$datos, 'estado' => 'pendiente'],
            ['user_id' => $request->user()->id],
        );
        $que = SolicitudMaterial::TIPOS[$datos['tipo']] . ' de ' . Curso::findOrFail($datos['curso_id'])->codigo;

        return response()->json([
            'mensaje' => $solicitud->wasRecentlyCreated
                ? "Solicitud guardada: {$que}. Queda pendiente de generar."
                : "{$que} ya estaba solicitado y sigue pendiente.",
        ], $solicitud->wasRecentlyCreated ? 201 : 200);
    }
}

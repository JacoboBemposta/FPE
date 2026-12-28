<?php

namespace App\Http\Controllers;

use App\Mail\SolicitudMaterialMail;
use App\Models\Curso;
use App\Models\SolicitudMaterial;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class SolicitudMaterialController extends Controller
{
    /** Módulos y unidades de un certificado, para elegir qué generar. */
    public function partes(Curso $curso)
    {
        return response()->json(SolicitudMaterial::partes($curso));
    }

    /** Últimas solicitudes, para mostrar cómo van. */
    public function index()
    {
        return response()->json(SolicitudMaterial::with('curso:id,codigo,nombre')->latest('id')->limit(5)->get()->map(fn ($s) => [
            'codigo' => $s->curso->codigo,
            'parte' => $s->parte,
            'tipo' => SolicitudMaterial::TIPOS[$s->tipo] ?? $s->tipo,
            'estado' => $s->estado,
            'rotulo' => SolicitudMaterial::ESTADOS[$s->estado] ?? $s->estado,
            'detalle' => $s->detalle,
            'descarga' => $s->estado === 'terminada' ? route('admin.solicitudes-material.descargar', $s) : null,
        ]));
    }

    /** Guarda la petición como pendiente. La recoge «php artisan material:trabajar». */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'curso_id' => 'required|integer|exists:cursos,id',
            'tipo' => ['required', Rule::in(array_keys(SolicitudMaterial::TIPOS))],
            'parte' => 'nullable|string|max:20',
        ]);
        $curso = Curso::findOrFail($datos['curso_id']);
        $datos['parte'] ??= null; // vacío: el certificado completo
        if ($datos['parte']) {
            $partes = collect(SolicitudMaterial::partes($curso));
            $validas = [...$partes->pluck('codigo'), ...$partes->pluck('unidades')->flatten(1)->pluck('codigo')];
            throw_unless(in_array($datos['parte'], $validas, true), ValidationException::withMessages(['parte' => 'Ese módulo o unidad no es de este certificado.']));
        }

        $abierta = SolicitudMaterial::where($datos)->whereIn('estado', ['pendiente', 'en_curso'])->exists();
        if (! $abierta) {
            SolicitudMaterialMail::enviar(SolicitudMaterial::create([...$datos, 'estado' => 'pendiente', 'user_id' => $request->user()->id]));
        }
        $que = SolicitudMaterial::TIPOS[$datos['tipo']] . ' de ' . ($datos['parte'] ? "{$datos['parte']} ({$curso->codigo})" : "{$curso->codigo} completo");

        return response()->json([
            'mensaje' => $abierta ? "{$que} ya estaba solicitado." : "Solicitud guardada: {$que}. Te hemos enviado un correo con las instrucciones.",
        ], $abierta ? 200 : 201);
    }

    public function descargar(SolicitudMaterial $solicitud)
    {
        $archivos = $solicitud->estado === 'terminada' ? $solicitud->archivos() : [];
        abort_unless($archivos, 404);
        if ($solicitud->tipo === 'material') {
            return response()->download($archivos[0]);
        }

        $ruta = tempnam(sys_get_temp_dir(), 'pres');
        $zip = new ZipArchive;
        abort_unless($zip->open($ruta, ZipArchive::OVERWRITE) === true, 500);
        foreach ($archivos as $archivo) {
            $zip->addFile($archivo, basename($archivo));
        }
        $zip->close();

        return response()->download($ruta, $solicitud->curso->codigo . ($solicitud->parte ? "_{$solicitud->parte}" : '') . '_presentaciones.zip')->deleteFileAfterSend();
    }
}

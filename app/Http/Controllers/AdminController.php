<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\FamiliaProfesional;
use App\Models\Curso;
use App\Models\Modulo;
use App\Models\SolicitudMaterial;
use App\Helpers\SistemaHelper;

class AdminController extends Controller
{
    public function index()
    {
        $familiasProfesionales = FamiliaProfesional::withCount('cursos')->get();
        $sistema_suscripciones_activo = SistemaHelper::sistemaSuscripcionesActivo();
        $fallos = SolicitudMaterial::with('curso:id,codigo,nombre')->where('estado', 'error')->latest('id')->get();
        $destinatarios = ComunicadoController::destinatarios()->count();
        $verificados = ComunicadoController::destinatarios(true)->count();

        return view('admin.index', compact('familiasProfesionales', 'sistema_suscripciones_activo', 'fallos', 'destinatarios', 'verificados'));
    }
}
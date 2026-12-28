<?php

namespace App\Http\Controllers;

use App\Mail\ComunicadoMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class ComunicadoController extends Controller
{
    public const SEGUNDOS = 5; // entre correo y correo, para que Gmail no lo tome por un envío masivo

    public static function destinatarios(bool $verificados = false)
    {
        return User::whereNotNull('email')->where('sin_novedades', false)->when($verificados, fn ($c) => $c->whereNotNull('email_verified_at'))->orderBy('id');
    }

    /** Envía el comunicado a todos los usuarios o, con «prueba», solo a quien lo escribe. */
    public function enviar(Request $request)
    {
        $datos = $request->validateWithBag('comunicado', [
            'asunto' => 'required|string|max:120',
            'texto' => 'required|string|max:10000',
            'accion' => 'required|in:prueba,todos',
        ], [], ['asunto' => 'asunto', 'texto' => 'texto']);
        $asunto = trim(preg_replace('/\s+/u', ' ', $datos['asunto']));
        $yo = $request->user();

        if ($datos['accion'] === 'prueba') {
            Mail::to($yo->email)->queue(ComunicadoMail::para($yo, $asunto, $datos['texto'], $yo->id));

            return back()->withInput()->with('success', "Prueba enviada a {$yo->email}. Aún no se ha enviado a nadie más.");
        }

        // El mismo texto no sale dos veces por un doble clic o por recargar la página.
        if (! Cache::add('comunicado:' . sha1($asunto . $datos['texto']), true, now()->addDay())) {
            return back()->with('error', 'Ese comunicado ya se ha enviado hoy.');
        }
        $n = 0;
        foreach (self::destinatarios($request->boolean('verificados'))->get() as $usuario) {
            if (filter_var($usuario->email, FILTER_VALIDATE_EMAIL)) {
                Mail::to($usuario->email)->later(now()->addSeconds(self::SEGUNDOS * $n++), ComunicadoMail::para($usuario, $asunto, $datos['texto'], $yo->id));
            }
        }

        return back()->with('success', "Comunicado en camino a {$n} usuarios. Tardará unos " . max(1, (int) ceil($n * self::SEGUNDOS / 60)) . ' minutos en salir del todo.');
    }

    /** El enlace del correo solo abre la página: así un antivirus que visite los enlaces no da de baja a nadie. */
    public function baja(Request $request, User $usuario)
    {
        if ($request->isMethod('post')) {
            $usuario->forceFill(['sin_novedades' => true])->save();
        }

        return view('novedades-baja', compact('usuario'));
    }
}

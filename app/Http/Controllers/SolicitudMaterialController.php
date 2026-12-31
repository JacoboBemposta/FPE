<?php

namespace App\Http\Controllers;

use App\Mail\SolicitudMaterialMail;
use App\Models\Curso;
use App\Models\SolicitudMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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

    /** Solicitudes sin terminar y cómo está la cola; lo terminado se entrega por correo. Cada persona ve solo las suyas; el administrador, todas. */
    public function index(Request $request)
    {
        $admin = $request->user()->rol === 'admin';
        $solicitudes = SolicitudMaterial::with('curso:id,codigo,nombre')->where('estado', '!=', 'terminada')->when(! $admin, fn ($c) => $c->where('user_id', $request->user()->id))
            ->orderByRaw("estado = 'en_curso' desc")->latest('id')->limit(5)->get()->map(fn ($s) => [$s, $admin ? $s->partesConEstado() : []]);
        if ($admin) { // lo terminado sigue a la vista hasta que esté revisado
            $sinRevisar = fn ($partes) => collect($partes)->flatMap(fn ($m) => $m['unidades'] ?: [$m])->contains('estado', 'sin_revisar');
            $solicitudes = $solicitudes->concat(SolicitudMaterial::with('curso:id,codigo,nombre')->where('estado', 'terminada')->where('tipo', 'material')->latest('id')->limit(10)->get()
                ->unique(fn ($s) => "{$s->curso_id} {$s->parte}")->map(fn ($s) => [$s, $s->partesConEstado()])->filter(fn ($x) => $sinRevisar($x[1])))->values();
        }

        return response()->json([
            'solicitudes' => $solicitudes->mapSpread(fn ($s, $partes) => [
                'codigo' => $s->curso->codigo,
                'parte' => $s->parte,
                'tipo' => SolicitudMaterial::TIPOS[$s->tipo] ?? $s->tipo,
                'estado' => $s->estado,
                'rotulo' => (SolicitudMaterial::ESTADOS[$s->estado] ?? $s->estado) . $this->desde($s),
                'detalle' => ! $admin ? $this->detalle($s) : (in_array($s->estado, ['en_curso', 'terminada']) ? null : $s->detalle),
                'partes' => $partes,
            ]),
            'cola' => $this->cola(),
            'generados' => SolicitudMaterial::generados(! $admin),
        ]);
    }

    /** « · desde las 20:00 · fin aproximado: 22:20» si se está haciendo ahora; con la fecha si es de otro día. */
    private function desde(SolicitudMaterial $s): string
    {
        if ($s->estado !== 'en_curso' || ! $s->iniciada_en) {
            return '';
        }

        $hora = fn ($t) => ($t->isToday() ? '' : 'el ' . $t->format('d/m') . ' a ') . 'las ' . $t->format('H:i');
        $fin = $s->finPrevisto();

        return ' · desde ' . $hora($s->iniciada_en) . ($fin ? ' · fin aproximado: ' . $hora($fin) : '');
    }

    /** El detalle técnico es para el administrador. A los demás se les dice lo que necesitan saber. */
    private function detalle(SolicitudMaterial $s): string
    {
        return match ($s->estado) {
            'en_curso' => 'Se está redactando. Te lo enviaremos por correo al terminar.',
            'pendiente' => 'Esperando su turno. Te lo enviaremos por correo al terminar.',
            default => 'Ha surgido un problema y lo estamos revisando. No hace falta que vuelvas a pedirlo.',
        };
    }

    private function cola(): array
    {
        $delante = SolicitudMaterial::trabajos(['pendiente', 'en_curso']);
        $llena = $this->llena();
        $n = $delante->count();
        $espera = SolicitudMaterial::espera($delante->sum(fn ($s) => $s->horas()));

        return [
            'llena' => (bool) $llena,
            'texto' => $llena ? "Ahora no se admiten solicitudes nuevas: {$llena}. Lo que ya esté hecho sí se entrega."
                : match ($n) { 0 => 'No hay solicitudes por delante.', 1 => 'Hay una solicitud por delante.', default => "Hay {$n} solicitudes por delante." }
                    . " Puede tardar {$espera}" . ($n ? ', según lo que haya pendiente.' : '.'),
        ];
    }

    /** No se admite nada nuevo si hay demasiadas solicitudes en espera o demasiados cursos sin terminar, contando el que se está haciendo. */
    private function llena(): string
    {
        $maximo = config('agentes.maximo_pendientes');
        $cursos = SolicitudMaterial::abiertas()->distinct()->count('curso_id');
        $espera = SolicitudMaterial::trabajos(['pendiente'])->count();

        return match (true) {
            $cursos >= $maximo => "hay {$cursos} cursos sin terminar",
            $espera >= $maximo => "hay {$espera} solicitudes pendientes",
            default => '',
        };
    }

    /** Guarda la petición como pendiente, y la recoge «php artisan material:trabajar». Si el material ya está hecho, lo entrega en el momento. */
    public function store(Request $request)
    {
        $admin = $request->user()->rol === 'admin';
        $datos = $request->validate([
            'curso_id' => 'required|integer|exists:cursos,id',
            'tipo' => ['required', Rule::in($admin ? array_keys(SolicitudMaterial::TIPOS) : ['material'])],
            'hecho' => 'boolean', // elegido en «Material ya generado»: se envía, y nunca se pone a generar
            'parte' => [$admin ? 'nullable' : 'required', 'string', 'max:20'],
        ], ['parte.required' => 'Elige un módulo o una unidad: el certificado completo solo puede pedirlo el administrador.',
            'tipo.in' => 'Ese documento no está disponible.']);
        $hecho = (bool) ($datos['hecho'] ?? false);
        unset($datos['hecho']);
        $curso = Curso::findOrFail($datos['curso_id']);
        $datos['parte'] ??= null; // vacío: el certificado completo
        if ($datos['parte']) {
            $partes = collect(SolicitudMaterial::partes($curso));
            $validas = [...$partes->pluck('codigo'), ...$partes->pluck('unidades')->flatten(1)->pluck('codigo')];
            throw_unless(in_array($datos['parte'], $validas, true), ValidationException::withMessages(['parte' => 'Ese módulo o unidad no es de este certificado.']));
        }
        $que = SolicitudMaterial::TIPOS[$datos['tipo']] . ' de ' . ($datos['parte'] ? "{$datos['parte']} ({$curso->codigo})" : "{$curso->codigo} completo");

        // De una en una: dos personas a la vez no pueden ocupar el mismo hueco.
        return Cache::lock('solicitar-material', 15)->block(10, function () use ($request, $datos, $admin, $que, $hecho) {
            $mias = SolicitudMaterial::abiertas()->where('user_id', $request->user()->id);
            if (! $hecho && (clone $mias)->where($datos)->exists()) {
                return response()->json(['mensaje' => "{$que} ya estaba solicitado."]);
            }

            $nueva = new SolicitudMaterial([...$datos, 'estado' => 'pendiente', 'user_id' => $request->user()->id]);
            if ($datos['tipo'] === 'material' && $nueva->archivos()) {
                $nueva->fill(['estado' => 'terminada', 'detalle' => 'Ya estaba generado. Es un borrador: revísalo antes de usarlo.', 'iniciada_en' => now(), 'terminada_en' => now(), ...$nueva->guardado()])->save();
                SolicitudMaterialMail::enviar($nueva, true);

                return response()->json(['mensaje' => "{$que} ya estaba generado: te lo hemos enviado por correo."], 201);
            }

            $motivo = match (true) {
                $hecho => "{$que} ya no está disponible. Recarga la página.",
                ! $admin && $mias->exists() => 'Ya tienes una solicitud en marcha. Podrás hacer otra cuando termine.',
                $this->llena() && ! SolicitudMaterial::abiertas()->where($datos)->exists() => "Ahora no se admiten solicitudes nuevas: {$this->llena()}. Vuelve a intentarlo más adelante.",
                default => null,
            };
            if ($motivo) {
                return response()->json(['mensaje' => $motivo], 409);
            }

            $nueva->save();
            SolicitudMaterialMail::enviar($nueva);

            return response()->json(['mensaje' => "Solicitud guardada: {$que}. Te hemos enviado un correo con las instrucciones."], 201);
        });
    }

    /** Vuelve a poner en la cola una solicitud que ha fallado. Los agentes continúan donde se quedaron. */
    public function relanzar(SolicitudMaterial $solicitud)
    {
        if ($solicitud->tipo === 'presentacion' && ! $solicitud->tieneMaterial()) {
            return back()->with('error', 'Antes de relanzar esa presentación hay que generar su material didáctico.');
        }
        $hecho = SolicitudMaterial::whereKey($solicitud->id)->where('estado', 'error')
            ->update(['estado' => 'pendiente', 'detalle' => null, 'terminada_en' => null]);

        return back()->with($hecho ? 'success' : 'error', $hecho ? 'Relanzada: vuelve a estar en la cola y seguirá donde se quedó.' : 'Esa solicitud ya no está en error.');
    }

    public function descargar(SolicitudMaterial $solicitud)
    {
        $archivos = $solicitud->estado === 'terminada' ? $solicitud->archivos() : [];
        abort_unless($archivos, 404);
        if (str_ends_with($archivos[0], '.zip')) {
            return response()->download($archivos[0]);
        }

        $ruta = tempnam(sys_get_temp_dir(), 'mat');
        $zip = new ZipArchive;
        abort_unless($zip->open($ruta, ZipArchive::OVERWRITE) === true, 500);
        foreach ($archivos as $archivo) {
            $zip->addFile($archivo, basename($archivo));
        }
        $zip->close();
        $nombre = $solicitud->curso->codigo . ($solicitud->parte ? "_{$solicitud->parte}" : '');

        return response()->download($ruta, $nombre . ($solicitud->tipo === 'material' ? '_manuales.zip' : '_presentaciones.zip'))->deleteFileAfterSend();
    }
}

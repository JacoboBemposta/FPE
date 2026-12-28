<?php

namespace App\Mail;

use App\Models\SolicitudMaterial;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Avisa a quien pide el material: al recibir la solicitud y, con los documentos adjuntos, al terminarla. */
class SolicitudMaterialMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public const ADJUNTOS_MAXIMO = 15 * 1024 * 1024; // Gmail admite 25 MB, pero al enviarlos ocupan un tercio más

    /** @param array $archivos rutas de los documentos; vacío al recibir la solicitud */
    public function __construct(public array $datos, public array $archivos = [], public ?int $registro = null)
    {
    }

    /** Lo deja en la cola de correo y lo anota en emails_enviados. Un fallo del correo nunca impide generar el material. */
    public static function enviar(SolicitudMaterial $s, bool $terminada = false): void
    {
        try {
            $usuario = User::find($s->user_id);
            if (! filter_var($usuario?->email, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            $registro = DB::table('emails_enviados')->insertGetId([
                'remitente_id' => $usuario->id,
                'destinatario_email' => $usuario->email,
                'contexto' => $terminada ? 'material_terminado' : 'material_solicitado',
                'status' => 'sent',
                'created_at' => now(),
            ]);
            Mail::to($usuario->email)->queue(new self(self::datos($s, $usuario->name, $terminada), $terminada ? $s->archivos() : [], $registro));
        } catch (Throwable $e) {
            Log::error("Correo de la solicitud {$s->id}: {$e->getMessage()}");
            if (isset($registro)) {
                DB::table('emails_enviados')->where('id', $registro)->update(['status' => 'failed']);
            }
        }
    }

    public static function datos(SolicitudMaterial $s, ?string $nombre, bool $terminada = false): array
    {
        $parte = $s->parte ? collect(SolicitudMaterial::partes($s->curso))->flatMap(fn ($m) => [$m, ...$m['unidades']])->firstWhere('codigo', $s->parte) : null;

        return [
            'terminada' => $terminada,
            'nombre' => $nombre,
            'presentacion' => $s->tipo === 'presentacion',
            'tipo' => SolicitudMaterial::TIPOS[$s->tipo] ?? $s->tipo,
            'certificado' => "{$s->curso->codigo} · {$s->curso->nombre}",
            'contenido' => $s->parte ? trim("{$s->parte} · " . ($parte['nombre'] ?? ''), ' ·') : 'Certificado completo',
            'corto' => $s->parte ?: $s->curso->codigo,
            'delante' => ($delante = SolicitudMaterial::trabajos(['pendiente', 'en_curso'], $s->id))->count(),
            'espera' => SolicitudMaterial::espera($s->horas() + $delante->sum(fn ($x) => $x->horas())),
            'en_curso' => $s->estado === 'en_curso',
            'enlace' => $terminada ? route('material.descargar', $s) : url('/'),
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->datos['terminada']
            ? "{$this->datos['tipo']} de {$this->datos['corto']}: ya está disponible para revisar"
            : "Solicitud recibida: {$this->datos['tipo']} de {$this->datos['corto']}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.solicitud-material', text: 'emails.solicitud-material-texto', with: [...$this->datos, 'adjuntos' => count($this->adjuntables())]);
    }

    public function attachments(): array
    {
        return array_map(fn ($ruta) => Attachment::fromPath($ruta), $this->adjuntables());
    }

    /** Todos o ninguno: si no caben, el correo lleva solo el enlace de descarga. */
    private function adjuntables(): array
    {
        $hay = array_filter($this->archivos, 'is_readable');

        return count($hay) === count($this->archivos) && array_sum(array_map('filesize', $hay)) <= self::ADJUNTOS_MAXIMO ? $hay : [];
    }

    public function failed(Throwable $e): void
    {
        DB::table('emails_enviados')->where('id', $this->registro)->update(['status' => 'failed']);
        Log::error('No se ha podido enviar el correo de una solicitud de material: ' . $e->getMessage());
    }
}

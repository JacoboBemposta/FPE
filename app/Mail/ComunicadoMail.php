<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

/** Comunicado del administrador a los usuarios. Va un correo por persona: nadie ve la dirección de los demás. */
class ComunicadoMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public string $baja;

    public function __construct(public string $asunto, public string $texto, public ?string $nombre, int $usuario, public ?int $registro = null)
    {
        $this->baja = URL::signedRoute('novedades.baja', ['usuario' => $usuario]);
    }

    public static function para(User $u, string $asunto, string $texto, int $remitente): self
    {
        $registro = DB::table('emails_enviados')->insertGetId([
            'remitente_id' => $remitente, 'destinatario_email' => $u->email, 'contexto' => 'comunicado', 'status' => 'sent', 'created_at' => now(),
        ]);

        return new self($asunto, $texto, $u->name, $u->id, $registro);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->asunto);
    }

    public function content(): Content
    {
        // El texto pegado se escapa entero; solo se convierten en enlaces las direcciones web.
        $parrafos = array_map(fn ($p) => nl2br(preg_replace('~https?://(?:(?!&quot;|&#039;|&lt;|&gt;)[^\s<])+(?<![.,;:!?)])~u', '<a href="$0" style="color:#1D5B79;">$0</a>', e(trim($p)))),
            preg_split('/\R\s*\R/u', trim($this->texto)));

        return new Content(view: 'emails.comunicado', text: 'emails.comunicado-texto', with: ['parrafos' => $parrafos]);
    }

    public function failed(Throwable $e): void
    {
        DB::table('emails_enviados')->where('id', $this->registro)->update(['status' => 'failed']);
        Log::error('No se ha podido enviar un comunicado: ' . $e->getMessage());
    }
}

<?php

namespace App\Mail;

use App\Models\SolicitudMaterial;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Avisa solo al administrador de que una solicitud de material se ha parado. */
class FalloMaterialMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public array $datos)
    {
    }

    public static function enviar(SolicitudMaterial $s): void
    {
        try {
            $datos = [
                'que' => (SolicitudMaterial::TIPOS[$s->tipo] ?? $s->tipo) . ' de ' . ($s->parte ? "{$s->parte} ({$s->curso->codigo})" : $s->curso->codigo),
                'motivo' => (string) $s->detalle,
                'consejo' => $s->consejo(),
                'enlace' => route('admin.panel') . '#fallos',
            ];
            foreach (User::where('rol', 'admin')->get() as $admin) {
                Mail::to($admin->email)->queue(new self($datos));
                DB::table('emails_enviados')->insert(['remitente_id' => $admin->id, 'destinatario_email' => $admin->email, 'contexto' => 'material_fallo', 'status' => 'sent', 'created_at' => now()]);
            }
        } catch (Throwable $e) {
            Log::error("Aviso de fallo de la solicitud {$s->id}: {$e->getMessage()}");
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Fallo al generar: {$this->datos['que']}");
    }

    public function content(): Content
    {
        return new Content(text: 'emails.fallo-material-texto', with: $this->datos);
    }
}

<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

trait EnviaEmails
{
    public function enviarEmailRegistrado($datos)
    {
        $remitente_nombre = Auth::user()->ident ?? Auth::user()->name;
        $remitente_email = Auth::user()->email;

        $asuntoOriginal = $datos['asunto'] ?? 'Sin asunto';
        $asuntoConNombre = $asuntoOriginal . ' - ' . $remitente_nombre;

        // Obtener el archivo adjunto si existe
        $attachmentFile = null;
        $attachmentName = null;

        // Solo se adjuntan archivos cuando el llamador lo permite explícitamente
        // (y los ha validado previamente: tipo y tamaño).
        if (!empty($datos['permitir_adjunto'])
            && request()->hasFile('attachment')
            && request()->file('attachment')->isValid()) {
            $attachmentFile = request()->file('attachment');
            // Nombre saneado: sin rutas, saltos de línea, comillas ni caracteres de control
            $attachmentName = preg_replace('/[^\w.\- ]+/u', '_', basename($attachmentFile->getClientOriginalName()));
            $attachmentName = trim($attachmentName) !== '' ? $attachmentName : 'adjunto';
        }

        // El destinatario debe ser una dirección válida sin saltos de línea (evita inyección de cabeceras)
        if (!filter_var($datos['destinatario_email'] ?? null, FILTER_VALIDATE_EMAIL)
            || preg_match('/[\r\n]/', $datos['destinatario_email'])) {
            Log::warning('Destinatario de email no válido', ['remitente_id' => Auth::id()]);
            return false;
        }

        try {
            // Insertar registro en la base de datos
            $id = DB::table('emails_enviados')->insertGetId([
                'remitente_id' => Auth::id(),
                'curso_id' => $datos['curso_id'] ?? null,
                'destinatario_email' => $datos['destinatario_email'],
                'contexto' => $datos['contexto'] ?? 'generico',
                'status' => 'sent',
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error insertando email en BD: ' . $e->getMessage());
            return false;
        }

        try {
            $replyTo = filter_var($remitente_email, FILTER_VALIDATE_EMAIL) ? $remitente_email : config('mail.from.address');

            // Sale por el correo de la web; al responder, se escribe a quien lo envía.
            Mail::raw($datos['mensaje'] ?? 'Sin mensaje', function ($m) use ($datos, $asuntoConNombre, $replyTo, $attachmentFile, $attachmentName) {
                $m->to($datos['destinatario_email'])->subject($asuntoConNombre)->replyTo($replyTo);
                if ($attachmentFile && is_readable($attachmentFile->getRealPath())) {
                    $m->attach($attachmentFile->getRealPath(), ['as' => $attachmentName, 'mime' => $attachmentFile->getMimeType() ?: 'application/octet-stream']);
                }
            });

            return true;
        } catch (\Exception $e) {
            DB::table('emails_enviados')
                ->where('id', $id)
                ->update([
                    'status' => 'failed',
                ]);

            Log::error('Error enviando email: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }
}

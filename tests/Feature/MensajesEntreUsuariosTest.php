<?php

namespace Tests\Feature;

use App\Models\User;
use App\Traits\EnviaEmails;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MensajesEntreUsuariosTest extends TestCase
{
    public function test_salen_por_el_correo_de_la_web_y_se_responde_a_quien_escribe(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'mail.default' => 'array', 'mail.from.address' => 'info@redfpe.es']);
        DB::purge('sqlite');
        Mail::purge();
        Schema::create('emails_enviados', function ($t) { $t->id(); $t->integer('remitente_id'); $t->integer('curso_id')->nullable(); $t->string('destinatario_email'); $t->string('contexto'); $t->string('status'); $t->timestamp('created_at'); });
        $this->actingAs((new User)->forceFill(['id' => 1, 'name' => 'Ana', 'email' => 'ana@example.com', 'rol' => 'profesor']));
        request()->files->set('attachment', UploadedFile::fake()->create('mi cv.pdf', 20, 'application/pdf'));
        $web = new class { use EnviaEmails; };

        $this->assertTrue($web->enviarEmailRegistrado(['destinatario_email' => 'centro@example.com', 'asunto' => 'Candidatura', 'mensaje' => 'Hola, ¿qué tal?', 'permitir_adjunto' => true]));
        $m = Mail::mailer('array')->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertSame(['info@redfpe.es', 'ana@example.com', 'centro@example.com'], [$m->getFrom()[0]->getAddress(), $m->getReplyTo()[0]->getAddress(), $m->getTo()[0]->getAddress()]);
        $this->assertSame(['Candidatura - Ana', 'Hola, ¿qué tal?', 'mi cv.pdf'], [$m->getSubject(), $m->getTextBody(), $m->getAttachments()[0]->getFilename()]);

        $this->assertFalse($web->enviarEmailRegistrado(['destinatario_email' => "a@example.com\nBcc: x@example.com"]));
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $this->assertFalse($web->enviarEmailRegistrado(['destinatario_email' => 'centro@example.com']));
        $this->assertSame(['sent', 'failed'], DB::table('emails_enviados')->pluck('status')->all());
    }
}

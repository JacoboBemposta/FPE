<?php

namespace App\Console\Commands;

use App\Mail\FalloMaterialMail;
use App\Mail\SolicitudMaterialMail;
use App\Models\SolicitudMaterial;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class TrabajarMaterial extends Command
{
    protected $signature = 'material:trabajar {--una : procesa una sola solicitud y termina}';
    protected $description = 'Recoge las solicitudes de material didáctico y las encarga a los agentes, de una en una';

    private bool $parar = false;
    private ?Process $proceso = null;

    public function handle(): int
    {
        // Al parar el servicio, la solicitud queda «en curso» y se retoma al volver a arrancar.
        $this->trap(fn () => [SIGTERM, SIGINT], function () {
            $this->parar = true;
            $this->proceso?->stop(20);
        });

        while (! $this->parar) {
            $solicitud = SolicitudMaterial::with('curso')->whereIn('estado', ['en_curso', 'pendiente'])
                ->orderByRaw("estado = 'en_curso' desc")->orderBy('id')->first();
            if ($solicitud) {
                $this->procesar($solicitud);
            }
            if ($this->option('una')) {
                break;
            }
            if (! $solicitud) {
                sleep(20);
            }
        }

        return self::SUCCESS;
    }

    private function procesar(SolicitudMaterial $s): void
    {
        $codigo = $s->curso->codigo;
        if (! preg_match('/^[A-Z]{4}\d{4}$/', $codigo)) {
            $this->cerrar($s, 'error', 'Este curso no es un Certificado de Profesionalidad con código oficial.');
            return;
        }
        if ($s->tipo === 'presentacion' && ! $s->tieneMaterial()) {
            $this->cerrar($s, 'error', 'Primero hay que generar el material didáctico de ' . ($s->parte ?: 'este certificado') . '.');
            return;
        }

        $this->info(trim("{$codigo} {$s->parte}") . ": {$s->tipo}");
        $s->update(['estado' => 'en_curso', 'detalle' => 'Empezando', 'iniciada_en' => $s->iniciada_en ?? now()]);
        $carpeta = config('agentes.carpeta');
        $empezo = time();
        $segundos = 0;
        $this->proceso = new Process(
            [config('agentes.python'), '-u', 'vigilante.py', $codigo, $s->tipo === 'material' ? '--manuales' : '--diapositivas', ...($s->parte ? ['--solo', $s->parte] : [])],
            $carpeta,
            ['AGENTES_OLLAMA' => config('agentes.ollama'), 'AGENTES_REMOTO' => '1', 'AGENTES_REVISION' => config('agentes.revision') ? '1' : '0', 'AGENTES_COBERTURA' => config('agentes.cobertura') ? '1' : '0', 'PYTHONIOENCODING' => 'utf-8'],
            null,
            null,
        );
        $this->proceso->disableOutput(); // ya queda en agentes/datos/registros
        $this->proceso->start();
        while ($this->proceso->isRunning() && ! $this->parar) {
            sleep(1);
            if (++$segundos % 10 === 0 && ($detalle = $this->estado($empezo))) {
                $s->update(['detalle' => $detalle, ...$s->guardado()]);
            }
        }
        if ($this->parar) {
            return;
        }

        $bien = $this->proceso->getExitCode() === 0;
        if ($bien && $s->archivos()) {
            $this->cerrar($s, 'terminada', 'Es un borrador: revísalo antes de usarlo.');
        } else {
            $this->cerrar($s, 'error', $bien ? $this->loQueFalta($s->parte ? "{$codigo}_{$s->parte}" : $codigo) : ($this->estado($empezo) ?: 'El programa no ha arrancado.'));
        }
    }

    private function cerrar(SolicitudMaterial $s, string $estado, string $detalle): void
    {
        $s->update(['estado' => $estado, 'detalle' => mb_substr($detalle, 0, 480), 'terminada_en' => now(), ...$s->guardado()]);
        if ($estado === 'terminada') {
            SolicitudMaterialMail::enviar($s, true);
        } else {
            FalloMaterialMail::enviar($s); // solo a la administración
        }
        $this->info("{$s->curso->codigo}: {$estado}. {$detalle}");
    }

    /** Lo que cuenta el vigilante; vacío si el archivo es de un trabajo anterior. */
    private function estado(int $desde): string
    {
        $ruta = config('agentes.carpeta') . '/datos/estado.json';
        clearstatcache(true, $ruta);
        if (! is_file($ruta) || filemtime($ruta) < $desde) {
            return '';
        }
        $e = json_decode((string) file_get_contents($ruta), true) ?: [];
        $detalle = trim((string) preg_replace('/\s+/', ' ', $e['detalle'] ?? ''));

        return mb_substr(implode(' · ', array_filter([$e['progreso'] ?? '', $detalle])), 0, 300);
    }

    private function loQueFalta(string $codigo): string
    {
        $ruta = config('agentes.carpeta') . "/datos/informes/{$codigo}_visto_bueno.json";
        $falta = is_file($ruta) ? (json_decode((string) file_get_contents($ruta), true)['falta'] ?? []) : [];

        return $falta ? 'Sin visto bueno. Falta: ' . implode('; ', $falta) : 'Ha terminado, pero no se encuentra el documento.';
    }
}

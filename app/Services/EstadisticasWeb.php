<?php

namespace App\Services;

use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Visitas de la web según Cloudflare Web Analytics (sin cookies). Son datos agregados y pueden ser una estimación. */
class EstadisticasWeb
{
    public const PERIODOS = [7 => '7 días', 30 => '30 días'];
    private const API = 'https://api.cloudflare.com/client/v4/graphql';

    /** null si no está configurado; ['error' => …] si Cloudflare no responde bien. */
    public function resumen(int $dias): ?array
    {
        $c = config('services.cloudflare_analytics');
        if (! $c['cuenta'] || ! $c['clave']) {
            return null;
        }
        if ($guardado = Cache::get("visitas-web-{$dias}")) {
            return $guardado;
        }
        try {
            $r = Http::withToken($c['clave'])->timeout(8)->post(self::API, ['query' => $this->consulta($dias), 'variables' => ['cuenta' => $c['cuenta']]]);
            $datos = $r->json('data.viewer.accounts.0');
            if (! $r->ok() || $r->json('errors') || ! $datos) {
                throw new \RuntimeException("Cloudflare {$r->status()}: " . ($r->json('errors.0.message') ?? 'sin datos de la cuenta'));
            }
        } catch (\Throwable $e) {
            Log::warning('Estadísticas de visitas: ' . $e->getMessage());

            return ['error' => 'Cloudflare no ha devuelto las visitas. Vuelve a intentarlo en unos minutos; si continúa, revisa la clave de lectura.'];
        }
        $resumen = $this->ordenar($datos, $dias);
        Cache::put("visitas-web-{$dias}", $resumen, now()->addMinutes(10));

        return $resumen;
    }

    private function consulta(int $dias): string
    {
        $sitio = json_encode(array_values(config('services.cloudflare_analytics.sitio')));
        // Cloudflare agrupa por día en hora UTC.
        $hoy = now('UTC');
        $filtro = fn (int $desde, int $hasta) => "filter: {date_geq: \"{$hoy->copy()->subDays($desde)->toDateString()}\", date_leq: \"{$hoy->copy()->subDays($hasta)->toDateString()}\", requestHost_in: {$sitio}}";
        $actual = $filtro($dias - 1, 0);
        $grupo = fn (string $alias, string $campo, string $orden) => "{$alias}: rumPageloadEventsAdaptiveGroups(limit: 8, orderBy: [{$orden}], {$actual}) { count sum { visits } dimensions { valor: {$campo} } }";

        return 'query ($cuenta: string!) { viewer { accounts(filter: {accountTag: $cuenta}) { '
            . "dias: rumPageloadEventsAdaptiveGroups(limit: 100, orderBy: [date_ASC], {$actual}) { count sum { visits } dimensions { valor: date } } "
            . "anterior: rumPageloadEventsAdaptiveGroups(limit: 1, {$filtro(2 * $dias - 1, $dias)}) { count sum { visits } } "
            . $grupo('paginas', 'requestPath', 'count_DESC') . ' '
            . $grupo('origenes', 'refererHost', 'sum_visits_DESC') . ' '
            . $grupo('paises', 'countryName', 'sum_visits_DESC') . ' '
            . $grupo('dispositivos', 'deviceType', 'sum_visits_DESC')
            . ' } } }';
    }

    private function ordenar(array $d, int $dias): array
    {
        $porDia = collect($d['dias'] ?? [])->keyBy('dimensions.valor');
        $serie = collect(CarbonPeriod::create(now('UTC')->subDays($dias - 1)->startOfDay(), now('UTC')->startOfDay()))->map(fn ($dia) => [
            'dia' => $dia->toDateString(),
            'visitas' => (int) data_get($porDia, "{$dia->toDateString()}.sum.visits", 0),
            'vistas' => (int) data_get($porDia, "{$dia->toDateString()}.count", 0),
        ])->values()->all();
        $lista = fn (string $que, string $medida, callable $nombre) => collect($d[$que] ?? [])
            ->map(fn ($g) => ['nombre' => $nombre((string) $g['dimensions']['valor']), 'total' => (int) data_get($g, $medida)])
            ->filter(fn ($f) => $f['total'] > 0)->values()->all();
        $dispositivos = ['desktop' => 'Ordenador', 'mobile' => 'Móvil', 'tablet' => 'Tableta'];

        return [
            'visitas' => array_sum(array_column($serie, 'visitas')),
            'vistas' => array_sum(array_column($serie, 'vistas')),
            'anterior' => (int) data_get($d, 'anterior.0.sum.visits', 0),
            'serie' => $serie,
            'paginas' => $lista('paginas', 'count', fn ($v) => $v === '/' ? 'Inicio' : $v),
            'origenes' => $lista('origenes', 'sum.visits', fn ($v) => $v ?: 'Directo o desconocido'),
            'paises' => $lista('paises', 'sum.visits', fn ($v) => preg_match('/^[A-Z]{2}$/', $v) && class_exists(\Locale::class) ? \Locale::getDisplayRegion("-{$v}", 'es') : ($v ?: 'Desconocido')),
            'dispositivos' => $lista('dispositivos', 'sum.visits', fn ($v) => $dispositivos[$v] ?? ($v ?: 'Otros')),
        ];
    }
}

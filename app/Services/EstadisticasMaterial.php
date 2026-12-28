<?php

namespace App\Services;

/** Datos de los manuales terminados. Los publica el Director de los agentes, un archivo por manual (agentes/estadisticas.py). */
class EstadisticasMaterial
{
    public const FASES = ['redaccion' => 'Redacción', 'programa' => 'Comprobar el programa del BOE', 'revision' => 'Revisión', 'repaso' => 'Repaso final', 'otros' => 'Otros y trabajo interrumpido'];

    /** Certificados con sus módulos y unidades; en cada nivel, la suma de sus manuales. Primero, el último terminado. */
    public function certificados(): array
    {
        return $this->manuales()->groupBy('certificado')->map(fn ($suyos, $codigo) => [
            'codigo' => $codigo,
            'nombre' => $suyos[0]['certificado_nombre'],
            'datos' => $this->sumar($suyos),
            'modulos' => $suyos->groupBy('modulo')->sortKeys()->map(fn ($m, $modulo) => [
                'codigo' => $modulo,
                'nombre' => $m[0]['modulo_nombre'],
                'datos' => $this->sumar($m),
                // un módulo sin unidades es él mismo un manual
                'unidades' => $m->where('codigo', '!=', $modulo)->sortBy('codigo')
                    ->map(fn ($u) => ['codigo' => $u['codigo'], 'nombre' => $u['nombre'], 'datos' => $this->sumar(collect([$u]))])->values()->all(),
            ])->values()->all(),
        ])->sortByDesc('datos.terminado')->values()->all();
    }

    private function manuales()
    {
        return collect(glob(config('agentes.carpeta') . '/datos/estadisticas/*/*.json') ?: [])
            ->map(fn ($f) => json_decode((string) @file_get_contents($f), true))
            ->filter(fn ($d) => is_array($d) && isset($d['certificado'], $d['certificado_nombre'], $d['modulo'], $d['modulo_nombre'], $d['codigo'], $d['nombre'], $d['terminado'], $d['cobertura']['contenidos']['total'], $d['cobertura']['criterios']['total']))
            ->values();
    }

    private function sumar($manuales): array
    {
        $tiempos = $manuales->pluck('tiempo')->filter();

        return [
            'manuales' => $manuales->count(),
            'terminado' => $manuales->max('terminado'),
            ...collect(['temas', 'apartados', 'palabras', 'corregidos', 'comentarios', 'sin_comprobar'])->mapWithKeys(fn ($c) => [$c => $manuales->sum($c)])->all(),
            'cobertura' => collect(['contenidos', 'criterios'])->mapWithKeys(fn ($q) => [$q => [
                'cubiertos' => $manuales->sum("cobertura.$q.cubiertos"),
                'total' => $manuales->sum("cobertura.$q.total"),
            ]])->all(),
            'incompletos' => $manuales->flatMap(fn ($m) => array_map(fn ($x) => $manuales->count() > 1 ? "{$m['codigo']}: $x" : $x, $m['incompletos'] ?? []))->all(),
            'segundos' => $tiempos->sum('total'),
            'sin_tiempo' => $manuales->count() - $tiempos->count(),
            'interrumpido' => $tiempos->sum(fn ($t) => max(0, ($t['veces'] ?? 1) - 1)),
            'fases' => collect(self::FASES)->map(fn ($rotulo, $f) => ['nombre' => $rotulo, 'total' => $tiempos->sum("fases.$f")])->filter(fn ($f) => $f['total'] > 0)->values()->all(),
        ];
    }

    public static function duracion(int $segundos): string
    {
        $minutos = (int) round($segundos / 60);

        return $minutos < 60 ? "{$minutos} min" : intdiv($minutos, 60) . ' h ' . ($minutos % 60) . ' min';
    }
}

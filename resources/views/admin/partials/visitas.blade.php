@php $n = fn ($v) => number_format($v, 0, ',', '.'); @endphp
<section id="visitas" class="st-seccion">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="st-cabecera mb-0">Visitas a la web</h2>
        @if($visitas && ! isset($visitas['error']))
            <div class="btn-group btn-group-sm" role="group" aria-label="Periodo">
                @foreach(\App\Services\EstadisticasWeb::PERIODOS as $valor => $rotulo)
                    <a href="{{ route('admin.stats', ['dias' => $valor]) }}#visitas" class="btn {{ $dias === $valor ? 'btn-primary' : 'btn-secondary' }}" @if($dias === $valor) aria-current="true" @endif>{{ $rotulo }}</a>
                @endforeach
            </div>
        @endif
    </div>

    @if(! $visitas)
        <div class="rf-panel st-panel">
            <p class="mb-1 fw-semibold">Falta conectar las visitas</p>
            <p class="small text-muted mb-0">Aparecerán aquí cuando se guarde en el servidor la clave de lectura de Cloudflare Web Analytics.</p>
        </div>
    @elseif(isset($visitas['error']))
        <div class="alert alert-warning mb-0">{{ $visitas['error'] }}</div>
    @else
        @php
            $medio = $visitas['visitas'] / $dias;
            $cambio = $visitas['anterior'] ? ($visitas['visitas'] / $visitas['anterior'] - 1) * 100 : null;
            $techo = max(1, collect($visitas['serie'])->max('visitas'));
        @endphp
        <div class="row g-3 mb-3">
            <div class="col-lg-3 col-6"><div class="rf-kpi-card"><div class="rf-kpi-label">Visitas</div><div class="rf-kpi-value">{{ $n($visitas['visitas']) }}</div></div></div>
            <div class="col-lg-3 col-6"><div class="rf-kpi-card"><div class="rf-kpi-label">Páginas vistas</div><div class="rf-kpi-value">{{ $n($visitas['vistas']) }}</div></div></div>
            <div class="col-lg-3 col-6"><div class="rf-kpi-card"><div class="rf-kpi-label">Media diaria</div><div class="rf-kpi-value">{{ number_format($medio, 1, ',', '.') }}</div></div></div>
            <div class="col-lg-3 col-6"><div class="rf-kpi-card"><div class="rf-kpi-label">Frente a los {{ $dias }} días previos</div><div class="rf-kpi-value">{{ $cambio === null ? '—' : ($cambio >= 0 ? '+' : '−') . number_format(abs($cambio), 0, ',', '.') . ' %' }}</div></div></div>
        </div>

        <div class="rf-panel st-panel mb-3">
            <h3 class="st-titulo">Visitas por día</h3>
            <div class="st-grafico" role="group" aria-label="Visitas por día. Los valores están en la tabla que sigue.">
                <span class="st-techo rf-tabular">{{ $n($techo) }}</span>
                <div class="st-columnas">
                    @foreach($visitas['serie'] as $i => $d)
                        @php $fecha = \Carbon\Carbon::parse($d['dia'])->locale('es'); @endphp
                        <div class="st-dia {{ $i < $dias / 4 ? 'st-izq' : ($i >= $dias * 3 / 4 ? 'st-der' : '') }}" tabindex="0" aria-label="{{ $fecha->translatedFormat('j \d\e F') }}: {{ $n($d['visitas']) }} visitas y {{ $n($d['vistas']) }} páginas vistas">
                            <span class="st-columna" style="height: {{ round($d['visitas'] / $techo * 100, 1) }}%"></span>
                            <span class="st-detalle" aria-hidden="true"><strong>{{ $n($d['visitas']) }} visitas</strong><br>{{ $n($d['vistas']) }} páginas vistas<br>{{ $fecha->translatedFormat('D j M') }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="st-eje rf-tabular">
                    @foreach([0, intdiv($dias - 1, 2), $dias - 1] as $i)
                        <span>{{ \Carbon\Carbon::parse($visitas['serie'][$i]['dia'])->locale('es')->translatedFormat('j M') }}</span>
                    @endforeach
                </div>
            </div>
            <details class="small mt-3">
                <summary>Ver los datos en una tabla</summary>
                <table class="table table-sm rf-table mt-2">
                    <thead><tr><th>Día</th><th class="text-end">Visitas</th><th class="text-end">Páginas vistas</th></tr></thead>
                    <tbody>
                        @foreach(array_reverse($visitas['serie']) as $d)
                            <tr><td>{{ \Carbon\Carbon::parse($d['dia'])->format('d/m/Y') }}</td><td class="text-end rf-tabular">{{ $n($d['visitas']) }}</td><td class="text-end rf-tabular">{{ $n($d['vistas']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </div>

        <div class="row g-3">
            <div class="col-md-6">@include('admin.partials.ranking', ['titulo' => 'Páginas más vistas', 'filas' => $visitas['paginas']])</div>
            <div class="col-md-6">@include('admin.partials.ranking', ['titulo' => 'De dónde vienen las visitas', 'filas' => $visitas['origenes']])</div>
            <div class="col-md-6">@include('admin.partials.ranking', ['titulo' => 'Países', 'filas' => $visitas['paises']])</div>
            <div class="col-md-6">@include('admin.partials.ranking', ['titulo' => 'Dispositivos', 'filas' => $visitas['dispositivos']])</div>
        </div>
        <p class="small text-muted mt-2 mb-0">Datos agregados y sin cookies de Cloudflare Web Analytics, solo de las páginas públicas. Los días van en hora UTC y se actualizan cada 10 minutos.</p>
    @endif
</section>

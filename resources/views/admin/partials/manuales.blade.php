{{-- Datos de cada manual terminado: $manuales, de EstadisticasMaterial --}}
<h3 class="st-titulo mt-4">Datos de los manuales terminados</h3>
@if(! $manuales)
    <div class="rf-panel st-panel"><p class="small text-muted mb-0">Todavía no hay manuales terminados. Los datos aparecerán aquí en cuanto el Director dé por acabado el primero.</p></div>
@else
    @php $fichas = []; @endphp
    <div class="row g-3 mb-3" id="st-manuales">
        <div class="col-md-4">
            <label class="form-label small" for="st-certificado">Certificado</label>
            <select class="form-select" id="st-certificado" autocomplete="off">
                @foreach($manuales as $c)
                    @php $fichas[$c['codigo']] = ["{$c['codigo']} · {$c['nombre']}", $c['datos']]; @endphp
                    <option value="{{ $c['codigo'] }}">{{ $c['codigo'] }} · {{ $c['nombre'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small" for="st-modulo">Módulo</label>
            <select class="form-select" id="st-modulo" autocomplete="off">
                <option value="">Todos los módulos terminados</option>
                @foreach($manuales as $c)
                    @foreach($c['modulos'] as $m)
                        @php $fichas["{$c['codigo']}/{$m['codigo']}"] = ["{$m['codigo']} · {$m['nombre']}", $m['datos']]; @endphp
                        <option value="{{ $c['codigo'] }}/{{ $m['codigo'] }}">{{ $m['codigo'] }} · {{ $m['nombre'] }}</option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small" for="st-unidad">Unidad formativa</label>
            <select class="form-select" id="st-unidad" autocomplete="off">
                <option value="">Todas las unidades terminadas</option>
                @foreach($manuales as $c)
                    @foreach($c['modulos'] as $m)
                        @foreach($m['unidades'] as $u)
                            @php $fichas["{$c['codigo']}/{$m['codigo']}/{$u['codigo']}"] = ["{$u['codigo']} · {$u['nombre']}", $u['datos']]; @endphp
                            <option value="{{ $c['codigo'] }}/{{ $m['codigo'] }}/{{ $u['codigo'] }}">{{ $u['codigo'] }} · {{ $u['nombre'] }}</option>
                        @endforeach
                    @endforeach
                @endforeach
            </select>
        </div>
    </div>

    @foreach($fichas as $clave => [$titulo, $d])
        @php
            $cubiertos = $d['cobertura']['contenidos']['cubiertos'] + $d['cobertura']['criterios']['cubiertos'];
            $exigidos = $d['cobertura']['contenidos']['total'] + $d['cobertura']['criterios']['total'];
        @endphp
        <div data-ficha="{{ $clave }}" @if(! $loop->first) hidden @endif>
            <p class="mb-3"><strong>{{ $titulo }}</strong><br>
                <span class="small text-muted">{{ $d['manuales'] === 1 ? '1 manual terminado' : "{$d['manuales']} manuales terminados" }} · {{ $n($d['temas']) }} temas · {{ $n($d['apartados']) }} apartados · último, el {{ \Carbon\Carbon::parse($d['terminado'])->format('d/m/Y \a \l\a\s H:i') }}</span></p>
            <div class="row g-3 mb-3">
                @foreach([
                    'Tiempo de trabajo' => $d['segundos'] ? \App\Services\EstadisticasMaterial::duracion($d['segundos']) : 'Sin datos',
                    'Palabras' => $n($d['palabras']),
                    'Errores corregidos' => $n($d['corregidos']),
                    'Comentarios por revisar' => $n($d['comentarios']),
                ] as $rotulo => $valor)
                    <div class="col-lg-3 col-6"><div class="rf-kpi-card"><div class="rf-kpi-label">{{ $rotulo }}</div><div class="rf-kpi-value">{{ $valor }}</div></div></div>
                @endforeach
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    @include('admin.partials.ranking', ['titulo' => 'En qué se va el tiempo', 'vacio' => 'No hay registros de tiempo de este manual.', 'filas' => array_map(fn ($f) => [...$f, 'texto' => \App\Services\EstadisticasMaterial::duracion($f['total'])], $d['fases'])])
                </div>
                <div class="col-md-6">
                    <div class="rf-panel st-panel">
                        <h3 class="st-titulo">Programa oficial del BOE cubierto: {{ $cubiertos }} de {{ $exigidos }}</h3>
                        @foreach(['contenidos' => 'Contenidos', 'criterios' => 'Criterios de evaluación'] as $q => $rotulo)
                            @php ['cubiertos' => $si, 'total' => $total] = $d['cobertura'][$q]; @endphp
                            <div class="st-fila">
                                <div class="d-flex justify-content-between gap-3"><span>{{ $rotulo }}</span><span class="fw-semibold rf-tabular">{{ $si }} de {{ $total }}</span></div>
                                <div class="st-barra" aria-hidden="true"><span style="width: {{ $total ? round($si / $total * 100, 1) : 0 }}%"></span></div>
                            </div>
                        @endforeach
                        @if($d['incompletos'])
                            <details class="small mt-3"><summary>Ver lo que falta o está incompleto ({{ count($d['incompletos']) }})</summary>
                                <ul class="mt-2 mb-0 ps-3">@foreach($d['incompletos'] as $x)<li>{{ $x }}</li>@endforeach</ul></details>
                        @endif
                        @if($d['sin_comprobar'])
                            <p class="small text-danger mt-3 mb-0">{{ $d['sin_comprobar'] === 1 ? 'Hay 1 comprobación que no se pudo hacer' : "Hay {$d['sin_comprobar']} comprobaciones que no se pudieron hacer" }}: está indicado en el Word.</p>
                        @endif
                    </div>
                </div>
            </div>
            @if($d['interrumpido'] || ($d['sin_tiempo'] && $d['segundos']))
                <p class="small text-muted mt-2 mb-0">
                    @if($d['interrumpido']) El trabajo se interrumpió y se retomó {{ $d['interrumpido'] === 1 ? 'una vez' : "{$d['interrumpido']} veces" }}: el tiempo real puede ser algo mayor. @endif
                    @if($d['sin_tiempo'] && $d['segundos']) {{ $d['sin_tiempo'] === 1 ? 'Falta el tiempo de 1 manual' : "Falta el tiempo de {$d['sin_tiempo']} manuales" }}, sin registro. @endif
                </p>
            @endif
        </div>
    @endforeach

    <script>
    (() => {
        const [certificado, modulo, unidad] = ['certificado', 'modulo', 'unidad'].map(x => document.getElementById(`st-${x}`));
        const opciones = new Map([modulo, unidad].map(s => [s, [...s.options]]));
        // Cada desplegable ofrece solo lo que cuelga de la elección anterior
        const llenar = (lista, padre) => {
            const suyas = opciones.get(lista).filter(o => !o.value || (padre && o.value.startsWith(padre + '/')));
            lista.replaceChildren(...suyas);
            lista.value = '';
            lista.disabled = suyas.length < 2;
        };
        const mostrar = () => {
            const clave = unidad.value || modulo.value || certificado.value;
            document.querySelectorAll('[data-ficha]').forEach(f => f.hidden = f.dataset.ficha !== clave);
        };
        certificado.addEventListener('change', () => { llenar(modulo, certificado.value); llenar(unidad, ''); mostrar(); });
        modulo.addEventListener('change', () => { llenar(unidad, modulo.value); mostrar(); });
        unidad.addEventListener('change', mostrar);
        llenar(modulo, certificado.value);
        llenar(unidad, '');
        mostrar();
    })();
    </script>
@endif

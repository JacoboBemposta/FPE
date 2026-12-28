@extends('layouts.app')

@section('title', 'Panel de Estadísticas — Administración')

@section('content')
@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $euros = fn ($v) => number_format($v, 2, ',', '.') . ' €';
    $mes = fn ($m) => \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::parse($m . '-01')->locale('es')->translatedFormat('F Y'));
    $roles = ['academia' => 'Academias', 'profesor' => 'Docentes', 'alumno' => 'Alumnos', 'admin' => 'Administración'];
    $contextos = ['academia_a_docente' => 'De academia a docente', 'profesor_a_academia' => 'De docente a academia', 'docente_a_academia' => 'De docente a academia', 'alumno_a_academia' => 'De alumno a academia', 'registro' => 'Registro', 'notificacion' => 'Notificación', 'comunicado' => 'Comunicado'];
    $nombreContexto = fn ($c) => $contextos[$c] ?? \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', (string) $c));
    $estados = ['sent' => ['Enviado', 'success'], 'enviado' => ['Enviado', 'success'], 'failed' => ['Fallido', 'danger'], 'error' => ['Fallido', 'danger']];
    $estado = fn ($e) => $estados[$e] ?? [\Illuminate\Support\Str::ucfirst((string) $e), 'warning'];
    $porMeses = fn ($serie) => $serie->map(fn ($total, $m) => ['nombre' => $mes($m), 'total' => $total])->reverse()->values()->all();
@endphp
<style>
    .st-seccion { margin-bottom: 3rem; scroll-margin-top: 90px; }
    .st-cabecera { font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem; }
    .st-titulo { font-size: 0.92rem; font-weight: 600; margin-bottom: 1rem; }
    .st-panel { padding: 1.25rem; }
    .st-fila { font-size: 0.86rem; }
    .st-fila + .st-fila { margin-top: 0.7rem; }
    .st-barra { height: 6px; margin-top: 0.3rem; background: var(--rf-bg-subtle); border-radius: 3px; }
    .st-barra span { display: block; height: 100%; background: var(--rf-accent); border-radius: 0 3px 3px 0; }
    .st-grafico { position: relative; padding-top: 1.1rem; }
    .st-techo { position: absolute; top: 0; left: 0; font-size: 0.72rem; color: var(--rf-ink-muted); }
    .st-columnas { display: flex; gap: 2px; height: 180px; border-top: 1px solid var(--rf-border); border-bottom: 1px solid var(--rf-border-strong); }
    .st-dia { position: relative; flex: 1 1 0; min-width: 0; display: flex; align-items: flex-end; justify-content: center; outline: none; }
    .st-columna { width: 100%; max-width: 24px; background: var(--rf-accent); border-radius: 4px 4px 0 0; }
    .st-dia:hover, .st-dia:focus-visible { background: var(--rf-accent-soft); }
    .st-dia:hover .st-columna, .st-dia:focus-visible .st-columna { background: var(--rf-brand); }
    .st-detalle { display: none; position: absolute; z-index: 5; bottom: calc(100% + 4px); left: 50%; transform: translateX(-50%); padding: 0.45rem 0.65rem; font-size: 0.75rem; line-height: 1.45; white-space: nowrap; color: var(--rf-ink-secondary); background: var(--rf-bg-surface); border: 1px solid var(--rf-border-strong); border-radius: var(--rf-radius-sm); box-shadow: var(--rf-shadow-md); pointer-events: none; }
    .st-izq .st-detalle { left: 0; transform: none; }
    .st-der .st-detalle { left: auto; right: 0; transform: none; }
    .st-dia:hover .st-detalle, .st-dia:focus-visible .st-detalle { display: block; }
    #st-manuales .form-select { padding-right: 2.5rem; text-overflow: ellipsis; }
    #registro-correos { scroll-margin-top: 90px; }
    .st-eje { display: flex; justify-content: space-between; margin-top: 0.35rem; font-size: 0.72rem; color: var(--rf-ink-muted); }
</style>
<div class="container rf-workspace px-3">

    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Analítica de Plataforma</span>
            <h1 class="rf-page-title">Panel de Estadísticas</h1>
            <p class="rf-page-subtitle">Visitas, usuarios, material, suscripciones y correos.</p>
        </div>
        <div class="rf-toolbar-actions">
            <a href="{{ route('admin.stripe.sync') }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-rotate"></i>Stripe Sync</a>
            <a href="{{ route('admin.panel') }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i>Panel Admin</a>
        </div>
    </div>

    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Secciones">
        @foreach(['visitas' => 'Visitas', 'usuarios' => 'Usuarios', 'material' => 'Material', 'suscripciones' => 'Suscripciones', 'correos' => 'Correos'] as $ancla => $rotulo)
            <a href="#{{ $ancla }}" class="btn btn-secondary btn-sm">{{ $rotulo }}</a>
        @endforeach
    </nav>

    @include('admin.partials.visitas')

    <section id="usuarios" class="st-seccion">
        <h2 class="st-cabecera">Usuarios</h2>
        <div class="row g-3 mb-3">
            @foreach(['Total' => 'total_usuarios', 'Activos' => 'usuarios_activos', 'Inactivos' => 'usuarios_inactivos'] as $rotulo => $clave)
                <div class="col-4"><div class="rf-kpi-card"><div class="rf-kpi-label">{{ $rotulo }}</div><div class="rf-kpi-value">{{ $n($userStats[$clave]) }}</div></div></div>
            @endforeach
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                @include('admin.partials.ranking', ['titulo' => 'Por perfil', 'filas' => $usuariosPorRol->sortByDesc('total')->map(fn ($r) => ['nombre' => $roles[$r->rol] ?? 'Sin perfil elegido', 'total' => $r->total, 'texto' => $n($r->total) . ' · ' . number_format($r->total / max(1, $userStats['total_usuarios']) * 100, 0) . ' %'])->values()->all()])
            </div>
            <div class="col-md-6">@include('admin.partials.ranking', ['titulo' => 'Altas por mes', 'filas' => $porMeses($evolucionUsuarios)])</div>
        </div>
    </section>

    <section id="material" class="st-seccion">
        <h2 class="st-cabecera">Material didáctico solicitado</h2>
        <div class="row g-3">
            @foreach(['terminada' => 'Terminadas', 'en_curso' => 'En curso', 'pendiente' => 'Pendientes', 'error' => 'Con fallo'] as $clave => $rotulo)
                <div class="col-lg-3 col-6"><div class="rf-kpi-card"><div class="rf-kpi-label">{{ $rotulo }}</div><div class="rf-kpi-value">{{ $n($material[$clave] ?? 0) }}</div></div></div>
            @endforeach
        </div>
        @include('admin.partials.manuales')
    </section>

    <section id="suscripciones" class="st-seccion">
        <h2 class="st-cabecera">Suscripciones e ingresos</h2>
        @if(! $subscriptionStats['total_suscripciones'] && ! $subscriptionStats['ingresos_totales'])
            <div class="rf-panel st-panel"><p class="small text-muted mb-0">Todavía no hay suscripciones ni pagos registrados.</p></div>
        @else
            <div class="row g-3 mb-3">
                @foreach(['Activas' => $n($subscriptionStats['suscripciones_activas']), 'Vencen en 7 días' => $n($subscriptionStats['suscripciones_por_vencer']), 'Ingresos del mes' => $euros($subscriptionStats['ingresos_mes_actual']), 'Ingresos del año' => $euros($subscriptionStats['ingresos_anio_actual'])] as $rotulo => $valor)
                    <div class="col-lg-3 col-6"><div class="rf-kpi-card"><div class="rf-kpi-label">{{ $rotulo }}</div><div class="rf-kpi-value">{{ $valor }}</div></div></div>
                @endforeach
            </div>
            <div class="row g-3">
                <div class="col-md-6">@include('admin.partials.ranking', ['titulo' => 'Suscripciones por plan', 'filas' => $suscripcionesPorPlan->map(fn ($p) => ['nombre' => $p->plan, 'total' => $p->total])->all()])</div>
                <div class="col-md-6">@include('admin.partials.ranking', ['titulo' => 'Ingresos por perfil', 'filas' => $ingresosPorTipo->map(fn ($t) => ['nombre' => $t->tipo === 'academia' ? 'Academias' : 'Docentes', 'total' => $t->total_ingresos, 'texto' => $euros($t->total_ingresos)])->all()])</div>
                <div class="col-md-6">@include('admin.partials.ranking', ['titulo' => 'Ingresos por mes', 'filas' => $ingresosMensuales->map(fn ($i) => ['nombre' => $mes(sprintf('%d-%02d', $i->year, $i->month)), 'total' => $i->total, 'texto' => $euros($i->total)])->all()])</div>
                <div class="col-md-6">@include('admin.partials.ranking', ['titulo' => 'Principales suscriptores', 'filas' => $topSuscriptores->map(fn ($u) => ['nombre' => $u->name, 'total' => $u->total_pagado, 'texto' => $euros($u->total_pagado)])->all()])</div>
            </div>
        @endif
    </section>

    <section id="correos" class="st-seccion">
        <h2 class="st-cabecera">Correos enviados</h2>
        <div class="row g-3 mb-3">
            @foreach(['Total' => 'total', 'Hoy' => 'enviados_hoy', 'Últimos 7 días' => 'enviados_semana', 'Último mes' => 'enviados_mes'] as $rotulo => $clave)
                <div class="col-lg-3 col-6"><div class="rf-kpi-card"><div class="rf-kpi-label">{{ $rotulo }}</div><div class="rf-kpi-value">{{ $n($stats[$clave]) }}</div></div></div>
            @endforeach
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-4">@include('admin.partials.ranking', ['titulo' => 'Por motivo', 'filas' => $porContexto->map(fn ($c) => ['nombre' => $nombreContexto($c->contexto), 'total' => $c->total] + ($c->contexto ? ['enlace' => route('admin.stats.contexto', $c->contexto)] : []))->all()])</div>
            <div class="col-md-4">@include('admin.partials.ranking', ['titulo' => 'Por mes', 'filas' => $porMeses($evolucion)])</div>
            <div class="col-md-4">@include('admin.partials.ranking', ['titulo' => 'Por resultado', 'filas' => $porEstado->map(fn ($e) => ['nombre' => $estado($e->status)[0], 'total' => $e->total])->all()])</div>
        </div>

        <form action="{{ route('admin.stats.buscar-emails') }}" method="GET" class="rf-filter-card mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="st-tipo">Buscar por</label>
                    <select name="tipo" id="st-tipo" class="form-select form-select-sm">
                        <option value="email">Correo destinatario</option>
                        <option value="remitente">Remitente</option>
                        <option value="contexto">Motivo</option>
                    </select>
                </div>
                <div class="col-md-7">
                    <label class="form-label" for="st-busqueda">Texto</label>
                    <input type="text" name="busqueda" id="st-busqueda" class="form-control form-control-sm" placeholder="Correo, nombre o motivo" minlength="2" required>
                </div>
                <div class="col-md-2 d-grid"><button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-search"></i>Buscar</button></div>
            </div>
        </form>

        <div class="rf-table-card" id="registro-correos">
            <div class="rf-table-meta"><span class="fw-semibold text-dark">Registro de correos</span></div>
            <div class="table-responsive">
                <table class="table rf-table">
                    <thead><tr><th>Fecha</th><th>Remitente</th><th>Destinatario</th><th>Motivo</th><th>Resultado</th></tr></thead>
                    <tbody>
                        @forelse($ultimosEmails as $email)
                            <tr>
                                <td class="small text-muted rf-tabular text-nowrap">{{ \Carbon\Carbon::parse($email->created_at)->format('d/m/Y H:i') }}</td>
                                <td>
                                    <div class="fw-medium">{{ $email->remitente_nombre ?? 'Cuenta eliminada' }}</div>
                                    <div class="small text-muted">{{ $email->remitente_email_db }}</div>
                                </td>
                                <td class="small">{{ $email->destinatario_email }}</td>
                                <td>{{ $nombreContexto($email->contexto) }}</td>
                                <td><span class="rf-status-badge rf-status-{{ $estado($email->status)[1] }}">{{ $estado($email->status)[0] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Todavía no se ha enviado ningún correo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($ultimosEmails->hasPages())
                <nav class="d-flex align-items-center justify-content-between gap-2 p-3 border-top" aria-label="Páginas del registro de correos">
                    <a class="btn btn-secondary btn-sm @if($ultimosEmails->onFirstPage()) disabled @endif" @if($ultimosEmails->onFirstPage()) aria-disabled="true" tabindex="-1" @else href="{{ $ultimosEmails->previousPageUrl() }}" @endif>Anteriores</a>
                    <span class="small text-muted rf-tabular">Página {{ $n($ultimosEmails->currentPage()) }} de {{ $n($ultimosEmails->lastPage()) }}</span>
                    <a class="btn btn-secondary btn-sm @if(! $ultimosEmails->hasMorePages()) disabled @endif" @if(! $ultimosEmails->hasMorePages()) aria-disabled="true" tabindex="-1" @else href="{{ $ultimosEmails->nextPageUrl() }}" @endif>Siguientes</a>
                </nav>
            @endif
        </div>
    </section>
</div>
@endsection

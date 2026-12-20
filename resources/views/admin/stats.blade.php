@extends('layouts.app')

@section('title', 'Panel de Estadísticas — Administración')

@section('content')
<div class="container rf-workspace">

    <!-- Cabecera -->
    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Analítica de Plataforma</span>
            <h1 class="rf-page-title">Panel de Estadísticas</h1>
            <p class="rf-page-subtitle">Métricas globales de usuarios, suscripciones e historial de comunicaciones.</p>
        </div>
        <div class="rf-toolbar-actions">
            <a href="{{ route('admin.stripe.sync') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-rotate"></i>Stripe Sync
            </a>
            <a href="{{ route('admin.panel') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i>Panel Admin
            </a>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 1. ESTADÍSTICAS DE USUARIOS                               -->
    <!-- ========================================================= -->
    <div class="mb-5">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="h6 fw-bold text-uppercase text-muted mb-0" style="letter-spacing: 0.05em;">1. Comunidad de usuarios</h2>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-2 col-md-4 col-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Total usuarios</div>
                    <div class="rf-kpi-value">{{ number_format($userStats['total_usuarios']) }}</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Academias</div>
                    <div class="rf-kpi-value">{{ number_format($userStats['total_academias']) }}</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Docentes</div>
                    <div class="rf-kpi-value">{{ number_format($userStats['total_profesores']) }}</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Alumnos</div>
                    <div class="rf-kpi-value">{{ number_format($userStats['total_alumnos']) }}</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Activos</div>
                    <div class="rf-kpi-value" style="color: var(--rf-success);">{{ number_format($userStats['usuarios_activos']) }}</div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Inactivos</div>
                    <div class="rf-kpi-value text-muted">{{ number_format($userStats['usuarios_inactivos']) }}</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="rf-table-card h-100">
                    <div class="rf-table-meta">
                        <span class="fw-semibold text-dark">Distribución por rol</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>Rol</th>
                                    <th>Usuarios</th>
                                    <th>Cuota</th>
                                    <th style="width: 35%;">Proporción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $totalUsers = $userStats['total_usuarios']; @endphp
                                @foreach($usuariosPorRol as $rol)
                                    @php
                                        $porcentaje = $totalUsers > 0 ? ($rol->total / $totalUsers) * 100 : 0;
                                        $rolNombre = match($rol->rol) {
                                            'academia' => 'Academia',
                                            'profesor' => 'Docente',
                                            'alumno'   => 'Alumno',
                                            default    => $rol->rol ?: 'Sin rol'
                                        };
                                    @endphp
                                    <tr>
                                        <td><span class="rf-status-badge rf-status-neutral">{{ $rolNombre }}</span></td>
                                        <td class="fw-semibold rf-tabular">{{ number_format($rol->total) }}</td>
                                        <td class="text-muted rf-tabular">{{ number_format($porcentaje, 1) }}%</td>
                                        <td>
                                            <div class="progress" style="height: 8px; background-color: var(--rf-bg-subtle);">
                                                <div class="progress-bar" role="progressbar" style="width: {{ $porcentaje }}%; background-color: var(--rf-brand);" aria-valuenow="{{ $porcentaje }}" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr style="background-color: var(--rf-bg-subtle);">
                                    <th class="py-2 px-3 small">Total</th>
                                    <th class="py-2 px-3 small rf-tabular">{{ number_format($totalUsers) }}</th>
                                    <th class="py-2 px-3 small">100%</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="rf-table-card h-100">
                    <div class="rf-table-meta">
                        <span class="fw-semibold text-dark">Altas de usuarios (últimos 6 meses)</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>Mes</th>
                                    <th>Nuevas altas</th>
                                    <th style="width: 45%;">Tendencia</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $maxUsuarios = $evolucionUsuarios->max('total'); @endphp
                                @foreach($evolucionUsuarios as $item)
                                    @php $width = $maxUsuarios > 0 ? ($item->total / $maxUsuarios) * 100 : 0; @endphp
                                    <tr>
                                        <td class="rf-mono small">{{ \Carbon\Carbon::parse($item->mes . '-01')->format('M Y') }}</td>
                                        <td class="fw-semibold rf-tabular">{{ $item->total }}</td>
                                        <td>
                                            <div class="progress" style="height: 8px; background-color: var(--rf-bg-subtle);">
                                                <div class="progress-bar" role="progressbar" style="width: {{ $width }}%; background-color: var(--rf-accent);" aria-valuenow="{{ $item->total }}" aria-valuemin="0" aria-valuemax="{{ $maxUsuarios }}"></div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 2. ESTADÍSTICAS DE SUSCRIPCIONES                          -->
    <!-- ========================================================= -->
    <div class="mb-5">
        <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.05em;">2. Suscripciones e ingresos</h2>

        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Suscripciones activas</div>
                    <div class="rf-kpi-value">{{ $subscriptionStats['suscripciones_activas'] ?? 0 }}</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Ingresos mes actual</div>
                    <div class="rf-kpi-value">{{ number_format($subscriptionStats['ingresos_mes_actual'] ?? 0, 2) }} €</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Ingresos año actual</div>
                    <div class="rf-kpi-value">{{ number_format($subscriptionStats['ingresos_anio_actual'] ?? 0, 2) }} €</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Vencen en 7 días</div>
                    <div class="rf-kpi-value" style="color: var(--rf-warning);">{{ $subscriptionStats['suscripciones_por_vencer'] ?? 0 }}</div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="rf-table-card h-100">
                    <div class="rf-table-meta">
                        <span class="fw-semibold text-dark">Ingresos por perfil</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>Perfil</th>
                                    <th>Suscripciones</th>
                                    <th class="text-end">Ingresos</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($ingresosPorTipo && $ingresosPorTipo->count() > 0)
                                    @foreach($ingresosPorTipo as $tipo)
                                        <tr>
                                            <td>
                                                <span class="rf-status-badge rf-status-neutral">
                                                    {{ $tipo->tipo == 'academia' ? 'Academias' : 'Docentes' }}
                                                </span>
                                            </td>
                                            <td class="rf-tabular">{{ $tipo->total_suscripciones ?? 0 }}</td>
                                            <td class="text-end fw-semibold rf-tabular">{{ number_format($tipo->total_ingresos ?? 0, 2) }} €</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">Sin datos de suscripción registrados</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="rf-table-card h-100">
                    <div class="rf-table-meta">
                        <span class="fw-semibold text-dark">Suscripciones por plan</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>Plan</th>
                                    <th>Cantidad</th>
                                    <th style="width: 45%;">Cuota</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $totalSuscripciones = $subscriptionStats['total_suscripciones'] ?? 0; @endphp
                                @if($suscripcionesPorPlan && $suscripcionesPorPlan->count() > 0)
                                    @foreach($suscripcionesPorPlan as $plan)
                                        @php $porcentaje = $totalSuscripciones > 0 ? ($plan->total / $totalSuscripciones) * 100 : 0; @endphp
                                        <tr>
                                            <td class="fw-medium">{{ $plan->plan }}</td>
                                            <td class="rf-tabular">{{ $plan->total }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 8px; background-color: var(--rf-bg-subtle);">
                                                        <div class="progress-bar" role="progressbar" style="width: {{ $porcentaje }}%; background-color: var(--rf-brand);"></div>
                                                    </div>
                                                    <span class="small text-muted rf-tabular">{{ number_format($porcentaje, 1) }}%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">Sin planes activos registrados</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="rf-table-card h-100">
                    <div class="rf-table-meta">
                        <span class="fw-semibold text-dark">Principales suscriptores (Top 10)</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Usuario</th>
                                    <th>Rol</th>
                                    <th class="text-end">Total abonado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($topSuscriptores && $topSuscriptores->count() > 0)
                                    @foreach($topSuscriptores as $index => $suscriptor)
                                        <tr>
                                            <td class="rf-mono small text-muted">{{ $index + 1 }}</td>
                                            <td class="fw-medium">{{ $suscriptor->name }}</td>
                                            <td>
                                                <span class="rf-status-badge rf-status-neutral">
                                                    {{ $suscriptor->rol == 'academia' ? 'Academia' : 'Docente' }}
                                                </span>
                                            </td>
                                            <td class="text-end fw-semibold rf-tabular">{{ number_format($suscriptor->total_pagado, 2) }} €</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No hay suscriptores registrados</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="rf-table-card h-100">
                    <div class="rf-table-meta">
                        <span class="fw-semibold text-dark">Evolución de ingresos (últimos 6 meses)</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>Mes</th>
                                    <th>Importe</th>
                                    <th style="width: 45%;">Tendencia</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($ingresosMensuales && $ingresosMensuales->count() > 0)
                                    @php $maxIngresos = $ingresosMensuales->max('total') ?? 1; @endphp
                                    @foreach($ingresosMensuales as $item)
                                        @php $width = $maxIngresos > 0 ? ($item->total / $maxIngresos) * 100 : 0; @endphp
                                        <tr>
                                            <td class="rf-mono small">{{ \Carbon\Carbon::parse($item->year . '-' . $item->month . '-01')->format('M Y') }}</td>
                                            <td class="fw-semibold rf-tabular">{{ number_format($item->total, 2) }} €</td>
                                            <td>
                                                <div class="progress" style="height: 8px; background-color: var(--rf-bg-subtle);">
                                                    <div class="progress-bar" role="progressbar" style="width: {{ $width }}%; background-color: var(--rf-success);"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">Sin datos de facturación mensual</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 3. ESTADÍSTICAS Y TRAZABILIDAD DE EMAILS                  -->
    <!-- ========================================================= -->
    <div>
        <h2 class="h6 fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.05em;">3. Comunicaciones y correos enviados</h2>

        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Total enviados</div>
                    <div class="rf-kpi-value">{{ number_format($stats['total']) }}</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Enviados hoy</div>
                    <div class="rf-kpi-value">{{ $stats['enviados_hoy'] }}</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Esta semana</div>
                    <div class="rf-kpi-value">{{ $stats['enviados_semana'] }}</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="rf-kpi-card">
                    <div class="rf-kpi-label">Este mes</div>
                    <div class="rf-kpi-value">{{ $stats['enviados_mes'] }}</div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="rf-table-card h-100">
                    <div class="rf-table-meta">
                        <span class="fw-semibold text-dark">Volumen por contexto</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>Contexto</th>
                                    <th>Envíos</th>
                                    <th>Proporción</th>
                                    <th class="text-end">Listado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $total = $stats['total']; @endphp
                                @foreach($porContexto as $item)
                                    @php $porcentaje = $total > 0 ? ($item->total / $total) * 100 : 0; @endphp
                                    <tr>
                                        <td><span class="rf-code">{{ $item->contexto }}</span></td>
                                        <td class="fw-semibold rf-tabular">{{ $item->total }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height: 8px; background-color: var(--rf-bg-subtle);">
                                                    <div class="progress-bar" role="progressbar" style="width: {{ $porcentaje }}%; background-color: var(--rf-accent);"></div>
                                                </div>
                                                <span class="small text-muted rf-tabular">{{ number_format($porcentaje, 1) }}%</span>
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.stats.contexto', $item->contexto) }}" class="btn btn-secondary btn-sm">
                                                Ver
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="rf-panel h-100">
                    <div class="fw-semibold text-dark pb-2 mb-3 border-bottom">Distribución por estado de entrega</div>
                    <div class="row g-3">
                        @foreach($porEstado as $estado)
                            <div class="col-6">
                                <div class="p-3 rounded border" style="background-color: var(--rf-bg-canvas);">
                                    <div class="rf-kpi-label">{{ ucfirst($estado->status) }}</div>
                                    <div class="h4 fw-bold mb-0 rf-tabular">{{ $estado->total }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="rf-table-card h-100">
                    <div class="rf-table-meta">
                        <span class="fw-semibold text-dark">Top 10 destinatarios</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Destinatario</th>
                                    <th class="text-end">Envíos</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($topDestinatarios as $index => $destinatario)
                                    <tr>
                                        <td class="rf-mono small text-muted">{{ $index + 1 }}</td>
                                        <td><code class="rf-code">{{ $destinatario->destinatario_email }}</code></td>
                                        <td class="text-end fw-semibold rf-tabular">{{ $destinatario->total }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="rf-table-card h-100">
                    <div class="rf-table-meta">
                        <span class="fw-semibold text-dark">Actividad de correo (últimos 6 meses)</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table rf-table">
                            <thead>
                                <tr>
                                    <th>Mes</th>
                                    <th>Envíos</th>
                                    <th style="width: 45%;">Volumen</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $maxEmails = $evolucion->max('total'); @endphp
                                @foreach($evolucion as $item)
                                    @php $width = $maxEmails > 0 ? ($item->total / $maxEmails) * 100 : 0; @endphp
                                    <tr>
                                        <td class="rf-mono small">{{ \Carbon\Carbon::parse($item->mes . '-01')->format('M Y') }}</td>
                                        <td class="fw-semibold rf-tabular">{{ $item->total }}</td>
                                        <td>
                                            <div class="progress" style="height: 8px; background-color: var(--rf-bg-subtle);">
                                                <div class="progress-bar" role="progressbar" style="width: {{ $width }}%; background-color: var(--rf-brand);"></div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Buscador avanzado de emails -->
        <form action="{{ route('admin.stats.buscar-emails') }}" method="GET" class="rf-filter-card mb-4">
            <div class="rf-filter-head">
                <span class="rf-filter-title">Búsqueda en registro de comunicaciones</span>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Criterio</label>
                    <select name="tipo" class="form-select form-select-sm">
                        <option value="email">Correo destinatario</option>
                        <option value="remitente">Remitente</option>
                        <option value="contexto">Contexto</option>
                    </select>
                </div>
                <div class="col-md-7">
                    <label class="form-label">Término de búsqueda</label>
                    <input type="text" name="busqueda" class="form-control form-control-sm" placeholder="Introduce correo, nombre o contexto..." required>
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-primary btn-sm" type="submit">
                        <i class="fas fa-search"></i>Buscar
                    </button>
                </div>
            </div>
        </form>

        <!-- Últimos 50 emails enviados -->
        <div class="rf-table-card">
            <div class="rf-table-meta">
                <span class="fw-semibold text-dark">Últimos 50 correos registrados</span>
                <a href="{{ route('admin.stats') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrows-rotate"></i>Actualizar
                </a>
            </div>
            <div class="table-responsive">
                <table class="table rf-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Remitente</th>
                            <th>Destinatario</th>
                            <th>Contexto</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th class="text-end">Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ultimosEmails as $email)
                            <tr>
                                <td class="rf-mono small text-muted">#{{ $email->id }}</td>
                                <td>
                                    @if($email->remitente_nombre)
                                        <div class="fw-medium">{{ $email->remitente_nombre }}</div>
                                        <div class="small text-muted">{{ $email->remitente_email_db }}</div>
                                    @else
                                        <span class="small text-muted">ID: {{ $email->remitente_id }}</span>
                                    @endif
                                </td>
                                <td><code class="rf-code">{{ $email->destinatario_email }}</code></td>
                                <td><span class="rf-status-badge rf-status-neutral">{{ $email->contexto }}</span></td>
                                <td>
                                    @php
                                        $statusClass = $email->status == 'sent' ? 'rf-status-success'
                                            : ($email->status == 'failed' ? 'rf-status-danger' : 'rf-status-warning');
                                    @endphp
                                    <span class="rf-status-badge {{ $statusClass }}">{{ ucfirst($email->status) }}</span>
                                </td>
                                <td class="rf-mono small text-muted">
                                    {{ \Carbon\Carbon::parse($email->created_at)->format('d/m/Y H:i') }}
                                </td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn rf-icon-btn btn-ver-email"
                                            data-email-id="{{ $email->id }}"
                                            title="Ver detalles">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Modal Detalle Email -->
<div class="modal fade" id="detalleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalles del correo enviado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="detalleContent">
                Cargando...
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    function verDetalle(id) {
        fetch('/admin/stats/email/' + id)
            .then(function(response) { return response.json(); })
            .then(function(data) {
                var vars = data.variables || {};
                var badgeClass = data.status === 'sent' ? 'rf-status-success' : 'rf-status-danger';
                var html = '<div class="row g-3 mb-3 small">' +
                    '<div class="col-md-6">' +
                        '<div class="p-3 rounded border" style="background:var(--rf-bg-canvas);">' +
                            '<div class="fw-semibold mb-2">Información básica</div>' +
                            '<div><span class="text-muted">ID:</span> <strong>#' + data.id + '</strong></div>' +
                            '<div><span class="text-muted">Estado:</span> <span class="rf-status-badge ' + badgeClass + '">' + data.status + '</span></div>' +
                            '<div class="mt-1"><span class="text-muted">Contexto:</span> <span class="rf-code">' + data.contexto + '</span></div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="col-md-6">' +
                        '<div class="p-3 rounded border" style="background:var(--rf-bg-canvas);">' +
                            '<div class="fw-semibold mb-2">Remitente y destinatario</div>' +
                            '<div><span class="text-muted">Remitente ID:</span> <strong>' + (data.remitente_id ?? '—') + '</strong></div>' +
                            '<div><span class="text-muted">Destinatario:</span> <strong>' + (data.destinatario_email ?? '—') + '</strong></div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="mb-3">' +
                    '<div class="small fw-semibold mb-1">Contenido del mensaje</div>' +
                    '<div class="p-3 rounded border">' +
                        '<div class="fw-bold mb-2">' + (vars.asunto || 'Sin asunto') + '</div>' +
                        '<div class="small text-muted" style="white-space: pre-wrap;">' + (vars.mensaje || 'Sin mensaje') + '</div>' +
                    '</div>' +
                '</div>' +
                '<div>' +
                    '<div class="small fw-semibold mb-1">Variables completas (JSON)</div>' +
                    '<pre class="p-3 rounded border small mb-0" style="background:var(--rf-bg-canvas); max-height: 220px; overflow:auto;">' + JSON.stringify(vars, null, 2) + '</pre>' +
                '</div>';

                document.getElementById('detalleContent').innerHTML = html;
                var modalEl = document.getElementById('detalleModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            })
            .catch(function() {
                document.getElementById('detalleContent').innerHTML = '<div class="alert alert-danger mb-0">Error al cargar los detalles.</div>';
            });
    }

    document.querySelectorAll('.btn-ver-email').forEach(function(btn) {
        btn.addEventListener('click', function() {
            verDetalle(this.getAttribute('data-email-id'));
        });
    });
});
</script>
@endpush

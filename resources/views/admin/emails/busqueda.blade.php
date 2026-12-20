@extends('layouts.app')

@section('title', 'Resultados de Búsqueda de Emails — Administración')

@section('content')
<div class="container rf-workspace">

    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Registro de comunicaciones</span>
            <h1 class="rf-page-title">Resultados de búsqueda</h1>
            <p class="rf-page-subtitle">
                Término consultado: <strong>«{{ request('busqueda') }}»</strong> ({{ $resultados->total() }} encontrados)
            </p>
        </div>
        <div class="rf-toolbar-actions">
            <a href="{{ route('admin.stats') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i>Volver a Estadísticas
            </a>
        </div>
    </div>

    @if($resultados->count() > 0)
        <div class="rf-table-card">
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
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($resultados as $email)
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
                                <td>
                                    <span class="rf-status-badge rf-status-neutral">{{ $email->contexto }}</span>
                                </td>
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
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($resultados->hasPages())
                <div class="rf-pagination-bar justify-content-center">
                    {{ $resultados->appends(request()->query())->links() }}
                </div>
            @endif
        </div>
    @else
        <div class="rf-empty-state">
            <span class="rf-empty-icon"><i class="fas fa-magnifying-glass"></i></span>
            <h3>Sin coincidencias</h3>
            <p>No se encontraron comunicaciones que coincidan con el criterio introducido.</p>
            <a href="{{ route('admin.stats') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i>Volver a Estadísticas
            </a>
        </div>
    @endif

</div>
@endsection

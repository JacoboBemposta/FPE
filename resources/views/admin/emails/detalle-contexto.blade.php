@extends('layouts.app')

@section('title', $titulo . ' — Administración')

@section('content')
<div class="container rf-workspace">

    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Trazabilidad por contexto</span>
            <h1 class="rf-page-title">{{ $titulo }}</h1>
            <p class="rf-page-subtitle">Contexto: <span class="rf-code">{{ $contexto }}</span></p>
        </div>
        <div class="rf-toolbar-actions">
            <a href="{{ route('admin.stats') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i>Volver a Estadísticas
            </a>
        </div>
    </div>

    <div class="rf-table-card">
        <div class="table-responsive">
            <table class="table rf-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Remitente</th>
                        <th>Destinatario</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th class="text-end">Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($emails as $email)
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
                                        title="Ver contenido del correo">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                No hay registros para este contexto.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($emails->hasPages())
            <div class="rf-pagination-bar justify-content-center">
                {{ $emails->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Detalle Email -->
<div class="modal fade" id="detalleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalles de la comunicación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="detalleContent">
                Cargando...
            </div>
        </div>
    </div>
</div>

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
                            '<div class="fw-semibold mb-2">Metadatos</div>' +
                            '<div><span class="text-muted">ID:</span> <strong>#' + data.id + '</strong></div>' +
                            '<div><span class="text-muted">Estado:</span> <span class="rf-status-badge ' + badgeClass + '">' + data.status + '</span></div>' +
                            '<div class="mt-1"><span class="text-muted">Contexto:</span> <span class="rf-code">' + data.contexto + '</span></div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="col-md-6">' +
                        '<div class="p-3 rounded border" style="background:var(--rf-bg-canvas);">' +
                            '<div class="fw-semibold mb-2">Participantes</div>' +
                            '<div><span class="text-muted">Remitente ID:</span> <strong>' + (data.remitente_id ?? '—') + '</strong></div>' +
                            '<div><span class="text-muted">Destinatario:</span> <strong>' + (data.destinatario_email ?? '—') + '</strong></div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div>' +
                    '<div class="small fw-semibold mb-1">Variables registradas (JSON)</div>' +
                    '<pre class="p-3 rounded border small mb-0" style="background:var(--rf-bg-canvas); max-height: 260px; overflow:auto;">' + JSON.stringify(vars, null, 2) + '</pre>' +
                '</div>';

                document.getElementById('detalleContent').innerHTML = html;
                var modalEl = document.getElementById('detalleModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            })
            .catch(function() {
                document.getElementById('detalleContent').innerHTML = '<div class="alert alert-danger mb-0">Error al cargar los detalles del correo.</div>';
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
@endsection

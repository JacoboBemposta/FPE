@extends('layouts.app')

@section('title', 'Sincronización con Stripe — Administración')

@section('content')
<div class="container rf-workspace">

    <div class="rf-page-header">
        <div>
            <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Pasarela de pagos</span>
            <h1 class="rf-page-title">Sincronización con Stripe</h1>
            <p class="rf-page-subtitle">Comprueba la consistencia entre las suscripciones locales y los registros en Stripe.</p>
        </div>
        <div class="rf-toolbar-actions">
            <a href="{{ route('admin.stats') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-chart-line"></i>Estadísticas
            </a>
            <a href="{{ route('admin.panel') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i>Panel Admin
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="rf-panel">
                <h2 class="h6 fw-bold pb-3 mb-3 border-bottom">Estado de sincronización</h2>
                <div id="syncStatus">
                    <div class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-secondary" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                        <p class="text-muted small mt-2 mb-0">Consultando registros locales y remotos...</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="rf-panel">
                <h2 class="h6 fw-bold pb-3 mb-3 border-bottom">Operaciones y Webhook</h2>

                <div class="d-flex flex-wrap gap-2 mb-4">
                    <button type="button" id="btnSyncAll" class="btn btn-primary">
                        <i class="fas fa-rotate"></i>Sincronizar todas las suscripciones
                    </button>
                    <button type="button" id="btnCheckStatus" class="btn btn-secondary">
                        <i class="fas fa-arrows-rotate"></i>Actualizar estado
                    </button>
                </div>

                <div class="pt-3 border-top">
                    <label for="webhookUrl" class="form-label">Endpoint de Webhook para Stripe</label>
                    <div class="input-group">
                        <input type="text"
                               class="form-control rf-mono small"
                               value="{{ route('stripe.webhook') }}"
                               id="webhookUrl"
                               readonly>
                        <button class="btn btn-secondary" type="button" id="btnCopyWebhook" aria-label="Copiar URL del Webhook">
                            <i class="fas fa-copy"></i>Copiar
                        </button>
                    </div>
                    <small class="text-muted" style="font-size: 0.78rem;">
                        Configura esta URL en el panel de desarrolladores de Stripe para recibir eventos automáticos.
                    </small>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var syncStatusEl = document.getElementById('syncStatus');

    function loadSyncStatus() {
        fetch('{{ route("admin.stripe.sync-status") }}', {
            headers: { 'Accept': 'application/json' }
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.error) {
                syncStatusEl.innerHTML = '<div class="alert alert-danger mb-0"><i class="fas fa-circle-exclamation me-2"></i>' + data.error + '</div>';
                return;
            }

            var html = '<div class="d-flex flex-column gap-2">' +
                '<div class="d-flex justify-content-between align-items-center p-2 px-3 rounded border" style="background:var(--rf-bg-canvas);">' +
                    '<span class="small fw-medium">Suscripciones locales</span>' +
                    '<span class="rf-code">' + (data.local_subscriptions ?? 0) + '</span>' +
                '</div>' +
                '<div class="d-flex justify-content-between align-items-center p-2 px-3 rounded border" style="background:var(--rf-bg-canvas);">' +
                    '<span class="small fw-medium">Pagos registrados localmente</span>' +
                    '<span class="rf-code">' + (data.local_payments ?? 0) + '</span>' +
                '</div>' +
                '<div class="d-flex justify-content-between align-items-center p-2 px-3 rounded border" style="background:var(--rf-bg-canvas);">' +
                    '<span class="small fw-medium">Suscripciones en Stripe</span>' +
                    '<span class="rf-status-badge rf-status-success">' + (data.stripe_subscriptions ?? 'N/A') + '</span>' +
                '</div>' +
            '</div>';

            if (data.sync_needed) {
                html += '<div class="alert alert-warning mt-3 mb-0 small">' +
                    '<i class="fas fa-triangle-exclamation me-2"></i>Existen suscripciones en Stripe pendientes de sincronizar localmente.' +
                '</div>';
            }

            syncStatusEl.innerHTML = html;
        })
        .catch(function() {
            syncStatusEl.innerHTML = '<div class="alert alert-danger mb-0">Error al consultar el estado de sincronización.</div>';
        });
    }

    var btnSyncAll = document.getElementById('btnSyncAll');
    if (btnSyncAll) {
        btnSyncAll.addEventListener('click', function() {
            var btn = this;
            var originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sincronizando...';
            btn.disabled = true;

            fetch('{{ route("admin.stripe.sync-all") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                alert(data.message || 'Sincronización completada');
                if (data.success) loadSyncStatus();
            })
            .catch(function() {
                alert('Error en la sincronización con Stripe');
            })
            .finally(function() {
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        });
    }

    var btnCheckStatus = document.getElementById('btnCheckStatus');
    if (btnCheckStatus) {
        btnCheckStatus.addEventListener('click', loadSyncStatus);
    }

    var btnCopy = document.getElementById('btnCopyWebhook');
    if (btnCopy) {
        btnCopy.addEventListener('click', function() {
            var input = document.getElementById('webhookUrl');
            if (!input) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(input.value);
            } else {
                input.select();
                document.execCommand('copy');
            }
            var orig = this.innerHTML;
            this.innerHTML = '<i class="fas fa-check"></i>Copiada';
            var self = this;
            setTimeout(function() { self.innerHTML = orig; }, 1800);
        });
    }

    loadSyncStatus();
});
</script>
@endpush

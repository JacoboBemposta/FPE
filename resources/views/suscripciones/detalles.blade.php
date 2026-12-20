@extends('layouts.app')

@section('title', 'Detalles de Suscripción — RedFPE')

@section('content')
<div class="container rf-workspace">
    <div class="row justify-content-center">
        <div class="col-lg-9">

            <div class="rf-page-header">
                <div>
                    <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Facturación y Cuenta</span>
                    <h1 class="rf-page-title">Detalles de Suscripción</h1>
                </div>
                @if($tiene_suscripcion)
                    <span class="rf-status-badge rf-status-success">Suscripción activa</span>
                @endif
            </div>

            @if($tiene_suscripcion && $suscripcion)
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="rf-panel">
                            <div class="rf-kpi-label">Periodo vigente</div>
                            <div class="d-flex flex-column gap-1 small mt-2">
                                <div><span class="text-muted">Inicio:</span> <strong class="rf-mono">{{ $suscripcion->fecha_inicio->format('d/m/Y') }}</strong></div>
                                <div><span class="text-muted">Renovación / Fin:</span> <strong class="rf-mono">{{ $suscripcion->fecha_fin->format('d/m/Y') }}</strong></div>
                                <div class="mt-1">
                                    <span class="rf-status-badge rf-status-neutral">
                                        {{ now()->diffInDays($suscripcion->fecha_fin) }} días restantes
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="rf-panel">
                            <div class="rf-kpi-label">Condiciones del plan</div>
                            <div class="d-flex flex-column gap-1 small mt-2">
                                <div><span class="text-muted">Plan:</span> <strong>{{ $suscripcion->plan }}</strong></div>
                                <div><span class="text-muted">Importe:</span> <strong class="rf-tabular">{{ number_format($suscripcion->precio, 2) }} € / mes</strong></div>
                                <div><span class="text-muted">Periodicidad:</span> <strong>{{ $suscripcion->intervalo ?? 'Mensual' }}</strong></div>
                                <div><span class="text-muted">Estado:</span> <strong>{{ $suscripcion->activa ? 'Activa' : 'Inactiva' }}</strong></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Historial de Pagos -->
                <div class="rf-table-card mb-4">
                    <div class="rf-table-meta">
                        <span class="fw-semibold text-dark">Historial de pagos</span>
                        <span>{{ $pagos->count() }} {{ $pagos->count() === 1 ? 'recibo' : 'recibos' }}</span>
                    </div>

                    @if($pagos->count() > 0)
                        <div class="table-responsive">
                            <table class="table rf-table">
                                <thead>
                                    <tr>
                                        <th>Fecha de pago</th>
                                        <th>Periodo facturado</th>
                                        <th>Importe</th>
                                        <th class="text-end">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pagos as $pago)
                                        <tr>
                                            <td class="rf-mono small">{{ $pago->fecha_pago->format('d/m/Y H:i') }}</td>
                                            <td class="rf-mono small text-muted">
                                                {{ $pago->fecha_inicio_periodo->format('d/m/Y') }} — {{ $pago->fecha_fin_periodo->format('d/m/Y') }}
                                            </td>
                                            <td class="fw-semibold rf-tabular">{{ number_format($pago->monto_total, 2) }} €</td>
                                            <td class="text-end">
                                                <span class="rf-status-badge rf-status-success">Completado</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-4 text-center text-muted small">
                            No constan recibos de pago registrados todavía.
                        </div>
                    @endif
                </div>

                <!-- Cancelación -->
                <div class="rf-panel d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <div class="fw-semibold small text-dark">Cancelar renovación automática</div>
                        <div class="small text-muted">Conservarás el acceso completo hasta el final del periodo ya abonado.</div>
                    </div>
                    <button type="button" id="btnCancelarSuscripcion" class="btn btn-outline-danger btn-sm">
                        Cancelar suscripción
                    </button>
                </div>
            @else
                <div class="rf-empty-state">
                    <span class="rf-empty-icon"><i class="fas fa-receipt"></i></span>
                    <h3>No tienes una suscripción activa</h3>
                    <p>Consulta las condiciones del plan mensual profesional si necesitas activar las funciones sujetas a suscripción.</p>
                    <a href="{{ route('suscripciones.index') }}" class="btn btn-primary">
                        Ver plan de suscripción
                    </a>
                </div>
            @endif

        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($tiene_suscripcion)
<script>
document.addEventListener('DOMContentLoaded', function() {
    var btnCancelar = document.getElementById('btnCancelarSuscripcion');
    if (!btnCancelar) return;

    btnCancelar.addEventListener('click', function() {
        if (!confirm('¿Estás seguro de que deseas cancelar la renovación de tu suscripción?\n\nPodrás seguir utilizando todas las funciones hasta el final del periodo actual.')) {
            return;
        }

        var btn = this;
        var originalText = btn.innerHTML;

        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Cancelando...';
        btn.disabled = true;

        fetch('{{ route("suscripcion.cancelar") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert(data.message || 'Error al cancelar');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(function(error) {
            console.error('Error:', error);
            alert('Error de conexión');
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    });
});
</script>
@endif
@endpush

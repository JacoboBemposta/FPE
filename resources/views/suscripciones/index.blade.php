@extends('layouts.app')

@section('title', 'Suscripción Profesional — RedFPE')

@section('content')
<div class="container rf-workspace">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">

            <div class="rf-panel">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-4 border-bottom">
                    <div>
                        <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Plan Profesional</span>
                        <h1 class="h4 fw-bold mb-0 mt-1">Suscripción RedFPE</h1>
                    </div>
                    @if($tiene_suscripcion)
                        <span class="rf-status-badge rf-status-success">Activa</span>
                    @endif
                </div>

                @if($tiene_suscripcion)
                    <div class="alert alert-success mb-4">
                        <div class="fw-semibold mb-1">Tu suscripción está activa</div>
                        <div class="small">
                            Periodo vigente hasta el <strong>{{ $fin_suscripcion->format('d/m/Y') }}</strong>.
                        </div>
                    </div>

                    <a href="{{ route('suscripcion.detalles') }}" class="btn btn-primary w-100">
                        Consultar detalles e historial de pagos
                    </a>
                @else
                    <div class="p-4 rounded border text-center mb-4" style="background-color: var(--rf-bg-canvas);">
                        <div class="small text-uppercase fw-semibold text-muted mb-1">Cuota mensual recurrente</div>
                        <div class="rf-tabular fw-bold" style="font-size: 2.5rem; color: var(--rf-brand); line-height: 1.1;">
                            @if(Auth::user()->rol === 'profesor')
                                5 €<span class="fs-6 fw-normal text-muted"> / mes</span>
                            @else
                                10 €<span class="fs-6 fw-normal text-muted"> / mes</span>
                            @endif
                        </div>
                        <div class="small text-muted mt-1">Pago seguro procesado a través de Stripe · Cancela cuando quieras</div>
                    </div>

                    <ul class="rf-check-list mb-4">
                        <li><i class="fas fa-check"></i><span>Acceso completo sin límites a todas las herramientas de contacto</span></li>
                        <li><i class="fas fa-check"></i><span>Gestión ilimitada de cursos, candidaturas y consultas</span></li>
                        <li><i class="fas fa-check"></i><span>Atención y soporte técnico prioritario</span></li>
                        <li><i class="fas fa-check"></i><span>Facturación transparente sin permanencia</span></li>
                    </ul>

                    <div class="d-grid gap-2">
                        <button type="button" id="btnSuscribirse" class="btn btn-primary btn-lg">
                            <i class="fas fa-lock" style="font-size: 0.8rem;"></i>Continuar al pago seguro
                        </button>
                        <a href="{{ route('suscripcion.detalles') }}" class="btn btn-secondary">
                            Ver estado de facturación
                        </a>
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var btnSuscribirse = document.getElementById('btnSuscribirse');
    if (!btnSuscribirse) return;

    btnSuscribirse.addEventListener('click', function() {
        var btn = this;
        var originalText = btn.innerHTML;

        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Procesando...';
        btn.disabled = true;

        fetch('{{ route("suscripcion.checkout") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({})
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success && data.url) {
                window.location.href = data.url;
            } else {
                alert(data.message || 'Error al procesar la suscripción');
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
@endpush
@endsection

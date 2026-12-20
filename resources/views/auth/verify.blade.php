@extends('layouts.app')

@section('title', 'Verificar correo electrónico — RedFPE')

@section('content')
<section class="rf-auth-section">
    <div class="container">
        <div class="rf-auth-card">
            <div class="rf-auth-header">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Seguridad de cuenta</span>
                <h1 class="rf-auth-title">Verifica tu correo electrónico</h1>
                <p class="rf-auth-subtitle">Un último paso antes de acceder a tu panel</p>
            </div>

            <div class="rf-auth-body">
                @if (session('resent'))
                    <div class="alert alert-success mb-3" role="alert">
                        <i class="fas fa-check-circle me-2"></i>Se ha enviado un nuevo enlace de verificación a tu dirección de correo electrónico.
                    </div>
                @endif

                <p class="text-muted small mb-4" style="line-height: 1.65;">
                    Hemos enviado un enlace de confirmación a tu correo electrónico. Por favor, revisa tu bandeja de entrada (y la carpeta de correo no deseado) para activar tu cuenta.
                </p>

                <form method="POST" action="{{ route('verification.resend') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-paper-plane"></i>Reenviar correo de verificación
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

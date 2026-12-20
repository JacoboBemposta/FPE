@extends('layouts.app')

@section('title', 'Recuperar contraseña — RedFPE')

@section('content')
<section class="rf-auth-section">
    <div class="container">
        <div class="rf-auth-card">
            <div class="rf-auth-header">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Recuperación de acceso</span>
                <h1 class="rf-auth-title">Restablecer contraseña</h1>
                <p class="rf-auth-subtitle">Te enviaremos un enlace seguro a tu correo electrónico</p>
            </div>

            <div class="rf-auth-body">
                @if (session('status'))
                    <div class="alert alert-success mb-3" role="alert">
                        <i class="fas fa-check-circle me-2"></i>{{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf

                    <div class="mb-4">
                        <label for="email" class="form-label">Correo electrónico asociado</label>
                        <div class="rf-input-group">
                            <i class="fas fa-envelope rf-input-icon" aria-hidden="true"></i>
                            <input id="email"
                                   type="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   name="email"
                                   value="{{ old('email') }}"
                                   required
                                   autocomplete="email"
                                   autofocus
                                   placeholder="ejemplo@correo.com">
                        </div>
                        @error('email')
                            <div class="text-danger small mt-1" role="alert">
                                <i class="fas fa-circle-exclamation me-1"></i>{{ $message }}
                            </div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Enviar enlace de recuperación
                    </button>
                </form>

                <div class="rf-auth-footer">
                    <a href="{{ route('login') }}" class="fw-semibold">
                        <i class="fas fa-arrow-left me-1" style="font-size: 0.75rem;"></i>Volver a iniciar sesión
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

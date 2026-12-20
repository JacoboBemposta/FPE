@extends('layouts.app')

@section('title', 'Iniciar sesión — RedFPE')

@section('content')
<section class="rf-auth-section">
    <div class="container">
        <div class="rf-auth-card">
            <div class="rf-auth-header">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Acceso a la plataforma</span>
                <h1 class="rf-auth-title">Iniciar sesión</h1>
                <p class="rf-auth-subtitle">Accede a tu espacio de trabajo en RedFPE</p>
            </div>

            <div class="rf-auth-body">
                <!-- Acceso OAuth Google -->
                <a href="{{ route('login.google') }}" class="rf-oauth-btn">
                    <img src="https://developers.google.com/identity/images/g-logo.png" alt="Google" width="18" height="18">
                    <span>Continuar con Google</span>
                </a>

                <div class="rf-divider">o accede con tu correo</div>

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Correo electrónico</label>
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
                                   placeholder="nombre@centro.es">
                        </div>
                        @error('email')
                            <div class="text-danger small mt-1">
                                <i class="fas fa-circle-exclamation me-1"></i>{{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="form-label mb-0">Contraseña</label>
                            @if (Route::has('password.request'))
                                <a class="small fw-medium" href="{{ route('password.request') }}">
                                    ¿Olvidaste tu contraseña?
                                </a>
                            @endif
                        </div>
                        <div class="rf-input-group">
                            <i class="fas fa-lock rf-input-icon" aria-hidden="true"></i>
                            <input id="password"
                                   type="password"
                                   class="form-control pe-5 @error('password') is-invalid @enderror"
                                   name="password"
                                   required
                                   autocomplete="current-password"
                                   placeholder="Introduce tu contraseña">
                            <button type="button"
                                    class="rf-password-toggle"
                                    data-target="password"
                                    aria-label="Mostrar u ocultar contraseña">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        @error('password')
                            <div class="text-danger small mt-1">
                                <i class="fas fa-circle-exclamation me-1"></i>{{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label small text-muted" for="remember">
                                Mantener sesión iniciada en este dispositivo
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2">
                        Iniciar sesión
                    </button>
                </form>

                <div class="rf-auth-footer">
                    ¿Aún no tienes cuenta?
                    <a href="{{ route('register') }}" class="fw-semibold ms-1">Crear cuenta gratuita</a>
                </div>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.rf-password-toggle').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var input = document.getElementById(this.getAttribute('data-target'));
            if (!input) return;
            var isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            var icon = this.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'fas fa-eye-slash' : 'fas fa-eye';
            }
        });
    });
});
</script>
@endpush
@endsection

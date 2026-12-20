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
                    <span class="rf-oauth-badge">Recomendado</span>
                    <svg class="rf-google-logo" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                    <span>Continuar con Google</span>
                </a>
                <p class="rf-oauth-hint">Acceso en un clic, sin recordar contraseñas</p>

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
                                   class="form-control rf-has-toggle @error('password') is-invalid @enderror"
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

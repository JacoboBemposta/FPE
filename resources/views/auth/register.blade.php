@extends('layouts.app')

@section('title', 'Crear cuenta — RedFPE')

@section('content')
<section class="rf-auth-section">
    <div class="container">
        <div class="rf-auth-card rf-auth-card-wide">
            <div class="rf-auth-header">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Alta en la plataforma</span>
                <h1 class="rf-auth-title">Crear cuenta en RedFPE</h1>
                <p class="rf-auth-subtitle">Regístrate gratis y selecciona el perfil con el que vas a operar</p>
            </div>

            <div class="rf-auth-body">
                <a href="{{ route('login.google') }}" class="rf-oauth-btn">
                    <span class="rf-oauth-badge">Recomendado</span>
                    <svg class="rf-google-logo" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                    <span>Continuar con Google</span>
                </a>
                <p class="rf-oauth-hint">Acceso en un clic, sin recordar contraseñas</p>

                <div class="rf-divider">o completa tus datos</div>

                <form method="POST" action="{{ route('register') }}" id="registerForm">
                    @csrf

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Nombre completo o centro</label>
                            <div class="rf-input-group">
                                <i class="fas fa-user rf-input-icon" aria-hidden="true"></i>
                                <input id="name"
                                       type="text"
                                       class="form-control @error('name') is-invalid @enderror"
                                       name="name"
                                       value="{{ old('name') }}"
                                       required
                                       autofocus
                                       autocomplete="name"
                                       placeholder="Tu nombre o academia">
                            </div>
                            @error('name')
                                <div class="text-danger small mt-1">
                                    <i class="fas fa-circle-exclamation me-1"></i>{{ $message }}
                                </div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="email">Correo electrónico</label>
                            <div class="rf-input-group">
                                <i class="fas fa-envelope rf-input-icon" aria-hidden="true"></i>
                                <input id="email"
                                       type="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       name="email"
                                       value="{{ old('email') }}"
                                       required
                                       autocomplete="email"
                                       placeholder="ejemplo@correo.com">
                            </div>
                            @error('email')
                                <div class="text-danger small mt-1">
                                    <i class="fas fa-circle-exclamation me-1"></i>{{ $message }}
                                </div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="password">Contraseña</label>
                            <div class="rf-input-group">
                                <i class="fas fa-lock rf-input-icon" aria-hidden="true"></i>
                                <input id="password"
                                       type="password"
                                       class="form-control rf-has-toggle @error('password') is-invalid @enderror"
                                       name="password"
                                       required
                                       autocomplete="new-password"
                                       minlength="8"
                                       placeholder="Mínimo 8 caracteres">
                                <button type="button"
                                        class="rf-password-toggle"
                                        data-target="password"
                                        aria-label="Mostrar contraseña">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            @error('password')
                                <div class="text-danger small mt-1">
                                    <i class="fas fa-circle-exclamation me-1"></i>{{ $message }}
                                </div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="password-confirm">Confirmar contraseña</label>
                            <div class="rf-input-group">
                                <i class="fas fa-lock rf-input-icon" aria-hidden="true"></i>
                                <input id="password-confirm"
                                       type="password"
                                       class="form-control rf-has-toggle"
                                       name="password_confirmation"
                                       required
                                       autocomplete="new-password"
                                       minlength="8"
                                       placeholder="Repite la contraseña">
                                <button type="button"
                                        class="rf-password-toggle"
                                        data-target="password-confirm"
                                        aria-label="Mostrar contraseña">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label d-block">Selecciona tu tipo de cuenta</label>
                        <div class="rf-role-grid-register">
                            <label class="role-option-register {{ old('rol') == 'academia' ? 'selected' : '' }}">
                                <input type="radio"
                                       id="rol-academia"
                                       name="rol"
                                       value="academia"
                                       {{ old('rol') == 'academia' ? 'checked' : '' }}
                                       required>
                                <span class="rf-reg-role-icon"><i class="fas fa-landmark"></i></span>
                                <div class="role-label">Academia</div>
                                <div class="role-desc">Centro o entidad de formación</div>
                            </label>

                            <label class="role-option-register {{ old('rol') == 'profesor' ? 'selected' : '' }}">
                                <input type="radio"
                                       id="rol-profesor"
                                       name="rol"
                                       value="profesor"
                                       {{ old('rol') == 'profesor' ? 'checked' : '' }}>
                                <span class="rf-reg-role-icon"><i class="fas fa-chalkboard-teacher"></i></span>
                                <div class="role-label">Docente</div>
                                <div class="role-desc">Imparto certificados y módulos</div>
                            </label>

                            <label class="role-option-register {{ old('rol') == 'alumno' ? 'selected' : '' }}">
                                <input type="radio"
                                       id="rol-alumno"
                                       name="rol"
                                       value="alumno"
                                       {{ old('rol') == 'alumno' ? 'checked' : '' }}>
                                <span class="rf-reg-role-icon"><i class="fas fa-user-graduate"></i></span>
                                <div class="role-label">Alumno</div>
                                <div class="role-desc">Busco cursos en mi localidad</div>
                            </label>
                        </div>

                        @error('rol')
                            <div class="text-danger small mt-2">
                                <i class="fas fa-circle-exclamation me-1"></i>{{ $message }}
                            </div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2" id="registerSubmit">
                        Crear cuenta gratuita
                    </button>

                    <div class="rf-auth-footer">
                        ¿Ya dispones de una cuenta?
                        <a href="{{ route('login') }}" class="fw-semibold ms-1">Iniciar sesión</a>
                    </div>
                </form>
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

    var roleCards = document.querySelectorAll('.role-option-register');
    roleCards.forEach(function(card) {
        var radio = card.querySelector('input[type="radio"]');
        if (radio) {
            radio.addEventListener('change', function() {
                roleCards.forEach(function(c) { c.classList.remove('selected'); });
                if (this.checked) {
                    card.classList.add('selected');
                }
            });
        }
    });
});
</script>
@endpush
@endsection

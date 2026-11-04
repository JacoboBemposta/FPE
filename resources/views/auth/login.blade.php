@extends('layouts.app')

@section('content')
<style>
    .login-container {
        min-height: calc(100vh - 200px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem 0;
    }

    .login-card {
        background: white;
        border-radius: var(--border-radius-lg);
        box-shadow: var(--shadow-lg);
        border: none;
        overflow: hidden;
        width: 100%;
        max-width: 580px;
    }

    .login-header {
        background: var(--gradient-primary);
        padding: 2.5rem 2rem;
        text-align: center;
        color: white;
        position: relative;
        overflow: hidden;
    }

    .login-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" preserveAspectRatio="none"><path d="M500,50 C300,150 700,150 500,50 Z" fill="rgba(255,255,255,0.1)"/></svg>') center no-repeat;
    }

    .login-title {
        font-size: 2.2rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        position: relative;
        z-index: 2;
    }

    .login-subtitle {
        font-size: 1.05rem;
        opacity: 0.9;
        margin-bottom: 0;
        position: relative;
        z-index: 2;
    }

    .login-body {
        padding: 2.5rem 3rem;
    }

    .google-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        width: 100%;
        padding: 0.9rem 1.5rem;
        border: 2px solid #e2e8f0;
        border-radius: var(--border-radius);
        background: white;
        color: var(--dark-color);
        font-weight: 600;
        font-size: 1rem;
        text-decoration: none;
        transition: all 0.3s ease;
        box-shadow: var(--shadow-sm);
    }

    .google-btn:hover {
        border-color: var(--primary-color);
        background: #f8fafc;
        color: var(--primary-color);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .form-group-advanced {
        margin-bottom: 1.5rem;
        position: relative;
    }

    .form-label-custom {
        font-weight: 600;
        color: var(--dark-color);
        margin-bottom: 0.6rem;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1rem;
    }

    .form-label-custom i {
        color: var(--primary-color);
        font-size: 1.1rem;
        width: 20px;
    }

    .form-control-custom {
        border: 2px solid #e2e8f0;
        border-radius: var(--border-radius);
        padding: 0.9rem 1.25rem;
        font-size: 1rem;
        transition: all 0.3s ease;
        background: #f8fafc;
        width: 100%;
    }

    .form-control-custom:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        background: white;
        outline: none;
    }

    .form-control-custom.is-invalid {
        border-color: var(--danger-color);
        background: rgba(239, 68, 68, 0.05);
    }

    .input-with-icon {
        position: relative;
    }

    .input-icon {
        position: absolute;
        left: 1.25rem;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        font-size: 1.1rem;
        pointer-events: none;
    }

    .input-with-icon .form-control-custom {
        padding-left: 3.2rem;
    }

    .error-message {
        color: var(--danger-color);
        font-size: 0.9rem;
        margin-top: 0.5rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .login-btn {
        background: var(--gradient-primary);
        color: white;
        border: none;
        padding: 1rem 2.5rem;
        font-size: 1.1rem;
        font-weight: 600;
        border-radius: 50px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        width: 100%;
        margin-top: 1.5rem;
        box-shadow: 0 5px 20px rgba(67, 97, 238, 0.2);
        cursor: pointer;
    }

    .login-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 30px rgba(67, 97, 238, 0.3);
        color: white;
    }

    .register-link {
        text-align: center;
        margin-top: 1.75rem;
        padding-top: 1.25rem;
        border-top: 1px solid #e2e8f0;
        color: #64748b;
    }

    .register-link a {
        color: var(--primary-color);
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .register-link a:hover {
        color: var(--secondary-color);
        text-decoration: underline;
    }

    @media (max-width: 768px) {
        .login-container {
            padding: 1rem 0;
        }
        .login-header {
            padding: 2rem 1.5rem;
        }
        .login-body {
            padding: 2rem 1.5rem;
        }
        .login-title {
            font-size: 1.8rem;
        }
    }
</style>

<div class="container">
    <div class="login-container">
        <div class="login-card">
            <!-- Header con gradiente -->
            <div class="login-header">
                <h1 class="login-title">
                    <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión
                </h1>
                <p class="login-subtitle">Accede a tu cuenta de RedFPE</p>
            </div>

            <div class="login-body">
                <!-- Botón de Google -->
                <div class="mb-4">
                    <a href="{{ route('login.google') }}" class="google-btn">
                        <img src="https://developers.google.com/identity/images/g-logo.png" alt="Google" width="20" height="20">
                        <span>Continuar con Google</span>
                    </a>
                </div>

                <!-- Separador -->
                <div class="position-relative text-center my-4">
                    <hr>
                    <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 text-muted small">
                        o ingresa con tu email
                    </span>
                </div>

                <!-- Formulario tradicional -->
                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="form-group-advanced">
                        <label for="email" class="form-label-custom">
                            <i class="fas fa-envelope"></i>
                            <span>Correo Electrónico</span>
                        </label>
                        <div class="input-with-icon">
                            <i class="fas fa-envelope input-icon"></i>
                            <input id="email" type="email" class="form-control-custom @error('email') is-invalid @enderror"
                                   name="email" value="{{ old('email') }}" required autocomplete="email" autofocus
                                   placeholder="ejemplo@correo.com">
                        </div>
                        @error('email')
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <span>{{ $message }}</span>
                            </div>
                        @enderror
                    </div>

                    <div class="form-group-advanced">
                        <label for="password" class="form-label-custom">
                            <i class="fas fa-lock"></i>
                            <span>Contraseña</span>
                        </label>
                        <div class="input-with-icon">
                            <i class="fas fa-lock input-icon"></i>
                            <input id="password" type="password" class="form-control-custom @error('password') is-invalid @enderror"
                                   name="password" required autocomplete="current-password" placeholder="Ingresa tu contraseña">
                        </div>
                        @error('password')
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <span>{{ $message }}</span>
                            </div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label text-muted" for="remember">
                                Recordarme
                            </label>
                        </div>

                        @if (Route::has('password.request'))
                            <a class="text-primary text-decoration-none fw-medium" href="{{ route('password.request') }}">
                                ¿Olvidaste tu contraseña?
                            </a>
                        @endif
                    </div>

                    <button type="submit" class="login-btn">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Iniciar Sesión</span>
                    </button>
                </form>

                <!-- Enlace a registro -->
                <div class="register-link">
                    ¿No tienes una cuenta?
                    <a href="{{ route('register') }}">
                        <i class="fas fa-user-plus me-1"></i>Regístrate aquí
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

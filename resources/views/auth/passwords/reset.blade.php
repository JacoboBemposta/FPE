@extends('layouts.app')

@section('title', 'Nueva contraseña — RedFPE')

@section('content')
<section class="rf-auth-section">
    <div class="container">
        <div class="rf-auth-card">
            <div class="rf-auth-header">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Seguridad de cuenta</span>
                <h1 class="rf-auth-title">Definir nueva contraseña</h1>
                <p class="rf-auth-subtitle">Introduce y confirma tu nueva clave de acceso</p>
            </div>

            <div class="rf-auth-body">
                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="mb-3">
                        <label for="email" class="form-label">Correo electrónico</label>
                        <div class="rf-input-group">
                            <i class="fas fa-envelope rf-input-icon" aria-hidden="true"></i>
                            <input id="email"
                                   type="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   name="email"
                                   value="{{ $email ?? old('email') }}"
                                   required
                                   autocomplete="email"
                                   autofocus>
                        </div>
                        @error('email')
                            <div class="text-danger small mt-1" role="alert">
                                <i class="fas fa-circle-exclamation me-1"></i>{{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Nueva contraseña</label>
                        <div class="rf-input-group">
                            <i class="fas fa-lock rf-input-icon" aria-hidden="true"></i>
                            <input id="password"
                                   type="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   name="password"
                                   required
                                   autocomplete="new-password"
                                   placeholder="Mínimo 8 caracteres">
                        </div>
                        @error('password')
                            <div class="text-danger small mt-1" role="alert">
                                <i class="fas fa-circle-exclamation me-1"></i>{{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password-confirm" class="form-label">Confirmar nueva contraseña</label>
                        <div class="rf-input-group">
                            <i class="fas fa-lock rf-input-icon" aria-hidden="true"></i>
                            <input id="password-confirm"
                                   type="password"
                                   class="form-control"
                                   name="password_confirmation"
                                   required
                                   autocomplete="new-password"
                                   placeholder="Repite la contraseña">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Guardar nueva contraseña
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

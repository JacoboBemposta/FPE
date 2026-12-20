@extends('layouts.app')

@section('title', 'Confirmar contraseña — RedFPE')

@section('content')
<section class="rf-auth-section">
    <div class="container">
        <div class="rf-auth-card">
            <div class="rf-auth-header">
                <span class="rf-eyebrow"><span class="rf-eyebrow-dot"></span>Verificación requerida</span>
                <h1 class="rf-auth-title">Confirmar contraseña</h1>
                <p class="rf-auth-subtitle">Por seguridad, confirma tu contraseña actual antes de continuar</p>
            </div>

            <div class="rf-auth-body">
                <form method="POST" action="{{ route('password.confirm') }}">
                    @csrf

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="form-label mb-0">Contraseña actual</label>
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
                                   class="form-control @error('password') is-invalid @enderror"
                                   name="password"
                                   required
                                   autocomplete="current-password">
                        </div>
                        @error('password')
                            <div class="text-danger small mt-1" role="alert">
                                <i class="fas fa-circle-exclamation me-1"></i>{{ $message }}
                            </div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Confirmar y continuar
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

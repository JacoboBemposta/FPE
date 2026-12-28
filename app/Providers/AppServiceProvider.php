<?php

namespace App\Providers;

use App\Models\SolicitudMaterial;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Definir HOME constant si no existe
        if (!defined('HOME')) {
            define('HOME', '/home');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }

        // Material didáctico con IA
        Gate::define('solicitar-material', fn (User $u) => $u->rol === 'admin'
            || (config('agentes.abierto') && in_array($u->rol, ['academia', 'profesor'], true) && $u->hasVerifiedEmail()));
        Gate::define('descargar-material', fn (User $u, SolicitudMaterial $s) => $u->rol === 'admin' || $s->user_id === $u->id);

        // Límite de envío de emails desde la plataforma (por usuario): evita abuso como canal de spam
        RateLimiter::for('emails', function (Request $request) {
            $key = $request->user()?->id ?: $request->ip();

            return [
                Limit::perHour(10)->by('emails-hora:' . $key),
                Limit::perDay(30)->by('emails-dia:' . $key),
            ];
        });
    }
}
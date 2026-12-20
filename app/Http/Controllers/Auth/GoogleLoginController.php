<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class GoogleLoginController extends Controller
{
    /**
     * Obtiene la URI de redirección adaptada al entorno actual (localhost o producción).
     */
    protected function getRedirectUri(): string
    {
        // Solo en entorno local se construye la URI a partir del host de la petición
        // (la cabecera Host la controla el cliente y no debe usarse en producción).
        if (app()->environment('local')) {
            return request()->getSchemeAndHttpHost() . '/auth/google/callback';
        }

        return config('services.google.redirect') ?: url('/auth/google/callback');
    }

    /**
     * Configura el driver de Socialite adaptando la URI y SSL en entorno local (XAMPP Windows).
     */
    protected function googleDriver()
    {
        $redirectUri = $this->getRedirectUri();
        $driver = Socialite::driver('google')
            ->stateless()
            ->redirectUrl($redirectUri);

        // Desactivar la verificación SSL únicamente en local (XAMPP en Windows sin CA bundle)
        if (app()->environment('local')) {
            $driver->setHttpClient(new \GuzzleHttp\Client(['verify' => false]));
        }

        return $driver;
    }

    /**
     * Redirige al usuario a Google OAuth para iniciar sesión.
     */
    public function redirectToGoogle()
    {
        try {
            return $this->googleDriver()
                ->with(['prompt' => 'select_account'])
                ->redirect();

        } catch (\Exception $e) {
            Log::error('Error en redirectToGoogle: ' . $e->getMessage());
            return redirect('/login')->with('error', 'Error al conectar con Google');
        }
    }

    /**
     * Maneja el callback de Google OAuth.
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = $this->googleDriver()->user();

            $user = User::where('email', $googleUser->getEmail())->first();

            if (!$user) {
                // Crear nuevo usuario
                $userId = DB::table('users')->insertGetId([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'provider' => 'google',
                    'password' => Hash::make(Str::random(24)),
                    'rol' => null, // Rol NULL para mostrar modal
                    'activo' => true,
                    'premium' => false,
                    'email_verified_at' => now(), // Google ya verifica la propiedad del email
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $user = User::find($userId);
            } else {
                // Actualizar datos de Google
                $user->update([
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'provider' => 'google',
                ]);

                if (is_null($user->email_verified_at)) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }
            }

            // Iniciar sesión
            Auth::login($user, true);
            request()->session()->regenerate();

            // Limpiar sesión previa
            session()->forget('role_selected');

            // Redirigir al home donde se mostrará el modal si no tiene rol
            return redirect('/');

        } catch (\Exception $e) {
            Log::error('Error en Google OAuth callback: ' . $e->getMessage());
            return redirect('/login')->with('error', 'Error al iniciar sesión con Google.');
        }
    }
}

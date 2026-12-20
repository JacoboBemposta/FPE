<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log; 
use Illuminate\Support\Facades\DB;  
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // Método para actualizar SOLO el rol (usado en modal de primera vez)
    public function updateRole(Request $request)
    {
        $request->validate([
            'rol' => 'required|in:academia,profesor,alumno',
        ]);
        
        $user = Auth::user();

        // El rol de administrador no se puede modificar desde la interfaz de usuario
        if ($user->rol === 'admin') {
            abort(403, 'No se puede modificar el rol de un administrador.');
        }

        $user->rol = $request->rol;
        $user->save();
        
        Auth::setUser($user);
        
        Session::put('role_selected', true);
        Session::save();
        
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'redirect_url' => $this->getRedirectUrlByRole($user->rol),
                'message' => 'Rol actualizado exitosamente'
            ]);
        }
        
        return redirect($this->getRedirectUrlByRole($user->rol));
    }
    
    // Método para actualizar perfil completo (nombre y rol)
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'name' => 'required|string|max:255',
            'rol' => 'required|in:academia,profesor,alumno',
        ]);
        
        $oldRole = $user->rol;
        
        Log::info('Actualizando perfil', [
            'user_id' => $user->id,
            'old_name' => $user->name,
            'new_name' => $request->name,
            'old_role' => $oldRole,
            'new_role' => $request->rol,
        ]);
        
        $user->name = strip_tags($request->name);
        if ($user->rol !== 'admin') {
            $user->rol = $request->rol;
        }
        $user->save();
        
        Auth::setUser($user);
        
        $roleChanged = $oldRole !== $user->rol;
        
        if ($request->expectsJson() || $request->ajax()) {
            $response = [
                'success' => true,
                'message' => 'Perfil actualizado correctamente',
                'role_changed' => $roleChanged,
                'new_role' => $user->rol,
                'new_name' => $user->name
            ];
            
            if ($roleChanged) {
                $response['redirect_url'] = $this->getRedirectUrlByRole($user->rol);
            }
            
            return response()->json($response);
        }
        
        if ($roleChanged) {
            return redirect($this->getRedirectUrlByRole($user->rol))->with('success', 'Perfil actualizado correctamente.');
        }
        
        return back()->with('success', 'Perfil actualizado correctamente.');
    }
    
    private function getRedirectUrlByRole($role)
    {
        switch ($role) {
            case 'academia':
                return route('academia.miscursos');
            case 'profesor':
                return route('profesor.miscursos');
            case 'alumno':
                return route('alumno.index');
            case 'admin':
                return route('admin.panel');
            default:
                return url('/');
        }
    }

    public function destroy(Request $request)
    {
        $request->validate([
            'confirmation_phrase' => 'required|in:ELIMINAR MI CUENTA',
            'current_password' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (!Hash::check($value, Auth::user()->password)) {
                        $fail('La contraseña actual es incorrecta.');
                    }
                }
            ],
            'final_confirmation' => 'required|accepted'
        ]);

        $user = Auth::user();

        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            
            // Eliminar todas las relaciones en orden
            DB::table('user_curso')->where('user_id', $user->id)->delete();
            DB::table('suscripciones')->where('user_id', $user->id)->delete();
            DB::table('emails_enviados')->where('remitente_id', $user->id)->delete();
            DB::table('emails_enviados')->where('destinatario_email', $user->email)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('pagos')->where('user_id', $user->id)->delete();
            DB::table('pagos')->where('academia_id', $user->id)->delete();
            
            // Eliminar cursos académicos asociados al usuario (academia o profesor) y sus datos dependientes
            $cursoIds = DB::table('curso_academicos')
                ->where('academia_id', $user->id)
                ->pluck('id');
            
            if ($cursoIds->isNotEmpty()) {
                DB::table('calificaciones')->whereIn('curso_academico_id', $cursoIds)->delete();
                DB::table('detalles_curso')->whereIn('curso_academico_id', $cursoIds)->delete();
                DB::table('user_curso')->whereIn('curso_academico_id', $cursoIds)->delete();
                DB::table('alumnos_curso')->whereIn('curso_academico_id', $cursoIds)->delete();
                DB::table('curso_academicos')->whereIn('id', $cursoIds)->delete();
            }

            // Finalmente eliminar el usuario
            $user->delete();

            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        
            return redirect()->route('register')
                ->with('success', 'Cuenta eliminada permanentemente.');
                
        } catch (\Exception $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            
            Log::error('Error eliminando usuario: ' . $e->getMessage());
            
            return redirect()->back()
                ->with('error', 'Ha ocurrido un error al eliminar la cuenta. Por favor contacte con soporte.');
        }
    }
}

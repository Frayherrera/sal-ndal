<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // «Recordarme» guarda una cookie que mantiene la sesión hasta cerrar sesión
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if (! $user->activo) {
                Auth::logout();

                return back()->withErrors([
                    'email' => 'Tu cuenta está desactivada. Habla con el administrador.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();

            // Cada rol entra a su inicio (si la URL guardada no le corresponde, VerificarRol lo devuelve ahí)
            return redirect()->intended(route($user->rutaInicio()));
        }

        return back()->withErrors([
            'email' => 'Las credenciales proporcionadas no coinciden con nuestros registros.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}

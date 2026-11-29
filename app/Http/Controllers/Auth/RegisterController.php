<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * Mostrar formulario de registro.
     */
    public function showRegistrationForm(): View
    {
        return view('auth.login');
    }

    /**
     * Procesar registro de nuevo usuario.
     */
    public function register(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $usuario = $this->authService->registrarUsuario($datos);
        } catch (ValidationException $e) {
            return back()
                ->withErrors($e->errors())
                ->onlyInput('name', 'email', 'phone', 'address');
        }

        $this->authService->iniciarSesion($usuario);

        $request->session()->regenerate();

        return redirect()->intended('/')->with('success', '¡Bienvenido a CColcas, ' . $usuario->name . '!');
    }
}
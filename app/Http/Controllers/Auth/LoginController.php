<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * Mostrar formulario de inicio de sesión.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Procesar inicio de sesión.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $usuario = $this->authService->validarCredenciales(
            $credentials['email'],
            $credentials['password']
        );

        if (!$usuario) {
            return back()
                ->withErrors(['email' => 'Las credenciales no coinciden con nuestros registros.'])
                ->onlyInput('email');
        }

        $this->authService->iniciarSesion($usuario, $request->boolean('remember'));

        $request->session()->regenerate();

        // Redirección basada en rol
        return $this->redirectByRole($usuario);
    }

    /**
     * Redirige al usuario según su rol
     */
    protected function redirectByRole($usuario): RedirectResponse
    {
        // Si hay URL intencionada (usuario intentó acceder a ruta protegida), respetarla
        if (session()->has('url.intended')) {
            return redirect()->intended('/');
        }

        // Redirección por rol
        if ($usuario->is_seller) {
            return redirect()->route('vendedor.pedidos.pendientes');
        }

        if (in_array($usuario->role, ['repartidor', 'admin'])) {
            return redirect()->route('repartidor.entregas.pendientes');
        }

        // Comprador por defecto
        return redirect()->route('home');
    }

    /**
     * Cerrar sesión.
     */
    public function logout(Request $request): RedirectResponse
    {
        $this->authService->cerrarSesion();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Registrar un nuevo usuario comprador.
     *
     * @param array $datos ['name', 'email', 'password', 'phone?', 'address?']
     * @return User
     * @throws ValidationException
     */
    public function registrarUsuario(array $datos): User
    {
        // Verificar si el email ya existe
        if (User::where('email', $datos['email'])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Este correo electrónico ya está registrado.',
            ]);
        }

        // Validar longitud de contraseña
        if (strlen($datos['password']) < 8) {
            throw ValidationException::withMessages([
                'password' => 'La contraseña debe tener al menos 8 caracteres.',
            ]);
        }

        // Crear usuario
        $usuario = User::create([
            'name' => $datos['name'],
            'email' => $datos['email'],
            'password' => Hash::make($datos['password']),
            'phone' => $datos['phone'] ?? null,
            'address' => $datos['address'] ?? null,
        ]);

        return $usuario;
    }

    /**
     * Validar credenciales de inicio de sesión.
     *
     * @param string $email
     * @param string $password
     * @return User|false
     */
    public function validarCredenciales(string $email, string $password): User|false
    {
        $usuario = User::where('email', $email)->first();

        if (!$usuario || !Hash::check($password, $usuario->password)) {
            return false;
        }

        return $usuario;
    }

    /**
     * Iniciar sesión del usuario (crear sesión en Laravel).
     *
     * @param User $usuario
     * @param bool $remember
     * @return void
     */
    public function iniciarSesion(User $usuario, bool $remember = false): void
    {
        auth()->login($usuario, $remember);
    }

    /**
     * Cerrar sesión del usuario.
     *
     * @return void
     */
    public function cerrarSesion(): void
    {
        auth()->logout();
    }
}
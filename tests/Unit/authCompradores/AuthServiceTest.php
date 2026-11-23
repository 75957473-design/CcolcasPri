<?php

namespace Tests\Unit\authCompradores;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authService = new AuthService();
    }

    /** @test */
    public function cp_hu002_001_registrar_usuario_crea_usuario_con_password_hasheado()
    {
        // Given
        $datos = [
            'name' => 'Carlos Pérez',
            'email' => 'carlos@gmail.com',
            'password' => 'Password123!',
            'phone' => '+51 999 888 777',
            'address' => 'Av. Principal 123',
        ];

        // When
        $usuario = $this->authService->registrarUsuario($datos);

        // Then
        $this->assertInstanceOf(User::class, $usuario);
        $this->assertEquals('Carlos Pérez', $usuario->name);
        $this->assertEquals('carlos@gmail.com', $usuario->email);
        $this->assertEquals('+51 999 888 777', $usuario->phone);
        $this->assertEquals('Av. Principal 123', $usuario->address);
        $this->assertTrue(Hash::check('Password123!', $usuario->password));
        $this->assertDatabaseHas('users', ['email' => 'carlos@gmail.com']);
    }

    /** @test */
    public function cp_hu002_001_registrar_usuario_sin_campos_opcionales_crea_usuario_valido()
    {
        // Given
        $datos = [
            'name' => 'Ana Gómez',
            'email' => 'ana@gmail.com',
            'password' => 'Password123!',
        ];

        // When
        $usuario = $this->authService->registrarUsuario($datos);

        // Then
        $this->assertInstanceOf(User::class, $usuario);
        $this->assertEquals('Ana Gómez', $usuario->name);
        $this->assertEquals('ana@gmail.com', $usuario->email);
        $this->assertNull($usuario->phone);
        $this->assertNull($usuario->address);
        $this->assertTrue(Hash::check('Password123!', $usuario->password));
    }

    /** @test */
    public function cp_hu002_003_registrar_usuario_email_duplicado_lanza_validation_exception()
    {
        // Given
        User::factory()->create(['email' => 'duplicado@test.com']);
        $datos = [
            'name' => 'Otro Usuario',
            'email' => 'duplicado@test.com',
            'password' => 'Password123!',
        ];

        // When / Then
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('ya está registrado');

        $this->authService->registrarUsuario($datos);
    }

    /** @test */
    public function cp_hu002_003_registrar_usuario_password_corta_lanza_validation_exception()
    {
        // Given
        $datos = [
            'name' => 'Usuario Test',
            'email' => 'test@test.com',
            'password' => '123', // Menos de 8 caracteres
        ];

        // When / Then
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('al menos 8 caracteres');

        $this->authService->registrarUsuario($datos);
    }

    /** @test */
    public function cp_hu002_002_validar_credenciales_retorna_usuario_si_son_correctas()
    {
        // Given
        $user = User::factory()->create([
            'email' => 'valido@test.com',
            'password' => Hash::make('Password123!'),
        ]);

        // When
        $resultado = $this->authService->validarCredenciales('valido@test.com', 'Password123!');

        // Then
        $this->assertInstanceOf(User::class, $resultado);
        $this->assertEquals($user->id, $resultado->id);
    }

    /** @test */
    public function cp_hu002_002_validar_credenciales_retorna_false_si_password_incorrecta()
    {
        // Given
        User::factory()->create([
            'email' => 'valido@test.com',
            'password' => Hash::make('Password123!'),
        ]);

        // When
        $resultado = $this->authService->validarCredenciales('valido@test.com', 'WrongPassword123!');

        // Then
        $this->assertFalse($resultado);
    }

    /** @test */
    public function cp_hu002_002_validar_credenciales_retorna_false_si_email_no_existe()
    {
        // When
        $resultado = $this->authService->validarCredenciales('noexiste@test.com', 'Password123!');

        // Then
        $this->assertFalse($resultado);
    }

    /** @test */
    public function cp_hu002_004_iniciar_sesion_autentica_usuario()
    {
        // Given
        $user = User::factory()->create();

        // When
        $this->authService->iniciarSesion($user);

        // Then
        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function cp_hu002_004_cerrar_sesion_desautentica_usuario()
    {
        // Given
        $user = User::factory()->create();
        $this->authService->iniciarSesion($user);
        $this->assertAuthenticatedAs($user);

        // When
        $this->authService->cerrarSesion();

        // Then
        $this->assertGuest();
    }
}
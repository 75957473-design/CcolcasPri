<?php

namespace Tests\Integration\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * HU-002: Autenticación Compradores
 * Pruebas de integración HTTP: Ruta → Controller → AuthService → Model → BD → JSON
 *
 * CP-INT-005: Registro de nuevos compradores con validaciones de seguridad y campos requeridos
 * CP-INT-006: Inicio de sesión de usuarios registrados
 * CP-INT-007: Cierre de sesión de usuario autenticado
 * CP-INT-008: Consultar datos del usuario autenticado
 */
class AuthControllerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    // ================================================================
    // CP-INT-005: Registro de nuevos compradores
    // ================================================================

    /** @test CP-INT-005 Escenario 1: Registro exitoso con todos los campos */
    public function test_CP_INT_005_registro_exitoso_con_todos_los_campos(): void
    {
        $payload = [
            'name' => 'Carlos Pérez',
            'email' => 'carlos@gmail.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'phone' => '+51 999 888 777',
            'address' => 'Av. Principal 123',
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Usuario registrado correctamente')
            ->assertJsonPath('data.name', 'Carlos Pérez')
            ->assertJsonPath('data.email', 'carlos@gmail.com')
            ->assertJsonPath('data.phone', '+51 999 888 777')
            ->assertJsonPath('data.address', 'Av. Principal 123')
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'phone', 'address', 'role']]);

        // Verificar persistencia en BD
        $this->assertDatabaseHas('users', [
            'email' => 'carlos@gmail.com',
            'phone' => '+51 999 888 777',
            'address' => 'Av. Principal 123',
        ]);

        // Verificar password hasheado
        $user = User::where('email', 'carlos@gmail.com')->first();
        $this->assertTrue(Hash::check('Password123!', $user->password));
    }

    /** @test CP-INT-005 Escenario 2: Registro sin campos opcionales (teléfono y dirección) */
    public function test_CP_INT_005_registro_sin_campos_opcionales(): void
    {
        $payload = [
            'name' => 'Ana',
            'email' => 'ana@test.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.phone', null)
            ->assertJsonPath('data.address', null);

        $this->assertDatabaseHas('users', [
            'email' => 'ana@test.com',
            'phone' => null,
            'address' => null,
        ]);
    }

    /** @test CP-INT-005 Escenario 3: Email duplicado */
    public function test_CP_INT_005_registro_email_duplicado_rechazado(): void
    {
        User::factory()->create(['email' => 'existente@test.com']);

        $payload = [
            'name' => 'Otro',
            'email' => 'existente@test.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['email']);

        // Verificar que solo existe 1 usuario con ese email
        $this->assertDatabaseCount('users', 1);
    }

    /** @test CP-INT-005 Escenario 4: Contraseña menor a 8 caracteres (valor límite inferior) */
    public function test_CP_INT_005_registro_password_menor_8_caracteres(): void
    {
        $payload = [
            'name' => 'Test',
            'email' => 'nuevo@test.com',
            'password' => '123',
            'password_confirmation' => '123',
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['password']);
    }

    /** @test CP-INT-005 Escenario 5: Contraseña sin confirmación (campo requerido faltante) */
    public function test_CP_INT_005_registro_password_sin_confirmacion(): void
    {
        $payload = [
            'name' => 'Test',
            'email' => 'nuevo@test.com',
            'password' => 'Password123!',
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['password']);
    }

    // ================================================================
    // CP-INT-006: Inicio de sesión de usuarios registrados
    // ================================================================

    /** @test CP-INT-006 Escenario 1: Login exitoso con credenciales válidas */
    public function test_CP_INT_006_login_exitoso_credenciales_validas(): void
    {
        User::factory()->create([
            'email' => 'valido@test.com',
            'password' => Hash::make('Password123!'),
            'name' => 'Usuario Válido',
            'phone' => '+51 999 888 777',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'valido@test.com',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Inicio de sesión exitoso')
            ->assertJsonPath('data.email', 'valido@test.com')
            ->assertJsonPath('data.name', 'Usuario Válido')
            ->assertJsonPath('data.phone', '+51 999 888 777')
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'phone', 'address', 'role', 'is_seller']]);
    }

    /** @test CP-INT-006 Escenario 2: Login con opción de recordar sesión */
    public function test_CP_INT_006_login_con_recordar_sesion(): void
    {
        User::factory()->create([
            'email' => 'valido@test.com',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'valido@test.com',
            'password' => 'Password123!',
            'remember' => true,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    /** @test CP-INT-006 Escenario 3: Contraseña incorrecta */
    public function test_CP_INT_006_login_password_incorrecta(): void
    {
        User::factory()->create([
            'email' => 'valido@test.com',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'valido@test.com',
            'password' => 'Incorrecta',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Credenciales inválidas');
    }

    /** @test CP-INT-006 Escenario 4: Email inexistente */
    public function test_CP_INT_006_login_email_inexistente(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'noexiste@test.com',
            'password' => 'cualquiera',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Credenciales inválidas');
    }

    // ================================================================
    // CP-INT-007: Cierre de sesión de usuario autenticado
    // ================================================================

    /** @test CP-INT-007 Escenario 1: Logout exitoso */
    public function test_CP_INT_007_logout_exitoso(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/auth/logout');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Sesión cerrada correctamente');
    }

    // ================================================================
    // CP-INT-008: Consultar datos del usuario autenticado
    // ================================================================

    /** @test CP-INT-008 Escenario 1: Usuario autenticado consulta su perfil */
    public function test_CP_INT_008_perfil_usuario_autenticado(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'phone' => '+51 999 888 777',
            'address' => 'Dirección test',
        ]);

        $response = $this->actingAs($user)->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Test User')
            ->assertJsonPath('data.email', 'test@test.com')
            ->assertJsonPath('data.phone', '+51 999 888 777')
            ->assertJsonPath('data.address', 'Dirección test');
    }

    /** @test CP-INT-008 Escenario 2: Usuario sin autenticar consulta el perfil */
    public function test_CP_INT_008_perfil_sin_autenticar_rechazado(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401);
    }
}
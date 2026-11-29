<?php

namespace Tests\Integration\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * HU-002: Autenticación Compradores
 * Pruebas de integración HTTP: Ruta → Controller → AuthService → Model → BD → JSON
 */
class AuthControllerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test Escenario 1: Registro exitoso → 201 + usuario en BD + password hasheado */
    public function test_registro_usuario_exitoso(): void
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

    /** @test Escenario 2: Registro sin campos opcionales (phone, address null) */
    public function test_registro_usuario_sin_campos_opcionales(): void
    {
        $payload = [
            'name' => 'Ana',
            'email' => 'ana@test.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.phone', null)
            ->assertJsonPath('data.address', null);

        $this->assertDatabaseHas('users', [
            'email' => 'ana@test.com',
            'phone' => null,
            'address' => null,
        ]);
    }

    /** @test Escenario 3: Email duplicado → 422 + error validación + NO inserta duplicado */
    public function test_registro_email_duplicado_rechazado(): void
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

    /** @test Escenario 4: Password < 8 caracteres → 422 */
    public function test_registro_password_muy_corta_rechazado(): void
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

    /** @test Escenario 5: Password sin confirmar → 422 */
    public function test_registro_password_sin_confirmar_rechazado(): void
    {
        $payload = [
            'name' => 'Test',
            'email' => 'nuevo@test.com',
            'password' => 'Password123!',
        ];

        $response = $this->postJson('/api/auth/registro', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    /** @test Escenario 6: Login exitoso → 200 + datos usuario */
    public function test_login_exitoso_retorna_datos_usuario(): void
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

    /** @test Escenario 7: Login con remember → 200 */
    public function test_login_con_remember(): void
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

    /** @test Escenario 8: Login credenciales inválidas (password incorrecta) → 401 */
    public function test_login_password_incorrecta(): void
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

    /** @test Escenario 9: Login email inexistente → 401 */
    public function test_login_email_inexistente(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'noexiste@test.com',
            'password' => 'cualquiera',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Credenciales inválidas');
    }

    /** @test Escenario 10: Logout → 200 */
    public function test_logout(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/auth/logout');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Sesión cerrada correctamente');
    }

    /** @test Escenario 11: Obtener usuario autenticado (/me) */
    public function test_me_retorna_usuario_autenticado(): void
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

    /** @test Escenario 12: /me sin autenticar → 401 */
    public function test_me_sin_autenticar_retorna_401(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401);
    }
}
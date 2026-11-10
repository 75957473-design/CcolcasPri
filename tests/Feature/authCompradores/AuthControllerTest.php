<?php

namespace Tests\Feature\authCompradores;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function cp_hu002_001_vista_login_se_muestra_correctamente()
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200)
            ->assertViewIs('auth.login')
            ->assertSee('Iniciar Sesión')
            ->assertSee('Crear Cuenta')
            ->assertSee('Correo electrónico')
            ->assertSee('Contraseña')
            ->assertSee('Recordarme')
            ->assertSee('_token'); // Token CSRF renderizado
    }

    /** @test */
    public function cp_hu002_001_vista_register_se_muestra_correctamente()
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200)
            ->assertViewIs('auth.login')
            ->assertSee('Crear Cuenta')
            ->assertSee('Iniciar Sesión')
            ->assertSee('Nombre completo')
            ->assertSee('Correo electrónico')
            ->assertSee('Teléfono')
            ->assertSee('Dirección')
            ->assertSee('Contraseña')
            ->assertSee('Confirmar contraseña')
            ->assertSee('_token'); // Token CSRF renderizado
    }

    /** @test */
    public function cp_hu002_004_login_con_credenciales_validas_redirige_a_home()
    {
        $user = User::factory()->create([
            'email' => 'test@test.com',
            'password' => bcrypt('Password123!'),
        ]);

        $response = $this->post(route('login.post'), [
            'email' => 'test@test.com',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(302)
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function cp_hu002_002_login_con_password_incorrecta_muestra_error()
    {
        User::factory()->create([
            'email' => 'test@test.com',
            'password' => bcrypt('Password123!'),
        ]);

        $response = $this->post(route('login.post'), [
            'email' => 'test@test.com',
            'password' => 'WrongPassword123!',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test */
    public function cp_hu002_002_login_con_email_inexistente_muestra_error()
    {
        $response = $this->post(route('login.post'), [
            'email' => 'noexiste@test.com',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test */
    public function cp_hu002_003_registro_usuario_valido_crea_usuario_y_redirige()
    {
        $response = $this->post(route('register.post'), [
            'name' => 'Nuevo Usuario',
            'email' => 'nuevo@test.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'phone' => '+51 999 888 777',
            'address' => 'Av. Test 123',
        ]);

        $response->assertStatus(302)
            ->assertRedirect('/')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'nuevo@test.com',
            'name' => 'Nuevo Usuario',
        ]);

        $this->assertAuthenticated();
    }

    /** @test */
    public function cp_hu002_003_registro_email_duplicado_retorna_error_422()
    {
        User::factory()->create(['email' => 'existente@test.com']);

        $response = $this->post(route('register.post'), [
            'name' => 'Otro Usuario',
            'email' => 'existente@test.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('email');
    }

    /** @test */
    public function cp_hu002_003_registro_password_corta_retorna_error_422()
    {
        $response = $this->post(route('register.post'), [
            'name' => 'Usuario Test',
            'email' => 'test@test.com',
            'password' => '123',
            'password_confirmation' => '123',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('password');
    }

    /** @test */
    public function cp_hu002_003_registro_password_confirmation_no_coincide_retorna_error()
    {
        $response = $this->post(route('register.post'), [
            'name' => 'Usuario Test',
            'email' => 'test@test.com',
            'password' => 'Password123!',
            'password_confirmation' => 'DifferentPass123!',
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors('password');
    }

    /** @test */
    public function cp_hu002_003_registro_campos_requeridos_vacios_retorna_errores()
    {
        $response = $this->post(route('register.post'), []);

        $response->assertStatus(302)
            ->assertSessionHasErrors(['name', 'email', 'password']);
    }

    /** @test */
    public function cp_hu002_008_login_form_contains_csrf_token()
    {
        $response = $this->get(route('login'));

        // Verificar que el formulario incluye el token CSRF renderizado
        $response->assertSee('_token');
    }

    /** @test */
    public function cp_hu002_008_register_form_contains_csrf_token()
    {
        $response = $this->get(route('register'));

        // Verificar que el formulario incluye el token CSRF renderizado
        $response->assertSee('_token');
    }

    /** @test */
    public function cp_hu002_006_logout_desautentica_y_redirige()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post(route('logout'));

        $response->assertStatus(302)
            ->assertRedirect('/');
        $this->assertGuest();
    }

    /** @test */
    public function cp_hu002_006_usuario_autenticado_ve_opcion_cerrar_sesion()
    {
        $user = User::factory()->create(['name' => 'Juan Pérez']);
        $this->actingAs($user);

        $response = $this->get('/');

        // Usuario autenticado debe ver enlace de cerrar sesión (no login/register)
        $response->assertSee('Cerrar Sesión')
            ->assertDontSee('Iniciar Sesión')
            ->assertDontSee('Registrarse');
    }

    /** @test */
    public function cp_hu002_005_middleware_guest_bloquea_acceso_si_autenticado()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('login'));
        $response->assertStatus(302)
            ->assertRedirect('/');

        $response = $this->get(route('register'));
        $response->assertStatus(302)
            ->assertRedirect('/');
    }

    /** @test */
    public function cp_hu002_005_middleware_auth_bloquea_logout_si_no_autenticado()
    {
        $response = $this->post(route('logout'));
        $response->assertStatus(302)
            ->assertRedirect(route('login'));
    }
}
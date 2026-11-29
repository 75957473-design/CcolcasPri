<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AccesoSistemaDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        User::factory()->create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);
    }

    // ==========================================
    // CP-HU002-001: Login
    // Técnica: Particiones de equivalencia + Valores límite + Transiciones de estado
    // ==========================================

    public function test_login_credenciales_validas_transicion_autenticado(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('input[name="email"]', 'admin@test.com')
                ->type('input[name="password"]', 'password123')
                ->press('button[type="submit"]')
                ->waitForLocation('/')
                ->assertPathIs('/')
                ->assertSee('Cerrar Sesión')
                ->assertSee('Admin Test');
        });
    }

    public function test_login_email_inexistente(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('input[name="email"]', 'noexiste@test.com')
                ->type('input[name="password"]', 'cualquier')
                ->press('button[type="submit"]')
                ->waitForText('Las credenciales no coinciden')
                ->assertPathIs('/login')
                ->assertSee('Las credenciales no coinciden');
        });
    }

    public function test_login_email_valido_password_incorrecta(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('input[name="email"]', 'admin@test.com')
                ->type('input[name="password"]', 'wrongpass')
                ->press('button[type="submit"]')
                ->waitForText('Las credenciales no coinciden')
                ->assertPathIs('/login')
                ->assertSee('Las credenciales no coinciden');
        });
    }

    public function test_login_email_formato_invalido_valor_limite(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('input[name="email"]', 'correo-invalido')
                ->type('input[name="password"]', '12345678')
                ->press('button[type="submit"]')
                ->assertSee('Debe ingresar un correo válido');
        });
    }

    public function test_login_con_recordarme_persistencia(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('input[name="email"]', 'admin@test.com')
                ->type('input[name="password"]', 'password123')
                ->check('remember')
                ->press('button[type="submit"]')
                ->waitForLocation('/')
                ->assertPathIs('/')
                ->assertSee('Cerrar Sesión');
        });
    }

    // ==========================================
    // CP-HU002-002: Navegación tabs login/registro
    // Técnica: Transiciones de estado (UI)
    // ==========================================

    public function test_click_tab_crear_cuenta_desde_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->click('#tab-register')
                ->waitForText('Crear Cuenta')
                ->assertSee('Crear Cuenta')
                ->assertVisible('input[name="name"]')
                ->assertVisible('input[name="email"]')
                ->assertVisible('input[name="password"]')
                ->assertVisible('input[name="password_confirmation"]')
                ->assertVisible('input[name="phone"]')
                ->assertVisible('textarea[name="address"]');
        });
    }

    public function test_click_tab_iniciar_sesion_desde_registro(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->click('#tab-register')
                ->waitForText('Crear Cuenta')
                ->click('#tab-login')
                ->waitForText('Iniciar Sesión')
                ->assertSee('Iniciar Sesión')
                ->assertVisible('input[name="email"]')
                ->assertVisible('input[name="password"]')
                ->assertVisible('input[name="remember"]')
                ->assertDontSee('input[name="name"]');
        });
    }

    // ==========================================
    // CP-HU002-003: Registro nueva cuenta
    // Técnica: Particiones de equivalencia + Valores límite + Tablas de decisión
    // ==========================================

    public function test_registro_datos_completos_validos(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->click('#tab-register')
                ->waitForText('Crear Cuenta')
                ->type('input[name="name"]', 'María Gómez')
                ->type('input[name="email"]', 'maria@test.com')
                ->type('input[name="password"]', 'password123')
                ->type('input[name="password_confirmation"]', 'password123')
                ->type('input[name="phone"]', '+51999888777')
                ->type('textarea[name="address"]', 'Av. Sol 123')
                ->press('button[type="submit"]')
                ->waitForLocation('/')
                ->assertPathIs('/')
                ->assertSee('Cerrar Sesión')
                ->assertSee('María Gómez');
        });
    }

    public function test_registro_email_duplicado_particion_invalida(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->click('#tab-register')
                ->waitForText('Crear Cuenta')
                ->type('input[name="name"]', 'Otro Usuario')
                ->type('input[name="email"]', 'admin@test.com')
                ->type('input[name="password"]', 'password123')
                ->type('input[name="password_confirmation"]', 'password123')
                ->press('button[type="submit"]')
                ->waitForText('El correo ya está registrado')
                ->assertSee('El correo ya está registrado');
        });
    }

    public function test_registro_password_menor_8_caracteres_valor_limite(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->click('#tab-register')
                ->waitForText('Crear Cuenta')
                ->type('input[name="name"]', 'Usuario Test')
                ->type('input[name="email"]', 'test@test.com')
                ->type('input[name="password"]', '1234567')
                ->type('input[name="password_confirmation"]', '1234567')
                ->press('button[type="submit"]')
                ->waitForText('al menos 8 caracteres')
                ->assertSee('al menos 8 caracteres');
        });
    }

    public function test_registro_password_diferente_confirm_tabla_decision(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->click('#tab-register')
                ->waitForText('Crear Cuenta')
                ->type('input[name="name"]', 'Usuario Test')
                ->type('input[name="email"]', 'test2@test.com')
                ->type('input[name="password"]', 'password123')
                ->type('input[name="password_confirmation"]', 'password321')
                ->press('button[type="submit"]')
                ->waitForText('Las contraseñas no coinciden')
                ->assertSee('Las contraseñas no coinciden');
        });
    }

    public function test_registro_campos_opcionales_vacios(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->click('#tab-register')
                ->waitForText('Crear Cuenta')
                ->type('input[name="name"]', 'Usuario Mínimo')
                ->type('input[name="email"]', 'minimo@test.com')
                ->type('input[name="password"]', 'password123')
                ->type('input[name="password_confirmation"]', 'password123')
                ->press('button[type="submit"]')
                ->waitForLocation('/')
                ->assertPathIs('/')
                ->assertSee('Cerrar Sesión');
        });
    }
}
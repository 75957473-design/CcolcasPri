<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AccesoSistemaDuskTest extends DuskTestCase
{
    // Helper para hacer logout si está autenticado (usando ruta Dusk)
    protected function ensureGuest(Browser $browser): void
    {
        $browser->visit('/_dusk/logout')
            ->pause(500);
    }

    // ==========================================
    // CP-HU002-001: Login
    // Técnica: Particiones de equivalencia + Valores límite + Transiciones de estado
    // ==========================================

    public function test_login_credenciales_validas_transicion_autenticado(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/login')
                ->type('#email', 'vendedor@ccolcas.com')
                ->type('#password', 'VendedorPass123!')
                ->press('button.btn-login')
                ->pause(3000)
                ->assertSee('Cerrar Sesión')
                ->assertSee('Vendedor');
        });
    }

    public function test_login_comprador_redirige_home(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/login')
                ->type('#email', 'carlos@gmail.com')
                ->type('#password', 'Password123!')
                ->press('button.btn-login')
                ->pause(3000)
                ->assertSee('Cerrar Sesión');
            // El navbar no muestra el nombre, solo "Cerrar Sesión" y carrito
        });
    }

    public function test_login_email_inexistente(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/login')
                ->type('#email', 'noexiste@test.com')
                ->type('#password', 'cualquier')
                ->press('button.btn-login')
                ->waitForText('Las credenciales no coinciden')
                ->assertPathIs('/login')
                ->assertSee('Las credenciales no coinciden');
        });
    }

    public function test_login_email_valido_password_incorrecta(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/login')
                ->type('#email', 'vendedor@ccolcas.com')
                ->type('#password', 'wrongpass')
                ->press('button.btn-login')
                ->waitForText('Las credenciales no coinciden')
                ->assertPathIs('/login')
                ->assertSee('Las credenciales no coinciden');
        });
    }

    public function test_login_email_formato_invalido_valor_limite(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/login')
                ->type('#email', 'correo-invalido')
                ->type('#password', '12345678')
                ->press('button.btn-login')
                ->pause(1000)
                ->assertSee('correo electrónico válida');
        });
    }

    public function test_login_con_recordarme_persistencia(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/login')
                ->type('#email', 'vendedor@ccolcas.com')
                ->type('#password', 'VendedorPass123!')
                ->check('#remember')
                ->press('button.btn-login')
                ->pause(3000)
                ->assertSee('Cerrar Sesión');
        });
    }

    // ==========================================
    // CP-HU002-002: Navegación login/registro
    // Técnica: Transiciones de estado (UI)
    // ==========================================

    public function test_ir_a_pagina_registro(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/register')
                ->assertSee('Crear Cuenta')
                ->assertVisible('#name')
                ->assertVisible('#email_reg')
                ->assertVisible('#password_reg')
                ->assertVisible('#password_confirmation')
                ->assertVisible('#phone')
                ->assertVisible('#address');
        });
    }

    public function test_ir_a_pagina_login(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/login')
                ->assertSee('Iniciar Sesión')
                ->assertVisible('#email')
                ->assertVisible('#password')
                ->assertVisible('#remember')
                ->assertDontSee('#name');
        });
    }

    // ==========================================
    // CP-HU002-003: Registro nueva cuenta
    // Técnica: Particiones de equivalencia + Valores límite + Tablas de decisión
    // ==========================================

    public function test_registro_datos_completos_validos(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/register')
                ->type('#name', 'María Gómez')
                ->type('#email_reg', 'maria' . time() . '@test.com')
                ->type('#password_reg', 'password123')
                ->type('#password_confirmation', 'password123')
                ->type('#phone', '+51999888777')
                ->type('#address', 'Av. Sol 123')
                ->scrollIntoView('button.btn-register')
                ->pause(500)
                ->press('button.btn-register')
                ->pause(3000)
                ->assertSee('Cerrar Sesión');
            // Navbar no muestra el nombre, solo "Cerrar Sesión"
        });
    }

    public function test_registro_email_duplicado_particion_invalida(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/register')
                ->type('#name', 'Otro Usuario')
                ->type('#email_reg', 'vendedor@ccolcas.com')
                ->type('#password_reg', 'password123')
                ->type('#password_confirmation', 'password123')
                ->scrollIntoView('button.btn-register')
                ->pause(500)
                ->press('button.btn-register')
                ->waitForText('El correo electrónico ya ha sido tomado')
                ->assertSee('El correo electrónico ya ha sido tomado');
        });
    }

    public function test_registro_password_menor_8_caracteres_valor_limite(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/register')
                ->type('#name', 'Usuario Test')
                ->type('#email_reg', 'test' . time() . '@test.com')
                ->type('#password_reg', '1234567')
                ->type('#password_confirmation', '1234567')
                ->scrollIntoView('button.btn-register')
                ->pause(500)
                ->press('button.btn-register')
                ->waitForText('al menos 8 caracteres')
                ->assertSee('al menos 8 caracteres');
        });
    }

    public function test_registro_password_diferente_confirm_tabla_decision(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/register')
                ->type('#name', 'Usuario Test')
                ->type('#email_reg', 'test2' . time() . '@test.com')
                ->type('#password_reg', 'password123')
                ->type('#password_confirmation', 'password321')
                ->scrollIntoView('button.btn-register')
                ->pause(500)
                ->press('button.btn-register')
                ->waitForText('La confirmación del campo contraseña no coincide')
                ->assertSee('La confirmación del campo contraseña no coincide');
        });
    }

    public function test_registro_campos_opcionales_vacios(): void
    {
        $this->browse(function (Browser $browser) {
            $this->ensureGuest($browser);
            $browser->visit('/register')
                ->type('#name', 'Usuario Mínimo')
                ->type('#email_reg', 'minimo' . time() . '@test.com')
                ->type('#password_reg', 'password123')
                ->type('#password_confirmation', 'password123')
                ->scrollIntoView('button.btn-register')
                ->pause(500)
                ->press('button.btn-register')
                ->pause(3000)
                ->assertSee('Cerrar Sesión');
        });
    }
}
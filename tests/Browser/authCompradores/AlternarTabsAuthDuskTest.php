<?php

namespace Tests\Browser\authCompradores;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AlternarTabsAuthDuskTest extends DuskTestCase
{
    /** @test */
    public function cp_hu002_005_alternar_tab_crear_cuenta_desde_login()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('login'))
                ->assertPathIs('/login')
                ->assertVisible('@tab-login')
                ->assertVisible('@tab-crear-cuenta')
                ->click('@tab-crear-cuenta')
                ->waitForText('Crear Cuenta CColcas')
                ->assertVisible('@input-confirm-password')
                ->assertVisible('@input-name')
                ->assertVisible('@input-phone')
                ->assertVisible('@input-address');
        });
    }

    /** @test */
    public function cp_hu002_005_alternar_tab_iniciar_sesion_desde_register()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('register'))
                ->assertPathIs('/register')
                ->click('@tab-iniciar-sesion')
                ->waitForText('Iniciar Sesión')
                ->assertVisible('@input-email')
                ->assertVisible('@input-password')
                ->assertMissing('@input-confirm-password')
                ->assertMissing('@input-name');
        });
    }

    /** @test */
    public function cp_hu002_005_navegacion_teclado_entre_tabs()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('login'))
                ->keys('@tab-iniciar-sesion', '{arrow_right}')
                ->waitForText('Crear Cuenta')
                ->assertVisible('@input-confirm-password')
                ->keys('@tab-crear-cuenta', '{arrow_left}')
                ->waitForText('Iniciar Sesión')
                ->assertMissing('@input-confirm-password');
        });
    }
}
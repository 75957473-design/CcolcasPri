<?php

namespace Tests\Browser\authCompradores;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class FlujoRegistroDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** @test */
    public function cp_hu002_005_usuario_sin_cuenta_entra_a_register_y_completa_formulario()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit(route('register'))
                ->assertPathIs('/register')
                ->assertSee('Crear Cuenta')
                ->type('@input-name', 'Carlos Pérez')
                ->type('@input-email', 'carlos@dusk.test')
                ->type('@input-password', 'Password123!')
                ->type('@input-confirm-password', 'Password123!')
                ->press('@btn-registrar')
                ->waitForLocation('/')
                ->assertPathIs('/')
                ->assertSee('Bienvenido, Carlos Pérez');
        });
    }

    /** @test */
    public function cp_hu002_005_registro_con_email_duplicado_muestra_error()
    {
        User::factory()->create(['email' => 'existente@dusk.test']);

        $this->browse(function (Browser $browser) {
            $browser->visit(route('register'))
                ->type('@input-name', 'Otro Usuario')
                ->type('@input-email', 'existente@dusk.test')
                ->type('@input-password', 'Password123!')
                ->type('@input-confirm-password', 'Password123!')
                ->press('@btn-registrar')
                ->assertSee('ya está registrado');
        });
    }
}
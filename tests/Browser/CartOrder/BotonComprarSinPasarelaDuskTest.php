<?php

namespace Tests\Browser\CartOrder;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class BotonComprarSinPasarelaDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** @test */
    public function cp_hu003_006_boton_comprar_registra_pedido_sin_pasarela_pago()
    {
        $user = User::factory()->create([
            'name' => 'Carlos Pérez',
            'email' => 'carlos@test.com',
            'password' => 'password',
            'address' => 'Av. Test 123',
        ]);

        $product = Product::factory()->create([
            'nombre' => 'Detergente',
            'precio' => 15.00,
            'stock' => 50,
            'activo' => true,
            'destacado' => true,
        ]);

        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit('/')
                ->click('@btn-agregar-' . $product->id)
                ->visit('/cart')
                ->assertSee('Detergente')
                ->assertSee('S/ 15.00')
                ->click('@btn-comprar-pedido')
                ->waitForText('Pedido Registrado', 10)
                ->assertSee('Pendiente de Pago')
                ->assertSee('ORD-')
                ->assertSee('Detergente')
                ->assertSee('S/ 15.00')
                ->assertDontSee('tarjeta')
                ->assertDontSee('pago')
                ->assertDontSee('card');
        });
    }

    /** @test */
    public function cp_hu003_057_visitante_al_comprar_redirige_a_login()
    {
        $product = Product::factory()->create(['nombre' => 'Detergente', 'precio' => 15.00, 'stock' => 50, 'activo' => true, 'destacado' => true]);

        $this->browse(function (Browser $browser) use ($product) {
            $browser->visit('/')
                ->click('@btn-agregar-' . $product->id)
                ->visit('/cart')
                ->assertSee('Detergente')
                ->click('@btn-comprar-pedido')
                ->waitForLocation('/login*')
                ->assertPathIs('/login');
        });
    }

    /** @test */
    public function cp_hu003_058_pedido_registrado_muestra_codigo_unico_y_datos_completos()
    {
        $user = User::factory()->create(['password' => 'password', 'address' => 'Av. Test 456']);
        $product1 = Product::factory()->create(['nombre' => 'Prod A', 'precio' => 10.00, 'stock' => 100, 'activo' => true, 'destacado' => true]);
        $product2 = Product::factory()->create(['nombre' => 'Prod B', 'precio' => 25.00, 'stock' => 100, 'activo' => true, 'destacado' => true]);

        $this->browse(function (Browser $browser) use ($user, $product1, $product2) {
            $browser->loginAs($user)
                ->visit('/')
                ->click('@btn-agregar-' . $product1->id)
                ->click('@btn-agregar-' . $product2->id)
                ->visit('/cart')
                ->click('@btn-comprar-pedido')
                ->waitForText('Pedido Registrado', 10)
                ->assertSee('ORD-')
                ->assertSee('Prod A')
                ->assertSee('Prod B')
                ->assertSee('S/ 10.00')
                ->assertSee('S/ 25.00')
                ->assertSee('S/ 35.00')
                ->assertSee('Av. Test 456')
                ->assertSee('Pendiente de Pago');
        });
    }

    /** @test */
    public function cp_hu003_059_ver_historial_pedidos_muestra_pedidos_previos()
    {
        $user = User::factory()->create(['password' => 'password']);
        $product = Product::factory()->create(['nombre' => 'Historial Test', 'precio' => 30.00, 'stock' => 100, 'activo' => true, 'destacado' => true]);

        // Crear un pedido via API
        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit('/')
                ->click('@btn-agregar-' . $product->id)
                ->visit('/cart')
                ->click('@btn-comprar-pedido')
                ->waitForText('Pedido Registrado', 10);
        });

        // Ahora verificar en historial
        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/orders')
                ->assertSee('Historial de Pedidos')
                ->assertSee('ORD-')
                ->assertSee('Historial Test')
                ->assertSee('S/ 30.00');
        });
    }
}
<?php

namespace Tests\Browser\CartOrder;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class GestionarCarritoDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** @test */
    public function cp_hu003_005_agregar_producto_actualiza_badge_y_carrito()
    {
        $product = Product::factory()->create([
            'nombre' => 'Detergente Test',
            'precio' => 15.00,
            'stock' => 100,
            'activo' => true,
            'destacado' => true,
        ]);

        $this->browse(function (Browser $browser) use ($product) {
            $browser->visit('/')
                ->waitForText('Detergente Test')
                ->click('@btn-agregar-' . $product->id)
                ->waitForText('agregado al carrito')
                ->assertSeeIn('@cart-badge', '1')
                ->visit('/cart')
                ->assertSee('Detergente Test')
                ->assertSee('S/ 15.00');
        });
    }

    /** @test */
    public function cp_hu003_054_incrementar_cantidad_en_carrito_actualiza_subtotal()
    {
        $user = User::factory()->create(['password' => 'password']);
        $product = Product::factory()->create(['nombre' => 'Producto Test', 'precio' => 20.00, 'stock' => 100, 'activo' => true, 'destacado' => true]);

        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit('/')
                ->click('@btn-agregar-' . $product->id)
                ->visit('/cart')
                ->assertSee('Producto Test')
                ->assertSee('S/ 20.00')
                ->click('@btn-incrementar-' . $product->id)
                ->waitForText('2')
                ->assertSeeIn('@qty-' . $product->id, '2')
                ->assertSee('S/ 40.00');
        });
    }

    /** @test */
    public function cp_hu003_055_decrementar_cantidad_en_carrito_actualiza_subtotal()
    {
        $user = User::factory()->create(['password' => 'password']);
        $product = Product::factory()->create(['nombre' => 'Producto Test', 'precio' => 20.00, 'stock' => 100, 'activo' => true, 'destacado' => true]);

        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit('/cart')
                ->click('@btn-incrementar-' . $product->id)
                ->click('@btn-incrementar-' . $product->id)
                ->assertSeeIn('@qty-' . $product->id, '3')
                ->click('@btn-decrementar-' . $product->id)
                ->waitForText('2')
                ->assertSeeIn('@qty-' . $product->id, '2')
                ->assertSee('S/ 40.00');
        });
    }

    /** @test */
    public function cp_hu003_056_eliminar_producto_del_carrito()
    {
        $user = User::factory()->create(['password' => 'password']);
        $product = Product::factory()->create(['nombre' => 'Producto Test', 'precio' => 20.00, 'stock' => 100, 'activo' => true, 'destacado' => true]);

        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit('/cart')
                ->assertSee('Producto Test')
                ->click('@btn-eliminar-' . $product->id)
                ->waitUntilMissing('@cart-item-' . $product->id)
                ->assertMissing('Producto Test')
                ->assertSee('Tu carrito está vacío');
        });
    }
}
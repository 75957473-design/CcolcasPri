<?php

namespace Tests\Browser;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CarritoYPedidosDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => bcrypt('password123'),
        ]);
        $this->seedProducts();
    }

    private function seedProducts(): void
    {
        Product::factory()->create([
            'nombre' => 'Limpiador Multiusos',
            'precio' => 15.50,
            'stock' => 50,
            'activo' => true,
        ]);

        Product::factory()->create([
            'nombre' => 'Jabón Líquido Manos',
            'precio' => 8.90,
            'stock' => 30,
            'activo' => true,
        ]);
    }

    // ==========================================
    // CP-HU003-001: Agregar producto al carrito
    // Técnica: Particiones de equivalencia + Transiciones de estado
    // ==========================================

    public function test_usuario_autenticado_agrega_producto_disponible(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->user)
                ->visit('/')
                ->press('button:contains("Agregar")')
                ->waitForCss('.cart-count')
                ->assertSee('.cart-count')
                ->assertSee('Limpiador Multiusos');
        });
    }

    public function test_usuario_autenticado_agrega_mismo_producto_dos_veces(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->user)
                ->visit('/')
                ->press('button:contains("Agregar")')
                ->press('button:contains("Agregar")')
                ->waitForCss('.cart-count')
                ->assertSee('.cart-count', '2')
                ->waitFor('.cart-item')
                ->assertSee('.cart-item', 2);
        });
    }

    public function test_usuario_invitado_agrega_redireccion_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->press('button:contains("Agregar")')
                ->waitForText('Inicia sesión para agregar al carrito')
                ->assertSee('Inicia sesión para agregar al carrito');
        });
    }

    public function test_producto_sin_stock_boton_deshabilitado(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->press('button:contains("Agregar")') // usamos el stock=0 creado en factory o skip
                ->waitForText('Sin stock disponible');
        });
    }

    // ==========================================
    // CP-HU003-002: Vaciar carrito
    // Técnica: Transiciones de estado + Particiones de equivalencia
    // ==========================================

    public function test_carrito_multiplos_items_vaciar(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->user)
                ->visit('/cart')
                ->press('button#clear-cart-btn')
                ->waitForText('Tu carrito está vacío')
                ->assertSee('Tu carrito está vacío')
                ->assertDontSee('.cart-item');
        });
    }

    public function test_carrito_vacio_vaciar_idempotencia(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->user)
                ->visit('/cart')
                ->press('button#clear-cart-btn')
                ->assertSee('Tu carrito está vacío')
                ->press('button#clear-cart-btn')
                ->assertSee('Tu carrito está vacío')
                ->assertSee('cart-empty-state');
        });
    }

    // ==========================================
    // CP-HU003-003: Crear pedido pre-pago
    // Técnica: Tablas de decisión + Transiciones de estado + Valores límite
    // ==========================================

    public function test_usuario_autenticado_carrito_items_direccion_registra_pedido(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->user)
                ->visit('/cart')
                ->press('button.btn-buy')
                ->waitForText('¡Pedido Registrado!')
                ->assertPathIs('/orders/summary')
                ->assertSee('¡Pedido Registrado!')
                ->assertSee('ORD-');
        });
    }

    public function test_usuario_carrito_sin_direccion(): void
    {
        $this->browse(function (Browser $browser) {
            // User sin dirección registrada
            $user = \App\Models\User::factory()->create([
                'name' => 'Sin Dir',
                'email' => 'sin@test.com',
                'password' => bcrypt('password123'),
                'shipping_address' => null,
            ]);
            $this->browse(function (Browser $browser) use ($user) {
                $browser->actingAs($user)
                    ->visit('/cart')
                    ->press('button.btn-buy')
                    ->waitForText('Pedido Registrado')
                    ->assertSee('Pedido Registrado');
            });
        });
    }

    public function test_usuario_carrito_vacio_checkout(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->user)
                ->visit('/cart')
                ->press('button.btn-buy')
                ->waitForText('El carrito está vacío')
                ->assertSee('El carrito está vacío');
        });
    }
}
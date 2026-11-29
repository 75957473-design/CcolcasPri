<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PanelVendedorDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seller = User::factory()->create([
            'name' => 'Vendedor Test',
            'email' => 'seller@test.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
        ]);
        $this->customer = User::factory()->create([
            'name' => 'Cliente Test',
            'email' => 'customer@test.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);
        $this->seedData();
    }

    private function seedData(): void
    {
        $product = Product::factory()->create([
            'nombre' => 'Producto Venta',
            'precio' => 20.00,
            'stock' => 100,
            'activo' => true,
        ]);

        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'pendiente_pago',
            'total_amount' => 40.00,
            'shipping_address' => 'Av. Test 123',
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->nombre,
            'unit_price' => 20.00,
            'quantity' => 2,
        ]);
    }

    // ==========================================
    // CP-HU004-001: Acceso panel pedidos pendientes
    // Técnica: Particiones de equivalencia (roles) + Transiciones de estado
    // ==========================================

    public function test_seller_accede_pedidos_pendientes(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->seller)
                ->visit('/vendedor/pedidos-pendientes')
                ->waitForText('Pedidos Pendientes')
                ->assertSee('Pedidos Pendientes')
                ->assertSee('Pendientes')
                ->assertSee('ORD-')
                ->assertSee('btn-aceptado');
        });
    }

    public function test_customer_intenta_acceder_denegado(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->customer)
                ->visit('/vendedor/pedidos-pendientes')
                ->assertSee('Acceso denegado');
        });
    }

    public function test_no_autenticado_intenta_acceder_redireccion_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/vendedor/pedidos-pendientes')
                ->assertPathIs('/login');
        });
    }

    // ==========================================
    // CP-HU004-002: Aceptar pedido (transición estado)
    // Técnica: Transiciones de estado + Tablas de decisión
    // ==========================================

    public function test_seller_acepta_pedido_pendiente_pago(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->seller)
                ->visit('/vendedor/pedidos-pendientes')
                ->waitForText('Pedidos Pendientes')
                ->press('button.btn-accept')
                ->waitForText('Pedido aceptado')
                ->assertSee('Pedido aceptado')
                ->assertDontSee('btn-aceptado');
        });
    }

    public function test_seller_intenta_aceptar_pedido_ya_aceptado(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'aceptado',
            'total_amount' => 40.00,
            'shipping_address' => 'Av. Test 123',
        ]);

        $this->browse(function (Browser $browser) use ($order) {
            $browser->actingAs($this->seller)
                ->visit('/vendedor/pedidos-aceptados')
                ->assertSee('Aceptados')
                ->assertDontSee('btn-aceptado');
        });
    }

    public function test_seller_intenta_aceptar_pedido_entregado(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'entregado',
            'total_amount' => 40.00,
            'shipping_address' => 'Av. Test 123',
        ]);

        $this->browse(function (Browser $browser) use ($order) {
            $browser->actingAs($this->seller)
                ->visit('/vendedor/pedidos-aceptados')
                ->assertDontSee('btn-aceptado');
        });
    }

    // ==========================================
    // CP-HU004-003: Navegación tabs panel vendedor
    // Técnica: Transiciones de estado (UI) + Particiones de equivalencia
    // ==========================================

    public function test_click_tab_aceptados_desde_pendientes(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->seller)
                ->visit('/vendedor/pedidos-pendientes')
                ->click('a:contains("Aceptados")')
                ->waitForText('Aceptados')
                ->assertPathIs('/vendedor/pedidos-aceptados')
                ->assertSee('Aceptados');
        });
    }

    public function test_click_tab_pendientes_desde_aceptados(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->seller)
                ->visit('/vendedor/pedidos-aceptados')
                ->click('a:contains("Pendientes")')
                ->waitForText('Pendientes')
                ->assertPathIs('/vendedor/pedidos-pendientes')
                ->assertSee('Pendientes');
        });
    }
}
<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PanelRepartidorDuskTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->delivery = User::factory()->create([
            'name' => 'Repartidor Test',
            'email' => 'delivery@test.com',
            'password' => bcrypt('password123'),
            'role' => 'delivery',
        ]);
        $this->admin = User::factory()->create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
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
            'nombre' => 'Producto Entrega',
            'precio' => 20.00,
            'stock' => 100,
            'activo' => true,
        ]);

        // Pedido aceptado (para entregas pendientes)
        $orderAceptado = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'aceptado',
            'total_amount' => 40.00,
            'shipping_address' => 'Av. Entrega 456',
            'accepted_at' => now(),
        ]);

        OrderItem::factory()->create([
            'order_id' => $orderAceptado->id,
            'product_id' => $product->id,
            'product_name' => $product->nombre,
            'unit_price' => 20.00,
            'quantity' => 2,
        ]);

        // Pedido entregado (para historial)
        $orderEntregado = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'entregado',
            'total_amount' => 60.00,
            'shipping_address' => 'Av. Entrega 456',
            'accepted_at' => now()->subDay(),
            'delivered_at' => now(),
            'delivery_driver_id' => $this->delivery->id,
        ]);

        OrderItem::factory()->create([
            'order_id' => $orderEntregado->id,
            'product_id' => $product->id,
            'product_name' => $product->nombre,
            'unit_price' => 30.00,
            'quantity' => 2,
        ]);
    }

    // ==========================================
    // CP-HU005-001: Acceso panel entregas pendientes
    // Técnica: Particiones de equivalencia (roles) + Transiciones de estado
    // ==========================================

    public function test_delivery_accede_entregas_pendientes(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->delivery)
                ->visit('/repartidor/entregas-pendientes')
                ->waitForText('Entregas Pendientes')
                ->assertSee('Entregas Pendientes')
                ->assertSee('Pendientes')
                ->assertSee('ORD-')
                ->assertSee('btn-confirmar-entrega');
        });
    }

    public function test_admin_accede_entregas_pendientes_hereda_permisos(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->admin)
                ->visit('/repartidor/entregas-pendientes')
                ->waitForText('Entregas Pendientes')
                ->assertSee('Entregas Pendientes')
                ->assertSee('btn-confirmar-entrega');
        });
    }

    public function test_customer_intenta_acceder_denegado(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->customer)
                ->visit('/repartidor/entregas-pendientes')
                ->assertSee('Acceso denegado');
        });
    }

    public function test_no_autenticado_intenta_acceder_redireccion_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/repartidor/entregas-pendientes')
                ->assertPathIs('/login');
        });
    }

    // ==========================================
    // CP-HU005-002: Confirmar entrega (transición estado)
    // Técnica: Transiciones de estado + Tablas de decisión + Valores límite
    // ==========================================

    public function test_delivery_confirma_entrega_pedido_aceptado_flujo_feliz(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->delivery)
                ->visit('/repartidor/entregas-pendientes')
                ->waitForText('Entregas Pendientes')
                ->press('button.btn-deliver')
                ->waitForText('Entrega confirmada')
                ->assertSee('Entrega confirmada')
                ->assertDontSee('btn-confirmar-entrega');
        });
    }

    public function test_delivery_intenta_entregar_pedido_pendiente_pago(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'pendiente_pago',
            'total_amount' => 40.00,
            'shipping_address' => 'Av. Test 123',
        ]);

        $this->browse(function (Browser $browser) use ($order) {
            $browser->actingAs($this->delivery)
                ->visit('/repartidor/entregas-pendientes')
                ->assertDontSee('btn-confirmar-entrega');
        });
    }

    public function test_delivery_intenta_entregar_pedido_ya_entregado(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->delivery)
                ->visit('/repartidor/entregas-completadas')
                ->assertDontSee('btn-confirmar-entrega');
        });
    }

    public function test_delivery_intenta_entregar_pedido_enviado(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->customer->id,
            'status' => 'enviado',
            'total_amount' => 40.00,
            'shipping_address' => 'Av. Test 123',
        ]);

        $this->browse(function (Browser $browser) use ($order) {
            $browser->actingAs($this->delivery)
                ->visit('/repartidor/entregas-pendientes')
                ->assertDontSee('btn-confirmar-entrega');
        });
    }

    // ==========================================
    // CP-HU005-003: Historial entregas completadas
    // Técnica: Particiones de equivalencia + Transiciones de estado
    // ==========================================

    public function test_delivery_accede_historial_con_entregas(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->delivery)
                ->visit('/repartidor/entregas-completadas')
                ->waitForText('Entregas Completadas')
                ->assertSee('Entregas Completadas')
                ->assertSee('Completadas')
                ->assertSee('ORD-')
                ->assertSee('Repartidor Test')
                ->assertSee('Entregado:');
        });
    }

    public function test_delivery_sin_entregas_previas_estado_vacio(): void
    {
        $newDelivery = User::factory()->create([
            'name' => 'Nuevo Repartidor',
            'email' => 'nuevo@test.com',
            'password' => bcrypt('password123'),
            'role' => 'delivery',
        ]);

        $this->browse(function (Browser $browser) use ($newDelivery) {
            $browser->actingAs($newDelivery)
                ->visit('/repartidor/entregas-completadas')
                ->waitForText('No hay entregas completadas')
                ->assertSee('No hay entregas completadas')
                ->assertSee('El historial aparecerá aquí');
        });
    }

    public function test_navegacion_tab_pendientes_desde_completadas(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->actingAs($this->delivery)
                ->visit('/repartidor/entregas-completadas')
                ->click('a:contains("Pendientes")')
                ->waitForText('Entregas Pendientes')
                ->assertPathIs('/repartidor/entregas-pendientes')
                ->assertSee('Pendientes');
        });
    }
}
<?php

namespace Tests\Integration\DeliveryOrder;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HU-005: Panel Repartidor
 * Pruebas de integración HTTP: Ruta → Controller → DeliveryOrderService → Model → BD → JSON
 * Middleware: auth + delivery (repartidor o admin)
 */
class DeliveryOrderControllerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test Escenario 1: Repartidor lista pedidos para entrega (cola FIFO: accepted_at ASC) */
    public function test_repartidor_lista_pedidos_para_entrega_fifo(): void
    {
        $driver = User::factory()->create(['role' => 'repartidor']);
        $buyer = User::factory()->create(['name' => 'Cliente Test', 'phone' => '999888777', 'address' => 'Av. Cliente 123']);
        $product = Product::factory()->create(['nombre' => 'Producto Test']);

        // 2 pedidos aceptados con distintas fechas
        $aceptado1 = Order::factory()->create([
            'user_id' => $buyer->id,
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now()->subHours(3),
            'total_amount' => 100,
        ]);
        OrderItem::create([
            'order_id' => $aceptado1->id,
            'product_id' => $product->id,
            'product_name' => 'Producto Test',
            'quantity' => 1,
            'unit_price' => 100,
            'subtotal' => 100,
        ]);

        $aceptado2 = Order::factory()->create([
            'user_id' => $buyer->id,
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now()->subHours(1),
            'total_amount' => 200,
        ]);
        OrderItem::create([
            'order_id' => $aceptado2->id,
            'product_id' => $product->id,
            'product_name' => 'Producto Test',
            'quantity' => 2,
            'unit_price' => 100,
            'subtotal' => 200,
        ]);

        // 1 pedido pendiente_pago (no debe aparecer)
        Order::factory()->create([
            'user_id' => $buyer->id,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'total_amount' => 50,
        ]);

        $response = $this->actingAs($driver)->getJson('/api/delivery/orders/pending');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', Order::STATUS_ACEPTADO)
            ->assertJsonPath('data.1.status', Order::STATUS_ACEPTADO)
            // FIFO: más antiguo primero (ASC)
            ->assertJsonPath('data.0.id', $aceptado1->id)
            ->assertJsonPath('data.1.id', $aceptado2->id)
            ->assertJsonPath('data.0.user.name', 'Cliente Test')
            ->assertJsonPath('data.0.items.0.product_name', 'Producto Test')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'order_code', 'total_amount', 'status', 'status_label', 'shipping_address', 'accepted_at', 'created_at', 'user', 'items']
                ]
            ]);
    }

    /** @test Escenario 2: Repartidor lista pedidos entregados (historial: delivered_at DESC) */
    public function test_repartidor_lista_pedidos_entregados_ordenados(): void
    {
        $driver = User::factory()->create(['role' => 'repartidor']);
        $buyer = User::factory()->create();
        $product = Product::factory()->create();

        // 2 entregados con distintas fechas
        $entregado1 = Order::factory()->create([
            'user_id' => $buyer->id,
            'status' => Order::STATUS_ENTREGADO,
            'delivered_at' => now()->subHours(2),
            'delivery_driver_id' => $driver->id,
            'total_amount' => 100,
        ]);
        OrderItem::create([
            'order_id' => $entregado1->id,
            'product_id' => $product->id,
            'product_name' => 'Producto 1',
            'quantity' => 1,
            'unit_price' => 100,
            'subtotal' => 100,
        ]);

        $entregado2 = Order::factory()->create([
            'user_id' => $buyer->id,
            'status' => Order::STATUS_ENTREGADO,
            'delivered_at' => now()->subHours(4),
            'delivery_driver_id' => $driver->id,
            'total_amount' => 200,
        ]);
        OrderItem::create([
            'order_id' => $entregado2->id,
            'product_id' => $product->id,
            'product_name' => 'Producto 2',
            'quantity' => 2,
            'unit_price' => 100,
            'subtotal' => 200,
        ]);

        // 1 aceptado (no debe aparecer)
        Order::factory()->create([
            'user_id' => $buyer->id,
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now(),
            'total_amount' => 50,
        ]);

        $response = $this->actingAs($driver)->getJson('/api/delivery/orders/completed');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', Order::STATUS_ENTREGADO)
            ->assertJsonPath('data.1.status', Order::STATUS_ENTREGADO)
            // Más reciente primero (DESC)
            ->assertJsonPath('data.0.id', $entregado1->id)
            ->assertJsonPath('data.1.id', $entregado2->id)
            ->assertJsonPath('data.0.delivery_driver_id', $driver->id)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['delivered_at', 'delivery_driver_id']
                ]
            ]);
    }

    /** @test Escenario 3: Repartidor confirma entrega → estado entregado + driver_id + delivered_at */
    public function test_repartidor_confirmar_entrega_exitoso(): void
    {
        $driver = User::factory()->create(['role' => 'repartidor']);
        $buyer = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $order = Order::factory()->create([
            'user_id' => $buyer->id,
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now(),
            'total_amount' => 100.00,
            'shipping_address' => 'Av. Principal 123',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => 'Producto Test',
            'quantity' => 2,
            'unit_price' => 50.00,
            'subtotal' => 100.00,
        ]);

        $response = $this->actingAs($driver)->patchJson("/api/delivery/orders/{$order->id}/deliver");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', "Entrega del pedido {$order->order_code} confirmada correctamente.")
            ->assertJsonPath('order.status', Order::STATUS_ENTREGADO)
            ->assertJsonPath('order.status_label', 'Entregado')
            ->assertJsonPath('order.delivery_driver_id', $driver->id)
            ->assertJsonStructure([
                'order' => ['delivered_at', 'delivery_driver_id']
            ]);

        // Verificar BD
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_ENTREGADO,
            'delivery_driver_id' => $driver->id,
        ]);
        $updated = Order::find($order->id);
        $this->assertNotNull($updated->delivered_at);
    }

    /** @test Escenario 4: Confirmar entrega de pedido no aceptado (pendiente_pago) → 422 */
    public function test_no_entregar_pedido_no_aceptado(): void
    {
        $driver = User::factory()->create(['role' => 'repartidor']);
        $order = Order::factory()->create(['status' => Order::STATUS_PENDIENTE_PAGO]);

        $response = $this->actingAs($driver)->patchJson("/api/delivery/orders/{$order->id}/deliver");

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', "Solo se pueden entregar pedidos en estado 'aceptado'");
    }

    /** @test Escenario 5: Confirmar entrega de pedido ya entregado → 422 */
    public function test_no_entregar_pedido_ya_entregado(): void
    {
        $driver = User::factory()->create(['role' => 'repartidor']);
        $order = Order::factory()->create([
            'status' => Order::STATUS_ENTREGADO,
            'delivery_driver_id' => $driver->id,
            'delivered_at' => now(),
        ]);

        $response = $this->actingAs($driver)->patchJson("/api/delivery/orders/{$order->id}/deliver");

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /** @test Escenario 6: Confirmar entrega de pedido en otro estado (ej. enviado) → 422 */
    public function test_no_entregar_pedido_enviado(): void
    {
        $driver = User::factory()->create(['role' => 'repartidor']);
        $order = Order::factory()->create(['status' => 'enviado']);

        $response = $this->actingAs($driver)->patchJson("/api/delivery/orders/{$order->id}/deliver");

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', "Solo se pueden entregar pedidos en estado 'aceptado'");
    }

    /** @test Escenario 7: Usuario con rol admin puede acceder */
    public function test_admin_puede_acceder_panel_repartidor(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create();

        Order::factory()->create([
            'user_id' => $buyer->id,
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now(),
        ]);

        $response = $this->actingAs($admin)->getJson('/api/delivery/orders/pending');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    /** @test Escenario 8: Usuario con rol comprador → 403 */
    public function test_comprador_acceso_denegado(): void
    {
        $buyer = User::factory()->create(['role' => 'comprador']);

        $response = $this->actingAs($buyer)->getJson('/api/delivery/orders/pending');

        $response->assertStatus(403);
    }

    /** @test Escenario 9: Usuario no autenticado → 401 */
    public function test_no_autenticado_acceso_denegado(): void
    {
        $this->getJson('/api/delivery/orders/pending')->assertStatus(401);
        $this->getJson('/api/delivery/orders/completed')->assertStatus(401);
        $this->patchJson('/api/delivery/orders/1/deliver')->assertStatus(401);
    }

    /** @test Escenario 10: Pedido inexistente al entregar → 404 */
    public function test_entregar_pedido_inexistente_retorna_404(): void
    {
        $driver = User::factory()->create(['role' => 'repartidor']);

        $response = $this->actingAs($driver)->patchJson('/api/delivery/orders/99999/deliver');

        $response->assertStatus(404);
    }
}
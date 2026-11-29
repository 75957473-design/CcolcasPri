<?php

namespace Tests\Integration\SellerOrder;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * HU-004: Panel Vendedor
 * Pruebas de integración HTTP: Ruta → Controller → SellerOrderService → Model → BD → JSON
 * Middleware: auth + seller
 */
class SellerOrderControllerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test Escenario 1: Vendedor lista pedidos pendientes */
    public function test_vendedor_lista_pedidos_pendientes(): void
    {
        $seller = User::factory()->create(['role' => 'vendedor', 'is_seller' => true, 'password' => Hash::make('pass')]);
        $buyer = User::factory()->create(['name' => 'Comprador Test', 'email' => 'buyer@test.com', 'phone' => '999888777']);
        $product = Product::factory()->create(['nombre' => 'Detergente', 'precio' => 15.00]);

        // 2 pedidos pendientes
        $pend1 = Order::create([
            'order_code' => 'ORD-PEND-001',
            'user_id' => $buyer->id,
            'total_amount' => 15.00,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'shipping_address' => 'Av. Test 123',
        ]);
        OrderItem::create([
            'order_id' => $pend1->id,
            'product_id' => $product->id,
            'product_name' => 'Detergente',
            'unit_price' => 15.00,
            'quantity' => 1,
            'subtotal' => 15.00,
        ]);

        $pend2 = Order::create([
            'order_code' => 'ORD-PEND-002',
            'user_id' => $buyer->id,
            'total_amount' => 25.00,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'shipping_address' => 'Av. Test 456',
        ]);
        OrderItem::create([
            'order_id' => $pend2->id,
            'product_id' => $product->id,
            'product_name' => 'Detergente',
            'unit_price' => 25.00,
            'quantity' => 1,
            'subtotal' => 25.00,
        ]);

        // 1 pedido aceptado (no debe aparecer)
        $aceptado = Order::create([
            'order_code' => 'ORD-ACEPT-001',
            'user_id' => $buyer->id,
            'total_amount' => 35.00,
            'status' => Order::STATUS_ACEPTADO,
            'shipping_address' => 'Av. Test 789',
            'accepted_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $aceptado->id,
            'product_id' => $product->id,
            'product_name' => 'Detergente',
            'unit_price' => 35.00,
            'quantity' => 1,
            'subtotal' => 35.00,
        ]);

        $response = $this->actingAs($seller)->getJson('/api/seller/orders/pending');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', Order::STATUS_PENDIENTE_PAGO)
            ->assertJsonPath('data.1.status', Order::STATUS_PENDIENTE_PAGO)
            ->assertJsonPath('data.0.user.name', 'Comprador Test')
            ->assertJsonPath('data.0.items.0.product_name', 'Detergente')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'order_code', 'total_amount', 'status', 'status_label', 'shipping_address', 'created_at', 'user', 'items']
                ]
            ]);
    }

    /** @test Escenario 2: Vendedor lista pedidos aceptados ordenados por accepted_at DESC */
    public function test_vendedor_lista_pedidos_aceptados_ordenados(): void
    {
        $seller = User::factory()->create(['role' => 'vendedor', 'is_seller' => true]);
        $buyer = User::factory()->create();
        $product = Product::factory()->create();

        // 1 pendiente (no debe aparecer)
        Order::factory()->create(['user_id' => $buyer->id, 'status' => Order::STATUS_PENDIENTE_PAGO]);

        // 2 aceptados con distintas fechas
        $aceptado1 = Order::factory()->create([
            'user_id' => $buyer->id,
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now()->subHours(3),
        ]);
        OrderItem::factory()->create(['order_id' => $aceptado1->id]);

        $aceptado2 = Order::factory()->create([
            'user_id' => $buyer->id,
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now()->subHours(1),
        ]);
        OrderItem::factory()->create(['order_id' => $aceptado2->id]);

        $response = $this->actingAs($seller)->getJson('/api/seller/orders/accepted');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', Order::STATUS_ACEPTADO)
            ->assertJsonPath('data.1.status', Order::STATUS_ACEPTADO)
            // Más reciente primero (DESC)
            ->assertJsonPath('data.0.id', $aceptado2->id)
            ->assertJsonPath('data.1.id', $aceptado1->id)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['accepted_at']
                ]
            ]);
    }

    /** @test Escenario 3: Vendedor acepta pedido pendiente → estado aceptado + accepted_at */
    public function test_vendedor_aceptar_pedido_pendiente(): void
    {
        $seller = User::factory()->create(['role' => 'vendedor', 'is_seller' => true]);
        $buyer = User::factory()->create();
        $product = Product::factory()->create(['stock' => 50]);

        $order = Order::create([
            'order_code' => 'ORD-TEST-001',
            'user_id' => $buyer->id,
            'total_amount' => 15.00,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'shipping_address' => 'Av. Test 123',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => 'Detergente',
            'unit_price' => 15.00,
            'quantity' => 1,
            'subtotal' => 15.00,
        ]);

        $response = $this->actingAs($seller)->patchJson("/api/seller/orders/{$order->id}/accept");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', "Pedido {$order->order_code} aceptado correctamente.")
            ->assertJsonPath('order.status', Order::STATUS_ACEPTADO)
            ->assertJsonPath('order.status_label', 'Aceptado')
            ->assertJsonStructure([
                'order' => ['accepted_at']
            ]);

        // Verificar BD
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_ACEPTADO,
        ]);
        $updated = Order::find($order->id);
        $this->assertNotNull($updated->accepted_at);
    }

    /** @test Escenario 4: Vendedor intenta aceptar pedido ya aceptado → 422 */
    public function test_vendedor_no_puede_aceptar_pedido_ya_aceptado(): void
    {
        $seller = User::factory()->create(['role' => 'vendedor', 'is_seller' => true]);
        $order = Order::factory()->create([
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now(),
        ]);

        $response = $this->actingAs($seller)->patchJson("/api/seller/orders/{$order->id}/accept");

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', "Solo se pueden aceptar pedidos en estado 'pendiente_pago'");
    }

    /** @test Escenario 5: Vendedor intenta aceptar pedido en otro estado (ej. entregado) → 422 */
    public function test_vendedor_no_puede_aceptar_pedido_entregado(): void
    {
        $seller = User::factory()->create(['role' => 'vendedor', 'is_seller' => true]);
        $order = Order::factory()->create(['status' => Order::STATUS_ENTREGADO]);

        $response = $this->actingAs($seller)->patchJson("/api/seller/orders/{$order->id}/accept");

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', "Solo se pueden aceptar pedidos en estado 'pendiente_pago'");
    }

    /** @test Escenario 6: Usuario sin rol vendedor → 403 */
    public function test_usuario_sin_rol_vendedor_acceso_denegado(): void
    {
        $buyer = User::factory()->create(['role' => 'comprador']);
        $order = Order::factory()->create(['status' => Order::STATUS_PENDIENTE_PAGO]);

        $response = $this->actingAs($buyer)->getJson('/api/seller/orders/pending');

        $response->assertStatus(403);
    }

    /** @test Escenario 7: Usuario no autenticado → 401 */
    public function test_usuario_no_autenticado_acceso_denegado(): void
    {
        $this->getJson('/api/seller/orders/pending')->assertStatus(401);
        $this->getJson('/api/seller/orders/accepted')->assertStatus(401);
        $this->patchJson('/api/seller/orders/1/accept')->assertStatus(401);
    }

    /** @test Escenario 8: Pedido inexistente al aceptar → 404 (model binding) */
    public function test_aceptar_pedido_inexistente_retorna_404(): void
    {
        $seller = User::factory()->create(['role' => 'vendedor', 'is_seller' => true]);

        $response = $this->actingAs($seller)->patchJson('/api/seller/orders/99999/accept');

        $response->assertStatus(404);
    }
}
<?php

namespace Tests\Integration\CartOrder;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * HU-003: Pedido Pre-Pago
 * Pruebas de integración HTTP: Ruta → Controller → OrderService → Model → BD → JSON
 */
class OrderControllerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test Escenario 1: Crear pedido pre-pago con carrito válido → 201 */
    public function test_crear_pedido_pre_pago_exitoso(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Test 123',
        ]);
        $p1 = Product::factory()->create(['nombre' => 'Detergente', 'precio' => 15.00, 'precio_oferta' => null, 'stock' => 10]);
        $p2 = Product::factory()->create(['nombre' => 'Desinfectante', 'precio' => 8.50, 'precio_oferta' => null, 'stock' => 5]);

        // Llenar carrito
        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $p1->id, 'quantity' => 2]);
        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $p2->id, 'quantity' => 1]);

        // Crear pedido
        $response = $this->actingAs($user)->postJson('/api/orders', [
            'notes' => 'Entregar en puerta principal',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Pedido registrado correctamente. Estado: Pendiente de pago.')
            ->assertJsonPath('order.status', 'pendiente_pago')
            ->assertJsonPath('order.total_amount', '38.50')
            ->assertJsonPath('order.shipping_address', 'Av. Test 123')
            ->assertJsonStructure([
                'order' => ['id', 'order_code', 'total_amount', 'status', 'shipping_address', 'created_at'],
                'items' => [
                    '*' => ['product_name', 'unit_price', 'quantity', 'subtotal']
                ],
                'total'
            ])
            ->assertJsonCount(2, 'items');

        // Verificar BD: orden creada
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'status' => 'pendiente_pago',
            'total_amount' => 38.50,
            'shipping_address' => 'Av. Test 123',
        ]);

        // Verificar BD: items copiados
        $this->assertDatabaseCount('order_items', 2);
        $order = Order::where('user_id', $user->id)->first();
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_name' => 'Detergente',
            'unit_price' => 15,
            'quantity' => 2,
            'subtotal' => 30,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_name' => 'Desinfectante',
            'unit_price' => 8.5,
            'quantity' => 1,
            'subtotal' => 8.5,
        ]);

        // Verificar: carrito vaciado
        $this->assertDatabaseCount('cart_items', 0);
    }

    /** @test Escenario 2: Crear pedido con carrito vacío → 422 */
    public function test_crear_pedido_carrito_vacio_rechazado(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Av. Test']);

        $response = $this->actingAs($user)->postJson('/api/orders');

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['cart']);
    }

    /** @test Escenario 3: Crear pedido sin dirección usa dirección por defecto */
    public function test_crear_pedido_sin_direccion_usa_default(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => null]);
        $product = Product::factory()->create(['stock' => 10, 'precio' => 15.00, 'precio_oferta' => null]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id]);

        $response = $this->actingAs($user)->postJson('/api/orders');

        // El service usa 'Dirección no registrada' como fallback
        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.shipping_address', 'Dirección no registrada');
    }

    /** @test Escenario 4: Listar pedidos del usuario */
    public function test_listar_pedidos_usuario(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        // Crear 3 órdenes para el usuario usando la relación
        $order1 = $user->orders()->create([
            'order_code' => 'ORD-TEST-001',
            'total_amount' => 100,
            'status' => 'pendiente_pago',
            'shipping_address' => 'Dirección 1',
        ]);
        $order2 = $user->orders()->create([
            'order_code' => 'ORD-TEST-002',
            'total_amount' => 200,
            'status' => 'aceptado',
            'shipping_address' => 'Dirección 2',
            'accepted_at' => now(),
        ]);
        $order3 = $user->orders()->create([
            'order_code' => 'ORD-TEST-003',
            'total_amount' => 300,
            'status' => 'entregado',
            'shipping_address' => 'Dirección 3',
            'delivered_at' => now(),
        ]);

        // 1 orden para otro usuario (no debe aparecer)
        $otherUser->orders()->create([
            'order_code' => 'ORD-TEST-OTHER',
            'total_amount' => 50,
            'status' => 'pendiente_pago',
            'shipping_address' => 'Dirección Other',
        ]);

        $response = $this->actingAs($user)->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'order_code', 'total_amount', 'status', 'status_label', 'shipping_address', 'created_at', 'items_count']
                ]
            ]);

        // Verificar que nuestros 3 pedidos están en la respuesta (pueden haber más de otros tests)
        $data = $response->json('data');
        $ourOrderIds = [$order1->id, $order2->id, $order3->id];
        
        $found = [];
        foreach ($data as $o) {
            if (in_array($o['id'], $ourOrderIds)) {
                $found[] = $o;
            }
        }
        
        $this->assertCount(3, $found, 'Debe encontrar nuestros 3 pedidos creados');
        
        // Verificar que todos nuestros pedidos están presentes (sin depender del orden exacto)
        $foundIds = array_column($found, 'id');
        $this->assertContains($order1->id, $foundIds);
        $this->assertContains($order2->id, $foundIds);
        $this->assertContains($order3->id, $foundIds);
    }

    /** @test Escenario 5: Detalle de pedido propio */
    public function test_detalle_pedido_propio(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['nombre' => 'Test', 'precio' => 50.00, 'precio_oferta' => null]);

        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => 'pendiente_pago',
            'total_amount' => 100,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => 'Test',
            'unit_price' => 50,
            'quantity' => 2,
            'subtotal' => 100,
        ]);

        $response = $this->actingAs($user)->getJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.id', $order->id)
            ->assertJsonPath('order.order_code', $order->order_code)
            ->assertJsonPath('order.total_amount', '100.00')
            ->assertJsonPath('order.status', 'pendiente_pago')
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.product_name', 'Test')
            ->assertJsonPath('items.0.quantity', 2)
            ->assertJsonPath('items.0.unit_price', '50.00')
            ->assertJsonPath('items.0.subtotal', '100.00');
    }

    /** @test Escenario 6: Detalle de pedido ajeno → 404 */
    public function test_detalle_pedido_ajeno_retorna_404(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = Product::factory()->create();

        $order = Order::factory()->create(['user_id' => $otherUser->id, 'status' => 'pendiente_pago']);

        $response = $this->actingAs($user)->getJson("/api/orders/{$order->id}");

        $response->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Pedido no encontrado');
    }

    /** @test Escenario 7: Resumen de pedido */
    public function test_resumen_pedido(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'pendiente_pago', 'total_amount' => 100]);

        $response = $this->actingAs($user)->getJson("/api/orders/{$order->id}/summary");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['order', 'items', 'total', 'canBePaid']]);
    }

    /** @test Escenario 8: Pedido pagado no puede pagarse */
    public function test_pedido_pagado_no_puede_pagarse(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'pagado']);

        $response = $this->actingAs($user)->getJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonPath('can_be_paid', false);
    }

    /** @test Escenario 9: Requiere autenticación → 401 */
    public function test_requiere_autenticacion(): void
    {
        $this->postJson('/api/orders')->assertStatus(401);
        $this->getJson('/api/orders')->assertStatus(401);
        $this->getJson('/api/orders/1')->assertStatus(401);
        $this->getJson('/api/orders/1/summary')->assertStatus(401);
    }
}
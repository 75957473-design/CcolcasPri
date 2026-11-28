<?php

namespace Tests\Unit\DeliveryOrder;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\DeliveryOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryOrderServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DeliveryOrderService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DeliveryOrderService();
    }

    /** @test */
    public function confirmarEntrega_cambia_estado_a_entregado_y_registra_driver_y_fecha(): void
    {
        // Given: Orden en estado 'aceptado' y repartidor
        $driver = User::factory()->create(['role' => 'repartidor', 'is_seller' => false]);
        $cliente = User::factory()->create(['role' => 'comprador']);
        $product = Product::factory()->create(['stock' => 10]);

        $order = Order::factory()->create([
            'user_id' => $cliente->id,
            'status' => Order::STATUS_ACEPTADO,
            'total_amount' => 100.00,
            'shipping_address' => 'Av. Principal 123',
            'accepted_at' => now(),
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => 'Producto Test',
            'quantity' => 2,
            'unit_price' => 50.00,
            'subtotal' => 100.00,
        ]);

        // When: Confirmar entrega
        $result = $this->service->confirmarEntrega($order->id, $driver->id);

        // Then: Estado 'entregado', delivery_driver_id, delivered_at
        $this->assertEquals(Order::STATUS_ENTREGADO, $result->status);
        $this->assertEquals($driver->id, $result->delivery_driver_id);
        $this->assertNotNull($result->delivered_at);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_ENTREGADO,
            'delivery_driver_id' => $driver->id,
        ]);
    }

    /** @test */
    public function confirmarEntrega_lanza_excepcion_si_estado_no_es_aceptado(): void
    {
        // Given: Orden en estado 'pendiente_pago' (no aceptada por vendedor)
        $driver = User::factory()->create(['role' => 'repartidor']);
        $cliente = User::factory()->create();

        $order = Order::factory()->create([
            'user_id' => $cliente->id,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'total_amount' => 50.00,
        ]);

        // When / Then: Lanza excepción
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Solo se pueden entregar pedidos en estado 'aceptado'");

        $this->service->confirmarEntrega($order->id, $driver->id);
    }

    /** @test */
    public function confirmarEntrega_lanza_excepcion_si_ya_esta_entregado(): void
    {
        // Given: Orden ya en estado 'entregado'
        $driver = User::factory()->create(['role' => 'repartidor']);
        $cliente = User::factory()->create();

        $order = Order::factory()->create([
            'user_id' => $cliente->id,
            'status' => Order::STATUS_ENTREGADO,
            'total_amount' => 50.00,
            'delivery_driver_id' => $driver->id,
            'delivered_at' => now(),
        ]);

        // When / Then: Lanza excepción
        $this->expectException(\InvalidArgumentException::class);

        $this->service->confirmarEntrega($order->id, $driver->id);
    }

    /** @test */
    public function obtenerPedidosParaEntrega_filtra_solo_aceptados_y_ordena_por_accepted_at(): void
    {
        // Given: 3 órdenes - 2 'aceptado', 1 'pendiente_pago'
        $cliente = User::factory()->create();

        $aceptado1 = Order::factory()->create([
            'user_id' => $cliente->id,
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now()->subHours(3),
            'total_amount' => 100,
        ]);
        $aceptado1->items()->create([
            'product_id' => Product::factory()->create()->id,
            'product_name' => 'Producto 1',
            'quantity' => 1,
            'unit_price' => 100,
            'subtotal' => 100,
        ]);

        $aceptado2 = Order::factory()->create([
            'user_id' => $cliente->id,
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now()->subHours(1),
            'total_amount' => 200,
        ]);
        $aceptado2->items()->create([
            'product_id' => Product::factory()->create()->id,
            'product_name' => 'Producto 2',
            'quantity' => 2,
            'unit_price' => 100,
            'subtotal' => 200,
        ]);

        Order::factory()->create([
            'user_id' => $cliente->id,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'total_amount' => 50,
        ]);

        // When
        $result = $this->service->obtenerPedidosParaEntrega();

        // Then: Solo los 2 aceptados, ordenados por accepted_at ASC (más antiguo primero)
        $this->assertCount(2, $result);
        $this->assertEquals($aceptado1->id, $result->first()->id);
        $this->assertEquals($aceptado2->id, $result->last()->id);
    }

    /** @test */
    public function obtenerPedidosEntregados_filtra_solo_entregados_y_ordena_por_delivered_at_desc(): void
    {
        // Given: 2 entregados, 1 aceptado
        $cliente = User::factory()->create();
        $driver = User::factory()->create(['role' => 'repartidor']);

        $entregado1 = Order::factory()->create([
            'user_id' => $cliente->id,
            'status' => Order::STATUS_ENTREGADO,
            'delivered_at' => now()->subHours(2),
            'delivery_driver_id' => $driver->id,
            'total_amount' => 100,
        ]);
        $entregado1->items()->create([
            'product_id' => Product::factory()->create()->id,
            'product_name' => 'Producto 1',
            'quantity' => 1,
            'unit_price' => 100,
            'subtotal' => 100,
        ]);

        $entregado2 = Order::factory()->create([
            'user_id' => $cliente->id,
            'status' => Order::STATUS_ENTREGADO,
            'delivered_at' => now()->subHours(4),
            'delivery_driver_id' => $driver->id,
            'total_amount' => 200,
        ]);
        $entregado2->items()->create([
            'product_id' => Product::factory()->create()->id,
            'product_name' => 'Producto 2',
            'quantity' => 2,
            'unit_price' => 100,
            'subtotal' => 200,
        ]);

        Order::factory()->create([
            'user_id' => $cliente->id,
            'status' => Order::STATUS_ACEPTADO,
            'accepted_at' => now(),
            'total_amount' => 50,
        ]);

        // When
        $result = $this->service->obtenerPedidosEntregados();

        // Then: Solo los 2 entregados, ordenados por delivered_at DESC (más reciente primero)
        $this->assertCount(2, $result);
        $this->assertEquals($entregado1->id, $result->first()->id);
        $this->assertEquals($entregado2->id, $result->last()->id);
    }
}
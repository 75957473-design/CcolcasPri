<?php

namespace Tests\Unit\SellerOrder;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\SellerOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SellerOrderServiceTest extends TestCase
{
    use RefreshDatabase;

    protected SellerOrderService $sellerOrderService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sellerOrderService = app(SellerOrderService::class);
    }

    /** @test */
    public function cp_hu004_001_aceptar_pedido_cambia_estado_y_registra_accepted_at()
    {
        // Given: Orden en MySQL con status = 'pendiente_pago'
        $seller = User::factory()->create([
            'password' => Hash::make('password'),
            'is_seller' => true,
            'role' => 'vendedor',
        ]);

        $buyer = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Test 123',
        ]);

        $product = Product::factory()->create([
            'nombre' => 'Detergente',
            'precio' => 15.00,
            'stock' => 50,
            'activo' => true,
            'precio_oferta' => null,
        ]);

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

        // When: Se invoca SellerOrderService::aceptarPedido
        $acceptedOrder = $this->sellerOrderService->aceptarPedido($order->id);

        // Then: El estado cambia a 'aceptado' y se registra fecha/hora en accepted_at
        $this->assertEquals(Order::STATUS_ACEPTADO, $acceptedOrder->status);
        $this->assertNotNull($acceptedOrder->accepted_at);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_ACEPTADO,
        ]);
    }

    /** @test */
    public function cp_hu004_002_aceptar_pedido_ya_aceptado_lanza_excepcion()
    {
        $buyer = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Test 123',
        ]);

        $order = Order::create([
            'order_code' => 'ORD-TEST-002',
            'user_id' => $buyer->id,
            'total_amount' => 15.00,
            'status' => Order::STATUS_ACEPTADO,
            'shipping_address' => 'Av. Test 123',
            'accepted_at' => now(),
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Solo se pueden aceptar pedidos en estado 'pendiente_pago'");

        $this->sellerOrderService->aceptarPedido($order->id);
    }

    /** @test */
    public function cp_hu004_003_obtener_pedidos_pendientes_retorna_solo_pendientes()
    {
        $buyer = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Test 123',
        ]);

        Order::create([
            'order_code' => 'ORD-PEND-001',
            'user_id' => $buyer->id,
            'total_amount' => 15.00,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'shipping_address' => 'Av. Test 123',
        ]);

        Order::create([
            'order_code' => 'ORD-PEND-002',
            'user_id' => $buyer->id,
            'total_amount' => 25.00,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'shipping_address' => 'Av. Test 123',
        ]);

        Order::create([
            'order_code' => 'ORD-ACEPT-001',
            'user_id' => $buyer->id,
            'total_amount' => 35.00,
            'status' => Order::STATUS_ACEPTADO,
            'shipping_address' => 'Av. Test 123',
            'accepted_at' => now(),
        ]);

        $pendientes = $this->sellerOrderService->obtenerPedidosPendientes();

        $this->assertCount(2, $pendientes);
        foreach ($pendientes as $pedido) {
            $this->assertEquals(Order::STATUS_PENDIENTE_PAGO, $pedido->status);
            $this->assertNotNull($pedido->user);
            $this->assertNotNull($pedido->items);
        }
    }

    /** @test */
    public function cp_hu004_004_obtener_pedidos_aceptados_retorna_solo_aceptados()
    {
        $buyer = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Test 123',
        ]);

        Order::create([
            'order_code' => 'ORD-PEND-001',
            'user_id' => $buyer->id,
            'total_amount' => 15.00,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'shipping_address' => 'Av. Test 123',
        ]);

        Order::create([
            'order_code' => 'ORD-ACEPT-001',
            'user_id' => $buyer->id,
            'total_amount' => 25.00,
            'status' => Order::STATUS_ACEPTADO,
            'shipping_address' => 'Av. Test 123',
            'accepted_at' => now()->subDay(),
        ]);

        Order::create([
            'order_code' => 'ORD-ACEPT-002',
            'user_id' => $buyer->id,
            'total_amount' => 35.00,
            'status' => Order::STATUS_ACEPTADO,
            'shipping_address' => 'Av. Test 123',
            'accepted_at' => now(),
        ]);

        $aceptados = $this->sellerOrderService->obtenerPedidosAceptados();

        $this->assertCount(2, $aceptados);
        foreach ($aceptados as $pedido) {
            $this->assertEquals(Order::STATUS_ACEPTADO, $pedido->status);
            $this->assertNotNull($pedido->accepted_at);
            $this->assertNotNull($pedido->user);
            $this->assertNotNull($pedido->items);
        }

        // Verificar orden descendente por accepted_at
        $this->assertTrue($aceptados[0]->accepted_at >= $aceptados[1]->accepted_at);
    }
}
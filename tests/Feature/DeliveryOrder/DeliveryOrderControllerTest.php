<?php

namespace Tests\Feature\DeliveryOrder;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryOrderControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $repartidor;
    protected User $cliente;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repartidor = User::factory()->create([
            'role' => 'repartidor',
            'is_seller' => false,
        ]);

        $this->cliente = User::factory()->create(['role' => 'comprador']);

        $this->product = Product::factory()->create(['stock' => 10]);
    }

    /** @test */
    public function repartidor_ve_lista_entregas_pendientes_solo_aceptados(): void
    {
        // Given: 1 aceptado (con datos cliente), 1 pendiente_pago
        $aceptado = Order::factory()->create([
            'user_id' => $this->cliente->id,
            'status' => Order::STATUS_ACEPTADO,
            'total_amount' => 150.00,
            'shipping_address' => 'Av. Los Olivos 123, Lima',
            'accepted_at' => now(),
            'notes' => 'Puerta azul',
        ]);

        $aceptado->items()->create([
            'product_id' => $this->product->id,
            'product_name' => 'Producto Test',
            'quantity' => 3,
            'unit_price' => 50.00,
            'subtotal' => 150.00,
        ]);

        Order::factory()->create([
            'user_id' => $this->cliente->id,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'total_amount' => 50.00,
        ]);

        // When: GET /repartidor/entregas-pendientes como repartidor
        $response = $this->actingAs($this->repartidor)
            ->get(route('repartidor.entregas.pendientes'));

        // Then: 200, muestra aceptado con dirección/teléfono, oculta pendiente
        $response->assertStatus(200);
        $response->assertSee($aceptado->order_code);
        $response->assertSee('Av. Los Olivos 123, Lima');
        $response->assertSee($this->cliente->name);
        $response->assertSee($this->product->name);
        $response->assertDontSee(Order::STATUS_PENDIENTE_PAGO);
    }

    /** @test */
    public function repartidor_confirmar_entrega_actualiza_estado_y_redirige(): void
    {
        // Given: Repartidor autenticado y pedido #aceptado
        $order = Order::factory()->create([
            'user_id' => $this->cliente->id,
            'status' => Order::STATUS_ACEPTADO,
            'total_amount' => 200.00,
            'shipping_address' => 'Jr. Las Flores 456',
            'accepted_at' => now(),
        ]);

        $order->items()->create([
            'product_id' => $this->product->id,
            'product_name' => 'Producto Test',
            'quantity' => 2,
            'unit_price' => 100.00,
            'subtotal' => 200.00,
        ]);

        // When: PATCH /repartidor/pedidos/{order}/confirmar-entrega
        $response = $this->actingAs($this->repartidor)
            ->patch(route('repartidor.entregas.confirmar', $order));

        // Then: 302 redirect, BD actualizada a 'entregado' + driver_id + delivered_at
        $response->assertRedirect(route('repartidor.entregas.pendientes'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_ENTREGADO,
            'delivery_driver_id' => $this->repartidor->id,
        ]);

        $updated = Order::find($order->id);
        $this->assertNotNull($updated->delivered_at);
    }

    /** @test */
    public function pedido_entregado_desaparece_de_pendientes_y_aparece_en_completadas(): void
    {
        // Given: 1 aceptado
        $order = Order::factory()->create([
            'user_id' => $this->cliente->id,
            'status' => Order::STATUS_ACEPTADO,
            'total_amount' => 100.00,
            'accepted_at' => now(),
        ]);

        $order->items()->create([
            'product_id' => $this->product->id,
            'product_name' => 'Producto Test',
            'quantity' => 1,
            'unit_price' => 100.00,
            'subtotal' => 100.00,
        ]);

        // When: Confirmar entrega
        $this->actingAs($this->repartidor)
            ->patch(route('repartidor.entregas.confirmar', $order));

        // Then: No está en la lista de pedidos pendientes (la card no existe)
        $pendientes = $this->actingAs($this->repartidor)
            ->get(route('repartidor.entregas.pendientes'));
        // Verificamos que no hay tarjetas de pedidos (lista vacía)
        $pendientes->assertSee('No hay entregas pendientes');

        // Y aparece en completadas
        $completadas = $this->actingAs($this->repartidor)
            ->get(route('repartidor.entregas.completadas'));
        $completadas->assertStatus(200);
        $completadas->assertSee($order->order_code);
        $completadas->assertSee('Entregado');
    }

    /** @test */
    public function repartidor_ve_historial_entregas_completadas(): void
    {
        // Given: 1 entregado, 1 aceptado
        $entregado = Order::factory()->create([
            'user_id' => $this->cliente->id,
            'status' => Order::STATUS_ENTREGADO,
            'total_amount' => 300.00,
            'delivered_at' => now(),
            'delivery_driver_id' => $this->repartidor->id,
        ]);

        $entregado->items()->create([
            'product_id' => $this->product->id,
            'product_name' => 'Producto Test',
            'quantity' => 3,
            'unit_price' => 100.00,
            'subtotal' => 300.00,
        ]);

        Order::factory()->create([
            'user_id' => $this->cliente->id,
            'status' => Order::STATUS_ACEPTADO,
            'total_amount' => 50.00,
            'accepted_at' => now(),
        ]);

        // When: GET /repartidor/entregas-completadas
        $response = $this->actingAs($this->repartidor)
            ->get(route('repartidor.entregas.completadas'));

        // Then: 200, muestra entregado con repartidor, oculta aceptado
        $response->assertStatus(200);
        $response->assertSee($entregado->order_code);
        $response->assertSee('Entregado');
        $response->assertSee($this->repartidor->name);
        $response->assertDontSee(Order::STATUS_ACEPTADO);
    }

    /** @test */
    public function no_permite_confirmar_entrega_si_estado_no_es_aceptado(): void
    {
        // Given: Pedido en pendiente_pago
        $order = Order::factory()->create([
            'user_id' => $this->cliente->id,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'total_amount' => 100.00,
        ]);

        // When: Intentar confirmar entrega
        $response = $this->actingAs($this->repartidor)
            ->patch(route('repartidor.entregas.confirmar', $order));

        // Then: Error 500 (excepción no capturada) o redirect con error
        // En nuestra implementación lanza InvalidArgumentException
        $response->assertStatus(500);
    }
}
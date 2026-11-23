<?php

namespace Tests\Feature\SellerOrder;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SellerOrderControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    /** @test */
    public function cp_hu004_005_vendedor_accede_a_pedidos_pendientes()
    {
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

        $response = $this->actingAs($seller)->get(route('vendedor.pedidos.pendientes'));

        $response->assertStatus(200)
            ->assertViewIs('seller.orders.pending')
            ->assertSee('ORD-TEST-001')
            ->assertSee('Pendiente pago')
            ->assertSee('Detergente')
            ->assertSee('S/ 15.00');
    }

    /** @test */
    public function cp_hu004_006_vendedor_accede_a_pedidos_aceptados()
    {
        $seller = User::factory()->create([
            'password' => Hash::make('password'),
            'is_seller' => true,
            'role' => 'vendedor',
        ]);

        $buyer = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Test 123',
        ]);

        $order = Order::create([
            'order_code' => 'ORD-TEST-002',
            'user_id' => $buyer->id,
            'total_amount' => 25.00,
            'status' => Order::STATUS_ACEPTADO,
            'shipping_address' => 'Av. Test 123',
            'accepted_at' => now(),
        ]);

        $response = $this->actingAs($seller)->get(route('vendedor.pedidos.aceptados'));

        $response->assertStatus(200)
            ->assertViewIs('seller.orders.accepted')
            ->assertSee('ORD-TEST-002')
            ->assertSee('Aceptado');
    }

    /** @test */
    public function cp_hu004_007_aceptar_pedido_cambia_estado_y_redirige()
    {
        $seller = User::factory()->create([
            'password' => Hash::make('password'),
            'is_seller' => true,
            'role' => 'vendedor',
        ]);

        $buyer = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Test 123',
        ]);

        $order = Order::create([
            'order_code' => 'ORD-TEST-003',
            'user_id' => $buyer->id,
            'total_amount' => 15.00,
            'status' => Order::STATUS_PENDIENTE_PAGO,
            'shipping_address' => 'Av. Test 123',
        ]);

        $response = $this->actingAs($seller)
            ->patch(route('vendedor.pedidos.aceptar', $order));

        $response->assertStatus(302)
            ->assertRedirect(route('vendedor.pedidos.pendientes'))
            ->assertSessionHas('success', 'Pedido ORD-TEST-003 aceptado correctamente.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_ACEPTADO,
        ]);
    }

    /** @test */
    public function cp_hu004_008_pedido_aceptado_no_aparece_en_pendientes_si_en_aceptados()
    {
        $seller = User::factory()->create([
            'password' => Hash::make('password'),
            'is_seller' => true,
            'role' => 'vendedor',
        ]);

        $buyer = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Test 123',
        ]);

        $order = Order::create([
            'order_code' => 'ORD-TEST-004',
            'user_id' => $buyer->id,
            'total_amount' => 15.00,
            'status' => Order::STATUS_ACEPTADO,
            'shipping_address' => 'Av. Test 123',
            'accepted_at' => now(),
        ]);

        $responsePendientes = $this->actingAs($seller)->get(route('vendedor.pedidos.pendientes'));
        $responseAceptados = $this->actingAs($seller)->get(route('vendedor.pedidos.aceptados'));

        $responsePendientes->assertStatus(200)
            ->assertDontSee('ORD-TEST-004');

        $responseAceptados->assertStatus(200)
            ->assertSee('ORD-TEST-004');
    }
}
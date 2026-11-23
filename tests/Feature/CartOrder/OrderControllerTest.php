<?php

namespace Tests\Feature\CartOrder;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    /** @test */
    public function cp_hu003_004_crear_pedido_usuario_autenticado_con_items_guarda_en_mysql()
    {
        // Given: Usuario autenticado con ítems en 'cart_items'
        $user = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Principal 123',
        ]);

        $product1 = Product::factory()->create([
            'nombre' => 'Detergente',
            'precio' => 15.00,
            'precio_oferta' => null,
            'stock' => 50,
            'activo' => true,
        ]);

        $product2 = Product::factory()->create([
            'nombre' => 'Desinfectante',
            'precio' => 8.50,
            'precio_oferta' => null,
            'stock' => 30,
            'activo' => true,
        ]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product1->id, 'quantity' => 2]);
        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product2->id, 'quantity' => 1]);

        // When: Petición POST /orders/create (al pulsar botón Comprar)
        $response = $this->actingAs($user)->postJson(route('orders.create'), [
            'notes' => 'Entregar en portería',
        ]);

        // Then: Guarda registros en 'orders' y 'order_items', descuenta stock y vacía 'cart_items'
        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'order' => ['id', 'order_code', 'total_amount', 'status', 'created_at'],
                'redirect',
            ]);

        // Verificar orden creada
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'total_amount' => 38.50,
            'status' => 'pendiente_pago',
            'shipping_address' => 'Av. Principal 123',
            'notes' => 'Entregar en portería',
        ]);

        $order = Order::where('user_id', $user->id)->first();
        $this->assertNotNull($order);
        $this->assertStringStartsWith('ORD-', $order->order_code);

        // Verificar items de la orden
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product1->id,
            'quantity' => 2,
            'unit_price' => 15.00,
            'product_name' => 'Detergente',
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product2->id,
            'quantity' => 1,
            'unit_price' => 8.50,
            'product_name' => 'Desinfectante',
        ]);

        // Verificar stock descontado
        $this->assertEquals(48, $product1->fresh()->stock);
        $this->assertEquals(29, $product2->fresh()->stock);

        // Verificar carrito vaciado
        $this->assertFalse($user->cartItems()->exists());
    }

    /** @test */
    public function cp_hu003_046_crear_pedido_carrito_vacio_retorna_error()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);

        $response = $this->actingAs($user)->postJson(route('orders.create'));

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonValidationErrors(['cart']);
    }

    /** @test */
    public function cp_hu003_047_crear_pedido_sin_autenticacion_retorna_401()
    {
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $response = $this->postJson(route('orders.create'));

        // API route returns 401 for unauthenticated JSON requests
        $response->assertStatus(401);
    }

    /** @test */
    public function cp_hu003_048_ver_resumen_pedido_muestra_detalle()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create(['nombre' => 'Test', 'precio' => 20.00, 'precio_oferta' => null, 'stock' => 100, 'activo' => true]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2]);
        $response = $this->actingAs($user)->postJson(route('orders.create'));
        $orderId = $response->json('order.id');

        $response = $this->actingAs($user)->get(route('orders.summary', $orderId));

        $response->assertStatus(200)
            ->assertViewIs('orders.summary')
            ->assertSee('Pedido Registrado')
            ->assertSee('Pendiente de Pago')
            ->assertSee('Test')
            ->assertSee('20.00')
            ->assertSee('40.00');
    }

    /** @test */
    public function cp_hu003_049_ver_resumen_pedido_ajeno_retorna_404()
    {
        $user1 = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir 1']);
        $user2 = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir 2']);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->actingAs($user1)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $response = $this->actingAs($user1)->postJson(route('orders.create'));
        $orderId = $response->json('order.id');

        $response = $this->actingAs($user2)->get(route('orders.summary', $orderId));

        $response->assertStatus(404);
    }

    /** @test */
    public function cp_hu003_050_listar_pedidos_usuario_muestra_historial()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        // Crear 2 pedidos
        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
            $this->actingAs($user)->postJson(route('orders.create'));
        }

        $response = $this->actingAs($user)->get(route('orders.index'));

        $response->assertStatus(200)
            ->assertViewIs('orders.index')
            ->assertSee('Historial de Pedidos')
            ->assertSee('ORD-', 2); // 2 códigos de orden
    }

    /** @test */
    public function cp_hu003_051_api_ver_pedido_retorna_json()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create(['nombre' => 'API Test', 'precio' => 10.00, 'stock' => 100, 'activo' => true]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 3]);
        $response = $this->actingAs($user)->postJson(route('orders.create'));
        $orderId = $response->json('order.id');

        $response = $this->actingAs($user)->getJson(route('orders.show', $orderId));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'order', 'items', 'total', 'can_be_paid'
            ]);
    }

    /** @test */
    public function cp_hu003_052_crear_pedido_con_producto_sin_stock_retorna_error()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create(['stock' => 1, 'activo' => true, 'precio_oferta' => null]);

        // Agregar 1 item (pasa validación)
        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        // Simular carrera de condiciones: otro proceso compra el último stock
        $product->decreaseStock(1);
        $product->refresh(); // stock = 0

        $response = $this->actingAs($user)->postJson(route('orders.create'));

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonValidationErrors(['stock']);
    }

    /** @test */
    public function cp_hu003_053_crear_pedido_guarda_precio_oferta_como_unit_price()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create([
            'nombre' => 'Oferta',
            'precio' => 100.00,
            'precio_oferta' => 70.00,
            'stock' => 100,
            'activo' => true,
        ]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);
        $response = $this->actingAs($user)->postJson(route('orders.create'));
        $orderId = $response->json('order.id');

        $orderItem = OrderItem::where('order_id', $orderId)->first();

        $this->assertEquals(70.00, $orderItem->unit_price);
        $this->assertEquals('Oferta', $orderItem->product_name);
    }
}
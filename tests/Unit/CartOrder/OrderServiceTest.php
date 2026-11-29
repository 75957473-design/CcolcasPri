<?php

namespace Tests\Unit\CartOrder;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    protected OrderService $orderService;
    protected CartService $cartService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cartService = app(CartService::class);
        $this->orderService = app(OrderService::class);
    }

    /** @test */
    public function cp_hu003_002_registrar_pedido_pre_pago_crea_orden_con_estado_pendiente_pago()
    {
        // Given: Carrito con 2 productos y stock suficiente
        $user = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Test 123',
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

        $this->cartService->agregar($user, $product1->id, 2); // 30.00
        $this->cartService->agregar($user, $product2->id, 1); // 8.50

        // When: Se ejecuta OrderService::registrarPedidoPrePago()
        $order = $this->orderService->registrarPedidoPrePago($user);

        // Then: Crea registro en 'orders' con status = 'pendiente_pago' y total_amount = 38.50
        $this->assertInstanceOf(Order::class, $order);
        $this->assertEquals(Order::STATUS_PENDIENTE_PAGO, $order->status);
        $this->assertEquals(38.50, $order->total_amount);
        $this->assertEquals($user->id, $order->user_id);
        $this->assertStringStartsWith('ORD-', $order->order_code);
        $this->assertEquals('Av. Test 123', $order->shipping_address);
    }

    /** @test */
    public function cp_hu003_025_registrar_pedido_crea_order_items_con_snapshot_precios()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create([
            'nombre' => 'Producto Test',
            'precio' => 20.00,
            'precio_oferta' => 15.00,
            'stock' => 100,
            'activo' => true,
        ]);

        $this->cartService->agregar($user, $product->id, 3);
        $order = $this->orderService->registrarPedidoPrePago($user);

        $order->load('items');
        $item = $order->items->first();

        $this->assertEquals($product->id, $item->product_id);
        $this->assertEquals('Producto Test', $item->product_name); // Snapshot del nombre
        $this->assertEquals(3, $item->quantity);
        $this->assertEquals(15.00, $item->unit_price); // Snapshot del precio (oferta)
        $this->assertEquals(45.00, $item->subtotal);
    }

    /** @test */
    public function cp_hu003_026_registrar_pedido_descuenta_stock_de_productos()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create(['stock' => 50, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 5);
        $originalStock = $product->fresh()->stock;

        $this->orderService->registrarPedidoPrePago($user);

        $product->refresh();
        $this->assertEquals($originalStock - 5, $product->stock);
    }

    /** @test */
    public function cp_hu003_027_registrar_pedido_vacia_carrito_despues_de_crear()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 2);
        $this->assertTrue($user->cartItems()->exists());

        $this->orderService->registrarPedidoPrePago($user);

        $this->assertFalse($user->cartItems()->exists());
    }

    /** @test */
    public function cp_hu003_028_registrar_pedido_carrito_vacio_lanza_excepcion()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->orderService->registrarPedidoPrePago($user);
    }

    /** @test */
    public function cp_hu003_029_registrar_pedido_sin_stock_lanza_excepcion()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create(['stock' => 1, 'activo' => true]);

        // Agregar 1 (pasa validación), pero luego intentamos crear pedido con más de lo que hay
        // Simulamos concurrencia: otro proceso compra el último stock antes de crear el pedido
        $this->cartService->agregar($user, $product->id, 1);
        
        // Reducir stock manualmente para simular carrera de condiciones
        $product->decreaseStock(1);
        $product->refresh(); // stock = 0

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->orderService->registrarPedidoPrePago($user);
    }

    /** @test */
    public function cp_hu003_030_obtener_resumen_retorna_estructura_correcta()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create(['nombre' => 'Test', 'precio' => 10.00, 'precio_oferta' => null, 'stock' => 100, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 2);
        $order = $this->orderService->registrarPedidoPrePago($user);

        $resumen = $this->orderService->obtenerResumen($order);

        $this->assertArrayHasKey('order', $resumen);
        $this->assertArrayHasKey('items', $resumen);
        $this->assertArrayHasKey('total', $resumen);
        $this->assertArrayHasKey('itemCount', $resumen);
        $this->assertArrayHasKey('canBePaid', $resumen);

        $this->assertEquals($order->id, $resumen['order']->id);
        $this->assertEquals(20.00, $resumen['total']);
        $this->assertEquals(2, $resumen['itemCount']);
        $this->assertTrue($resumen['canBePaid']);
    }

    /** @test */
    public function cp_hu003_031_obtener_pedidos_usuario_retorna_paginacion()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        // Crear 3 pedidos
        for ($i = 0; $i < 3; $i++) {
            $this->cartService->agregar($user, $product->id, 1);
            $this->orderService->registrarPedidoPrePago($user);
        }

        $paginados = $this->orderService->obtenerPedidosUsuario($user, 2);

        $this->assertEquals(3, $paginados->total());
        $this->assertEquals(2, $paginados->count());
        $this->assertEquals(2, $paginados->perPage());
    }

    /** @test */
    public function cp_hu003_032_obtener_pedido_usuario_retorna_solo_suyos()
    {
        $user1 = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir 1']);
        $user2 = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir 2']);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->cartService->agregar($user1, $product->id, 1);
        $order1 = $this->orderService->registrarPedidoPrePago($user1);

        $this->cartService->agregar($user2, $product->id, 1);
        $order2 = $this->orderService->registrarPedidoPrePago($user2);

        // User1 no puede ver pedido de user2
        $found = $this->orderService->obtenerPedidoUsuario($user1, $order2->id);
        $this->assertNull($found);

        // User1 ve su propio pedido
        $own = $this->orderService->obtenerPedidoUsuario($user1, $order1->id);
        $this->assertNotNull($own);
        $this->assertEquals($order1->id, $own->id);
    }

    /** @test */
    public function cp_hu003_033_registrar_pedido_con_notas_guarda_notas()
    {
        $user = User::factory()->create(['password' => Hash::make('password'), 'address' => 'Dir']);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 1);
        $order = $this->orderService->registrarPedidoPrePago($user, 'Entregar en portería');

        $this->assertEquals('Entregar en portería', $order->notes);
    }
}
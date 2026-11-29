<?php

namespace Tests\Unit\CartOrder;

use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CartServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CartService $cartService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cartService = app(CartService::class);
    }

    /** @test */
    public function cp_hu003_001_calcular_total_retorna_suma_correcta()
    {
        // Given: 2 Detergentes ($15.00 c/u) y 1 Desinfectante ($8.50)
        $items = collect([
            (object) ['quantity' => 2, 'unit_price' => 15.00],
            (object) ['quantity' => 1, 'unit_price' => 8.50],
        ]);

        // When: Se invoca CartService::calcularTotal()
        $total = $this->cartService->calcularTotal($items);

        // Then: Retorna 38.50 exactos
        $this->assertEquals(38.50, $total);
    }

    /** @test */
    public function cp_hu003_010_agregar_producto_crea_cart_item_con_precio_actual()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create([
            'nombre' => 'Detergente',
            'precio' => 15.00,
            'precio_oferta' => null,
            'stock' => 100,
            'activo' => true,
        ]);

        $cartItem = $this->cartService->agregar($user, $product->id, 2);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 15.00,
        ]);
        $this->assertEquals(2, $cartItem->quantity);
        $this->assertEquals(15.00, $cartItem->unit_price);
    }

    /** @test */
    public function cp_hu003_011_agregar_producto_con_oferta_usa_precio_oferta()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create([
            'nombre' => 'Detergente Oferta',
            'precio' => 20.00,
            'precio_oferta' => 15.00,
            'stock' => 50,
            'activo' => true,
        ]);

        $cartItem = $this->cartService->agregar($user, $product->id, 1);

        $this->assertEquals(15.00, $cartItem->unit_price);
    }

    /** @test */
    public function cp_hu003_012_agregar_mismo_producto_incrementa_cantidad()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 2);
        $cartItem = $this->cartService->agregar($user, $product->id, 3);

        $this->assertEquals(5, $cartItem->quantity);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);
    }

    /** @test */
    public function cp_hu003_013_agregar_producto_sin_stock_lanza_excepcion()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 0, 'activo' => true]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->cartService->agregar($user, $product->id, 1);
    }

    /** @test */
    public function cp_hu003_014_actualizar_cantidad_modifica_cart_item()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 1);
        $cartItem = $this->cartService->actualizarCantidad($user, $product->id, 5);

        $this->assertEquals(5, $cartItem->quantity);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);
    }

    /** @test */
    public function cp_hu003_015_actualizar_cantidad_sin_stock_lanza_excepcion()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 3, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 1);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->cartService->actualizarCantidad($user, $product->id, 5);
    }

    /** @test */
    public function cp_hu003_016_incrementar_decrementar_funcionan_correctamente()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 2);
        $this->cartService->incrementar($user, $product->id);
        $this->assertEquals(3, $user->cartItems()->first()->quantity);

        $this->cartService->decrementar($user, $product->id);
        $this->assertEquals(2, $user->cartItems()->first()->quantity);
    }

    /** @test */
    public function cp_hu003_017_decrementar_a_cero_elimina_item()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 1);
        $result = $this->cartService->decrementar($user, $product->id);

        $this->assertNull($result);
        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    /** @test */
    public function cp_hu003_018_eliminar_producto_remueve_del_carrito()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 2);
        $this->cartService->eliminar($user, $product->id);

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    /** @test */
    public function cp_hu003_019_obtener_carrito_retorna_items_con_relaciones()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['activo' => true, 'categoria' => 'Productos para la casa']);

        $this->cartService->agregar($user, $product->id, 1);
        $items = $this->cartService->obtenerCarrito($user);

        $this->assertCount(1, $items);
        $this->assertNotNull($items->first()->product);
        $this->assertEquals('Productos para la casa', $items->first()->product->categoria);
    }

    /** @test */
    public function cp_hu003_020_obtener_conteo_retorna_suma_cantidades()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product1 = Product::factory()->create(['stock' => 100, 'activo' => true, 'precio_oferta' => null]);
        $product2 = Product::factory()->create(['stock' => 100, 'activo' => true, 'precio_oferta' => null]);

        $this->cartService->agregar($user, $product1->id, 3);
        $this->cartService->agregar($user, $product2->id, 2);

        $count = $this->cartService->obtenerConteo($user);

        $this->assertEquals(5, $count);
    }

    /** @test */
    public function cp_hu003_021_sincronizar_desde_localstorage_agrega_items()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product1 = Product::factory()->create(['stock' => 100, 'activo' => true]);
        $product2 = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $cartData = [
            ['product_id' => $product1->id, 'quantity' => 2],
            ['product_id' => $product2->id, 'quantity' => 1],
        ];

        $sincronizados = $this->cartService->sincronizarDesdeLocalStorage($user, $cartData);

        $this->assertEquals(2, $sincronizados);
        $this->assertEquals(3, $user->cartItems()->sum('quantity'));
    }

    /** @test */
    public function cp_hu003_022_vaciar_elimina_todos_los_items()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['activo' => true]);

        $this->cartService->agregar($user, $product->id, 5);
        $deleted = $this->cartService->vaciar($user);

        $this->assertEquals(1, $deleted);
        $this->assertFalse($user->cartItems()->exists());
    }

    /** @test */
    public function cp_hu003_023_tiene_items_retorna_boolean_correcto()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['activo' => true]);

        $this->assertFalse($this->cartService->tieneItems($user));

        $this->cartService->agregar($user, $product->id, 1);

        $this->assertTrue($this->cartService->tieneItems($user));
    }

    /** @test */
    public function cp_hu003_024_obtener_resumen_retorna_estructura_completa()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['precio' => 25.00, 'precio_oferta' => null, 'activo' => true]);

        $this->cartService->agregar($user, $product->id, 2);
        $resumen = $this->cartService->obtenerResumen($user);

        $this->assertArrayHasKey('items', $resumen);
        $this->assertArrayHasKey('total', $resumen);
        $this->assertArrayHasKey('count', $resumen);
        $this->assertArrayHasKey('subtotales', $resumen);
        $this->assertEquals(50.00, $resumen['total']);
        $this->assertEquals(2, $resumen['count']);
        $this->assertEquals(50.00, $resumen['subtotales'][$product->id]);
    }
}
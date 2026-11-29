<?php

namespace Tests\Integration\CartOrder;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * HU-003: Carrito Interactivo
 * Pruebas de integración HTTP: Ruta → Controller → CartService → Model → BD → JSON
 */
class CartControllerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test Escenario 1: Agregar producto al carrito (usuario autenticado) */
    public function test_agregar_producto_al_carrito_usuario_autenticado(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 10, 'precio' => 15.00, 'precio_oferta' => null, 'nombre' => 'Detergente']);

        $response = $this->actingAs($user)->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Producto agregado al carrito')
            ->assertJsonPath('cart_count', 2) // sum of quantities
            ->assertJsonPath('item.product_id', $product->id)
            ->assertJsonPath('item.quantity', 2)
            ->assertJsonPath('item.unit_price', 15) // JSON returns number
            ->assertJsonPath('item.subtotal', 30);

        // Verificar persistencia en BD
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    /** @test Escenario 2: Agregar producto con cantidad por defecto (1) */
    public function test_agregar_producto_cantidad_por_defecto(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'precio' => 15.00, 'precio_oferta' => null]);

        $response = $this->actingAs($user)->postJson('/api/cart', [
            'product_id' => $product->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('item.quantity', 1);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
    }

    /** @test Escenario 3: Agregar mismo producto dos veces suma cantidades */
    public function test_agregar_mismo_producto_suma_cantidades(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'precio' => 15.00, 'precio_oferta' => null]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 2]);
        $response = $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 3]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);
    }

    /** @test Escenario 4: Producto inexistente → 422 */
    public function test_agregar_producto_inexistente_rechazado(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/cart', [
            'product_id' => 99999,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }

    /** @test Escenario 5: Cantidad < 1 → 422 */
    public function test_agregar_cantidad_invalida_rechazado(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);
    }

    /** @test Escenario 6: Obtener resumen del carrito */
    public function test_obtener_resumen_carrito(): void
    {
        $user = User::factory()->create();
        $p1 = Product::factory()->create(['nombre' => 'Detergente', 'precio' => 15.00, 'precio_oferta' => null, 'stock' => 10]);
        $p2 = Product::factory()->create(['nombre' => 'Desinfectante', 'precio' => 8.50, 'precio_oferta' => null, 'stock' => 5]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $p1->id, 'quantity' => 2]);
        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $p2->id, 'quantity' => 1]);

        $response = $this->actingAs($user)->getJson('/api/cart');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 38.5) // JSON returns number
            ->assertJsonPath('data.count', 3) // sum of quantities: 2+1
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.product_name', 'Detergente')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.subtotal', 30)
            ->assertJsonPath('data.items.1.product_name', 'Desinfectante')
            ->assertJsonPath('data.items.1.quantity', 1)
            ->assertJsonPath('data.items.1.subtotal', 8.5);
    }

    /** @test Escenario 7: Carrito vacío → total 0, count 0 */
    public function test_carrito_vacio_retorna_ceros(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/cart');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.count', 0)
            ->assertJsonCount(0, 'data.items');
    }

    /** @test Escenario 8: Obtener conteo del carrito */
    public function test_obtener_conteo_carrito(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 3]);

        $response = $this->actingAs($user)->getJson('/api/cart/count');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 3); // sum of quantities
    }

    /** @test Escenario 9: Actualizar cantidad de un item */
    public function test_actualizar_cantidad_item(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'precio' => 15.00, 'precio_oferta' => null]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $response = $this->actingAs($user)->putJson("/api/cart/{$product->id}", [
            'quantity' => 5,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('subtotal', 75)
            ->assertJsonPath('total', 75);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);
    }

    /** @test Escenario 10: Actualizar cantidad < 1 → 422 */
    public function test_actualizar_cantidad_minima_uno(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $response = $this->actingAs($user)->putJson("/api/cart/{$product->id}", [
            'quantity' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);
    }

    /** @test Escenario 11: Incrementar cantidad en 1 */
    public function test_incrementar_cantidad(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'precio' => 15.00, 'precio_oferta' => null]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $response = $this->actingAs($user)->postJson("/api/cart/{$product->id}/increment");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('quantity', 3)
            ->assertJsonPath('subtotal', 45);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
    }

    /** @test Escenario 12: Decrementar cantidad en 1 */
    public function test_decrementar_cantidad(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'precio' => 15.00, 'precio_oferta' => null]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 3]);

        $response = $this->actingAs($user)->postJson("/api/cart/{$product->id}/decrement");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('quantity', 2)
            ->assertJsonPath('subtotal', 30);
    }

    /** @test Escenario 13: Decrementar a 0 elimina el item */
    public function test_decrementar_a_cero_elimina_item(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'precio' => 15.00, 'precio_oferta' => null]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 1]);

        $response = $this->actingAs($user)->postJson("/api/cart/{$product->id}/decrement");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('removed', true)
            ->assertJsonPath('cart_count', 0)
            ->assertJsonPath('total', 0);

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    /** @test Escenario 14: Eliminar item del carrito */
    public function test_eliminar_item_carrito(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $response = $this->actingAs($user)->deleteJson("/api/cart/{$product->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Producto eliminado del carrito')
            ->assertJsonPath('cart_count', 0);

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    /** @test Escenario 15: Vaciar carrito */
    public function test_vaciar_carrito(): void
    {
        $user = User::factory()->create();
        $p1 = Product::factory()->create(['stock' => 10]);
        $p2 = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $p1->id]);
        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $p2->id]);

        $response = $this->actingAs($user)->postJson('/api/cart/clear');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Carrito vaciado')
            ->assertJsonPath('cart_count', 0)
            ->assertJsonPath('total', 0);

        $this->assertDatabaseCount('cart_items', 0);
    }

    /** @test Escenario 16: Operaciones requieren autenticación → 401 */
    public function test_operaciones_carrito_requieren_autenticacion(): void
    {
        $product = Product::factory()->create();

        $this->postJson('/api/cart', ['product_id' => $product->id])->assertStatus(401);
        $this->getJson('/api/cart')->assertStatus(401);
        $this->getJson('/api/cart/count')->assertStatus(401);
        $this->putJson("/api/cart/{$product->id}", ['quantity' => 1])->assertStatus(401);
        $this->postJson("/api/cart/{$product->id}/increment")->assertStatus(401);
        $this->postJson("/api/cart/{$product->id}/decrement")->assertStatus(401);
        $this->deleteJson("/api/cart/{$product->id}")->assertStatus(401);
        $this->postJson('/api/cart/clear')->assertStatus(401);
    }
}
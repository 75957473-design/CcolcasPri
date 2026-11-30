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
 *
 * CP-INT-009: Agregar productos al carrito del usuario autenticado
 * CP-INT-010: Obtener resumen, conteo y estado del carrito
 * CP-INT-011: Modificar cantidad de un producto en el carrito (actualizar directamente, incrementar o decrementar)
 * CP-INT-012: Eliminar un producto específico del carrito
 * CP-INT-013: Vaciar completamente el carrito del usuario
 * CP-INT-014: Verificar que todos los endpoints de carrito requieren autenticación
 */
class CartControllerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    // ================================================================
    // CP-INT-009: Agregar productos al carrito del usuario autenticado
    // ================================================================

    /** @test CP-INT-009 Escenario 1: Agregar producto con cantidad explícita */
    public function test_CP_INT_009_agregar_producto_con_cantidad_explicita(): void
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
            ->assertJsonPath('cart_count', 2)
            ->assertJsonPath('item.product_id', $product->id)
            ->assertJsonPath('item.quantity', 2)
            ->assertJsonPath('item.unit_price', 15)
            ->assertJsonPath('item.subtotal', 30);

        // Verificar persistencia en BD
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    /** @test CP-INT-009 Escenario 2: Agregar producto con cantidad por defecto */
    public function test_CP_INT_009_agregar_producto_cantidad_por_defecto(): void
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

    /** @test CP-INT-009 Escenario 3: Agregar mismo producto suma cantidades */
    public function test_CP_INT_009_agregar_mismo_producto_suma_cantidades(): void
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

    /** @test CP-INT-009 Escenario 4: Producto inexistente */
    public function test_CP_INT_009_agregar_producto_inexistente_rechazado(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/cart', [
            'product_id' => 99999,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }

    /** @test CP-INT-009 Escenario 5: Cantidad inválida (cero - valor límite inferior) */
    public function test_CP_INT_009_agregar_cantidad_invalida_cero_rechazado(): void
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

    // ================================================================
    // CP-INT-010: Obtener resumen, conteo y estado del carrito
    // ================================================================

    /** @test CP-INT-010 Escenario 1: Obtener resumen con múltiples artículos */
    public function test_CP_INT_010_obtener_resumen_con_multiples_articulos(): void
    {
        $user = User::factory()->create();
        $p1 = Product::factory()->create(['nombre' => 'Detergente', 'precio' => 15.00, 'precio_oferta' => null, 'stock' => 10]);
        $p2 = Product::factory()->create(['nombre' => 'Desinfectante', 'precio' => 8.50, 'precio_oferta' => null, 'stock' => 5]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $p1->id, 'quantity' => 2]);
        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $p2->id, 'quantity' => 1]);

        $response = $this->actingAs($user)->getJson('/api/cart');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 38.5)
            ->assertJsonPath('data.count', 3)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.product_name', 'Detergente')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.subtotal', 30)
            ->assertJsonPath('data.items.1.product_name', 'Desinfectante')
            ->assertJsonPath('data.items.1.quantity', 1)
            ->assertJsonPath('data.items.1.subtotal', 8.5);
    }

    /** @test CP-INT-010 Escenario 2: Carrito vacío */
    public function test_CP_INT_010_carrito_vacio_retorna_ceros(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/cart');

        $response->assertStatus(200)
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.count', 0)
            ->assertJsonCount(0, 'data.items');
    }

    /** @test CP-INT-010 Escenario 3: Obtener conteo de artículos */
    public function test_CP_INT_010_obtener_conteo_carrito(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 3]);

        $response = $this->actingAs($user)->getJson('/api/cart/count');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 3);
    }

    // ================================================================
    // CP-INT-011: Modificar cantidad de un producto en el carrito
    // ================================================================

    /** @test CP-INT-011 Escenario 1: Actualizar cantidad a valor válido */
    public function test_CP_INT_011_actualizar_cantidad_valor_valido(): void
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

    /** @test CP-INT-011 Escenario 2: Actualizar cantidad a cero (valor límite inferior inválido) */
    public function test_CP_INT_011_actualizar_cantidad_cero_rechazado(): void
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

    /** @test CP-INT-011 Escenario 3: Incrementar cantidad en 1 */
    public function test_CP_INT_011_incrementar_cantidad(): void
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

    /** @test CP-INT-011 Escenario 4: Decrementar cantidad en 1 */
    public function test_CP_INT_011_decrementar_cantidad(): void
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

    /** @test CP-INT-011 Escenario 5: Decrementar a cero elimina el artículo */
    public function test_CP_INT_011_decrementar_a_cero_elimina_item(): void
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

    // ================================================================
    // CP-INT-012: Eliminar un producto específico del carrito
    // ================================================================

    /** @test CP-INT-012 Escenario 1: Eliminar artículo existente */
    public function test_CP_INT_012_eliminar_articulo_existente(): void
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

    // ================================================================
    // CP-INT-013: Vaciar completamente el carrito del usuario
    // ================================================================

    /** @test CP-INT-013 Escenario 1: Vaciar carrito con múltiples artículos */
    public function test_CP_INT_013_vaciar_carrito_con_multiples_articulos(): void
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

    // ================================================================
    // CP-INT-014: Verificar que todos los endpoints de carrito requieren autenticación
    // ================================================================

    /** @test CP-INT-014 Escenario 1: Acceso sin autenticar a cualquier función del carrito */
    public function test_CP_INT_014_operaciones_carrito_requieren_autenticacion(): void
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
<?php

namespace Tests\Feature\CartOrder;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CartControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    /** @test */
    public function cp_hu003_003_agregar_al_carrito_usuario_autenticado_guarda_en_mysql()
    {
        // Given: Usuario autenticado y product_id = 1 en MySQL
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true, 'precio' => 25.00, 'precio_oferta' => null]);

        // When: Petición POST /cart/add con quantity = 2
        $response = $this->actingAs($user)
            ->postJson(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

        // Then: Responde HTTP 200/201 y verifica assertDatabaseHas
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'cart_count' => 2,
            ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 25.00,
        ]);
    }

    /** @test */
    public function cp_hu003_034_agregar_al_carrito_visitante_responde_ok_sin_mysql()
    {
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $response = $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'guest' => true,
            ]);
    }

    /** @test */
    public function cp_hu003_035_ver_carrito_usuario_autenticado_muestra_items()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['activo' => true]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $response = $this->actingAs($user)->get(route('cart.index'));

        $response->assertStatus(200)
            ->assertViewIs('cart.index')
            ->assertSee($product->nombre);
    }

    /** @test */
    public function cp_hu003_036_ver_carrito_visitante_muestra_vacia()
    {
        $response = $this->get(route('cart.index'));

        $response->assertStatus(200)
            ->assertViewIs('cart.index')
            ->assertSee('Tu carrito está vacío');
    }

    /** @test */
    public function cp_hu003_037_actualizar_cantidad_usuario_autenticado_modifica_mysql()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $response = $this->actingAs($user)
            ->putJson(route('cart.update', $product->id), ['quantity' => 5]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Cantidad actualizada',
            ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);
    }

    /** @test */
    public function cp_hu003_038_incrementar_decrementar_funcionan_via_api()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2]);

        // Incrementar
        $response = $this->actingAs($user)
            ->postJson(route('cart.increment', $product->id));

        $response->assertStatus(200)
            ->assertJson(['success' => true, 'quantity' => 3]);

        // Decrementar
        $response = $this->actingAs($user)
            ->postJson(route('cart.decrement', $product->id));

        $response->assertStatus(200)
            ->assertJson(['success' => true, 'quantity' => 2]);
    }

    /** @test */
    public function cp_hu003_039_decrementar_a_cero_elimina_item()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $response = $this->actingAs($user)
            ->postJson(route('cart.decrement', $product->id));

        $response->assertStatus(200)
            ->assertJson(['success' => true, 'removed' => true]);

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    /** @test */
    public function cp_hu003_040_eliminar_producto_del_carrito()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['stock' => 100, 'activo' => true]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 3]);

        $response = $this->actingAs($user)
            ->deleteJson(route('cart.remove', $product->id));

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    /** @test */
    public function cp_hu003_041_vaciar_carrito_elimina_todos_items()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product1 = Product::factory()->create(['activo' => true]);
        $product2 = Product::factory()->create(['activo' => true]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product1->id, 'quantity' => 1]);
        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product2->id, 'quantity' => 2]);

        $response = $this->actingAs($user)->postJson(route('cart.clear'));

        $response->assertStatus(200)
            ->assertJson(['success' => true, 'cart_count' => 0]);

        $this->assertFalse($user->cartItems()->exists());
    }

    /** @test */
    public function cp_hu003_042_obtener_conteo_carrito()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['activo' => true]);

        $this->actingAs($user)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 3]);

        $response = $this->actingAs($user)->getJson(route('cart.count'));

        $response->assertStatus(200)
            ->assertJson(['count' => 3]);
    }

    /** @test */
    public function cp_hu003_043_sin_autenticacion_no_puede_modificar_carrito()
    {
        $product = Product::factory()->create(['activo' => true]);

        $response = $this->putJson(route('cart.update', $product->id), ['quantity' => 5]);
        $response->assertStatus(401);

        $response = $this->postJson(route('cart.increment', $product->id));
        $response->assertStatus(401);

        $response = $this->deleteJson(route('cart.remove', $product->id));
        $response->assertStatus(401);

        $response = $this->postJson(route('cart.clear'));
        $response->assertStatus(401);
    }

    /** @test */
    public function cp_hu003_044_validacion_cantidad_minima_1()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);
        $product = Product::factory()->create(['activo' => true]);

        $response = $this->actingAs($user)
            ->putJson(route('cart.update', $product->id), ['quantity' => 0]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);
    }

    /** @test */
    public function cp_hu003_045_validacion_producto_existente()
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);

        $response = $this->actingAs($user)
            ->postJson(route('cart.add'), ['product_id' => 99999, 'quantity' => 1]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }
}
<?php

/**
 * HU-003: Carrito Interactivo y Pedido Pre-Pago
 * Pruebas unitarias PURAS del modelo CartItem (sin BD, con Mockery)
 */

namespace Tests\Unit\Models;

use App\Models\CartItem;
use Illuminate\Database\Eloquent\Builder;
use Mockery;
use Tests\Unit\UnitTestCase;

class CartItemTest extends UnitTestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test
     * CP-HU003-015
     * Calcular subtotal de ítem en carrito (CartItem::subtotal)
     * Unit
     * Given: Existe un ítem de carrito con cantidad 3 y precio unitario de $15.50.
     * When: Se consulta el subtotal del ítem.
     * Then: El sistema calcula y devuelve 46.50.
     */
    public function test_subtotal_accessor_calcula_cantidad_por_precio_unitario(): void
    {
        // Given: Existe un ítem de carrito con cantidad 3 y precio unitario de $15.50.
        $item = new CartItem(['quantity' => 3, 'unit_price' => 15.50]);

        // When: Se consulta el subtotal del ítem.
        $result = $item->subtotal;

        // Then: El sistema calcula y devuelve 46.50.
        $this->assertEquals(46.50, $result);
    }

    /** @test
     * CP-HU003-016
     * Filtro interno con detalles de producto (CartItem::scopeWithDetails)
     * Unit
     * Given: Se prepara el constructor de consultas de ítems de carrito.
     * When: Se aplica el filtro interno de detalles.
     * Then: La consulta recibe la instrucción para precargar la relación de producto y su categoría.
     */
    public function test_scope_with_details_aplica_with_product_category(): void
    {
        // Given: Se prepara el constructor de consultas de ítems de carrito.
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('with')
            ->once()
            ->with('product.category')
            ->andReturnSelf();

        // When: Se aplica el filtro interno de detalles.
        $cartItem = new CartItem();
        $result = $cartItem->scopeWithDetails($mockQuery);

        // Then: La consulta recibe la instrucción para precargar la relación de producto y su categoría.
        $this->assertSame($mockQuery, $result);
    }
}
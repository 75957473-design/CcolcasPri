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

    /** @test */
    public function test_subtotal_accessor_calcula_cantidad_por_precio_unitario(): void
    {
        // Given
        $item = new CartItem(['quantity' => 3, 'unit_price' => 15.50]);

        // When
        $result = $item->subtotal;

        // Then
        $this->assertEquals(46.50, $result);
    }

    /** @test */
    public function test_scope_with_details_aplica_with_product_category(): void
    {
        // Given
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('with')
            ->once()
            ->with('product.category')
            ->andReturnSelf();

        // When - llamar scope en instancia del modelo
        $cartItem = new CartItem();
        $result = $cartItem->scopeWithDetails($mockQuery);

        // Then
        $this->assertSame($mockQuery, $result);
    }
}
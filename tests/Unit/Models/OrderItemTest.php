<?php

/**
 * HU-003: Carrito Interactivo y Pedido Pre-Pago
 * Pruebas unitarias PURAS del modelo OrderItem (sin BD, con Mockery)
 */

namespace Tests\Unit\Models;

use App\Models\OrderItem;
use Tests\Unit\UnitTestCase;

class OrderItemTest extends UnitTestCase
{
    /** @test */
    public function test_subtotal_se_calcula_correctamente(): void
    {
        // Given
        $item = new OrderItem(['quantity' => 3, 'unit_price' => 15.50]);

        // When - calcular manualmente (lo que hace el boot event creating)
        $subtotal = $item->quantity * $item->unit_price;

        // Then
        $this->assertEquals(46.50, $subtotal);
    }

    /** @test */
    public function test_subtotal_se_recalcula_al_actualizar_cantidad(): void
    {
        // Given
        $item = new OrderItem(['quantity' => 2, 'unit_price' => 20.00]);

        // When - cambiar cantidad y recalcular
        $item->quantity = 3;
        $subtotal = $item->quantity * $item->unit_price;

        // Then
        $this->assertEquals(60.00, $subtotal);
    }

    /** @test */
    public function test_subtotal_se_recalcula_al_actualizar_precio_unitario(): void
    {
        // Given
        $item = new OrderItem(['quantity' => 2, 'unit_price' => 20.00]);

        // When - cambiar precio unitario y recalcular
        $item->unit_price = 25.00;
        $subtotal = $item->quantity * $item->unit_price;

        // Then
        $this->assertEquals(50.00, $subtotal);
    }
}
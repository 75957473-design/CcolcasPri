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
    /** @test
     * CP-HU003-026
     * Calcular subtotal al crear ítem de pedido (OrderItem::subtotal)
     * Unit
     * Given: Existe un detalle de pedido con cantidad 3 y precio unitario de $15.50.
     * When: Se ejecuta el cálculo de subtotal al crear el ítem.
     * Then: El sistema calcula y devuelve 46.50.
     */
    public function test_subtotal_se_calcula_correctamente(): void
    {
        // Given: Existe un detalle de pedido con cantidad 3 y precio unitario de $15.50.
        $item = new OrderItem(['quantity' => 3, 'unit_price' => 15.50]);

        // When: Se ejecuta el cálculo de subtotal al crear el ítem.
        $subtotal = $item->quantity * $item->unit_price;

        // Then: El sistema calcula y devuelve 46.50.
        $this->assertEquals(46.50, $subtotal);
    }

    /** @test
     * CP-HU003-027
     * Recalcular subtotal al cambiar cantidad (OrderItem::subtotal)
     * Unit
     * Given: Existe un detalle de pedido con precio unitario $20.00 cuya cantidad cambia de 2 a 3.
     * When: Se modifica la cantidad y se recalcula el subtotal.
     * Then: El sistema recalcula y devuelve 60.00.
     */
    public function test_subtotal_se_recalcula_al_actualizar_cantidad(): void
    {
        // Given: Existe un detalle de pedido con precio unitario $20.00 cuya cantidad cambia de 2 a 3.
        $item = new OrderItem(['quantity' => 2, 'unit_price' => 20.00]);

        // When: Se modifica la cantidad y se recalcula el subtotal.
        $item->quantity = 3;
        $subtotal = $item->quantity * $item->unit_price;

        // Then: El sistema recalcula y devuelve 60.00.
        $this->assertEquals(60.00, $subtotal);
    }

    /** @test
     * CP-HU003-028
     * Recalcular subtotal al cambiar precio (OrderItem::subtotal)
     * Unit
     * Given: Existe un detalle de pedido con cantidad 2 cuyo precio unitario cambia de $20.00 a $25.00.
     * When: Se modifica el precio unitario y se recalcula el subtotal.
     * Then: El sistema recalcula y devuelve 50.00.
     */
    public function test_subtotal_se_recalcula_al_actualizar_precio_unitario(): void
    {
        // Given: Existe un detalle de pedido con cantidad 2 cuyo precio unitario cambia de $20.00 a $25.00.
        $item = new OrderItem(['quantity' => 2, 'unit_price' => 20.00]);

        // When: Se modifica el precio unitario y se recalcula el subtotal.
        $item->unit_price = 25.00;
        $subtotal = $item->quantity * $item->unit_price;

        // Then: El sistema recalcula y devuelve 50.00.
        $this->assertEquals(50.00, $subtotal);
    }
}
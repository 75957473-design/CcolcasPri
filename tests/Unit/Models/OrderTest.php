<?php

/**
 * HU-003: Carrito Interactivo y Pedido Pre-Pago
 * Pruebas unitarias PURAS del modelo Order (sin BD, con Mockery)
 */

namespace Tests\Unit\Models;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Mockery;
use Tests\Unit\UnitTestCase;

class OrderTest extends UnitTestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test
     * CP-HU003-017
     * Validar formato de código único de orden (Order::generateOrderCode)
     * Unit
     * Given: Se invoca la generación estática de código de orden.
     * When: Se solicita generar un nuevo código de orden.
     * Then: El sistema devuelve un texto que cumple exactamente con el formato 'ORD-AAAAMMDD-XXXXX'.
     */
    public function test_generate_order_code_formato_correcto(): void
    {
        // Given: Se invoca la generación estática de código de orden.
        // When: Se solicita generar un nuevo código de orden.
        $code = Order::generateOrderCode();

        // Then: El sistema devuelve un texto que cumple exactamente con el formato 'ORD-AAAAMMDD-XXXXX'.
        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{5}$/', $code);
    }

    /** @test
     * CP-HU003-018
     * Validar unicidad de códigos consecutivos (Order::generateOrderCode)
     * Unit
     * Given: Se realizan dos solicitudes consecutivas de generación de código.
     * When: Se genera el código de orden dos veces seguidas.
     * Then: Ambos códigos generados son diferentes entre sí.
     */
    public function test_generate_order_code_unicidad_en_mismo_segundo(): void
    {
        // Given: Se realizan dos solicitudes consecutivas de generación de código.
        // When: Se genera el código de orden dos veces seguidas.
        $code1 = Order::generateOrderCode();
        $code2 = Order::generateOrderCode();

        // Then: Ambos códigos generados son diferentes entre sí.
        $this->assertNotEquals($code1, $code2);
    }

    /** @test
     * CP-HU003-019
     * Verificar que pedido pendiente puede pagarse (Order::canBePaid)
     * Unit
     * Given: Existe una orden en estado 'pendiente_pago'.
     * When: Se consulta si la orden puede ser pagada.
     * Then: El sistema devuelve verdadero (true).
     */
    public function test_can_be_paid_retorna_true_para_pendiente_pago(): void
    {
        // Given: Existe una orden en estado 'pendiente_pago'.
        $order = new Order(['status' => Order::STATUS_PENDIENTE_PAGO]);

        // When: Se consulta si la orden puede ser pagada.
        $result = $order->canBePaid();

        // Then: El sistema devuelve verdadero (true).
        $this->assertTrue($result);
    }

    /** @test
     * CP-HU003-020
     * Verificar que pedido pagado no puede pagarse (Order::canBePaid)
     * Unit
     * Given: Existe una orden en estado 'pagado'.
     * When: Se consulta si la orden puede ser pagada.
     * Then: El sistema devuelve falso (false).
     */
    public function test_can_be_paid_retorna_false_para_pagado(): void
    {
        // Given: Existe una orden en estado 'pagado'.
        $order = new Order(['status' => Order::STATUS_PAGADO]);

        // When: Se consulta si la orden puede ser pagada.
        $result = $order->canBePaid();

        // Then: El sistema devuelve falso (false).
        $this->assertFalse($result);
    }

    /** @test
     * CP-HU003-021
     * Verificar otros estados no pagables (Order::canBePaid)
     * Unit
     * Given: Existen órdenes en estados 'aceptado', 'enviado', 'entregado' y 'cancelado'.
     * When: Se consulta si cada orden puede ser pagada.
     * Then: El sistema devuelve falso (false) en todos los casos.
     */
    public function test_can_be_paid_retorna_false_para_otros_estados(): void
    {
        // Given: Existen órdenes en estados 'aceptado', 'enviado', 'entregado' y 'cancelado'.
        $estados = [
            Order::STATUS_ACEPTADO,
            Order::STATUS_ENVIADO,
            Order::STATUS_ENTREGADO,
            Order::STATUS_CANCELADO,
        ];

        foreach ($estados as $estado) {
            $order = new Order(['status' => $estado]);
            // When / Then: Se consulta si cada orden puede ser pagada.
            $this->assertFalse($order->canBePaid(), "Falló para estado: {$estado}");
        }
    }

    /** @test
     * CP-HU003-022
     * Filtro interno de órdenes pendientes (Order::scopePendientes)
     * Unit
     * Given: Se prepara el constructor de consultas de órdenes.
     * When: Se aplica el filtro interno de órdenes pendientes.
     * Then: La consulta filtra por estado 'pendiente_pago' y precarga usuario e ítems.
     */
    public function test_scope_pendientes_aplica_where_y_carga_relaciones(): void
    {
        // Given: Se prepara el constructor de consultas de órdenes.
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('status', Order::STATUS_PENDIENTE_PAGO)
            ->andReturnSelf();

        $mockQuery->shouldReceive('with')
            ->once()
            ->with(['user', 'items'])
            ->andReturnSelf();

        // When: Se aplica el filtro interno de órdenes pendientes.
        $order = new Order();
        $result = $order->scopePendientes($mockQuery);

        // Then: La consulta filtra por estado 'pendiente_pago' y precarga usuario e ítems.
        $this->assertSame($mockQuery, $result);
    }

    /** @test
     * CP-HU003-023
     * Filtro interno de órdenes aceptadas (Order::scopeAceptados)
     * Unit
     * Given: Se prepara el constructor de consultas de órdenes.
     * When: Se aplica el filtro interno de órdenes aceptadas.
     * Then: La consulta filtra por estado 'aceptado' y precarga usuario e ítems.
     */
    public function test_scope_aceptados_aplica_where_y_carga_relaciones(): void
    {
        // Given: Se prepara el constructor de consultas de órdenes.
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('status', Order::STATUS_ACEPTADO)
            ->andReturnSelf();

        $mockQuery->shouldReceive('with')
            ->once()
            ->with(['user', 'items'])
            ->andReturnSelf();

        // When: Se aplica el filtro interno de órdenes aceptadas.
        $order = new Order();
        $result = $order->scopeAceptados($mockQuery);

        // Then: La consulta filtra por estado 'aceptado' y precarga usuario e ítems.
        $this->assertSame($mockQuery, $result);
    }

    /** @test
     * CP-HU003-024
     * Filtro interno de órdenes por entregar (Order::scopePorEntregar)
     * Unit
     * Given: Se prepara el constructor de consultas de órdenes.
     * When: Se aplica el filtro interno de órdenes por entregar.
     * Then: La consulta filtra por estado 'aceptado' y precarga usuario, ítems y repartidor.
     */
    public function test_scope_por_entregar_aplica_where_y_carga_relaciones(): void
    {
        // Given: Se prepara el constructor de consultas de órdenes.
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('status', Order::STATUS_ACEPTADO)
            ->andReturnSelf();

        $mockQuery->shouldReceive('with')
            ->once()
            ->with(['user', 'items', 'deliveryDriver'])
            ->andReturnSelf();

        // When: Se aplica el filtro interno de órdenes por entregar.
        $order = new Order();
        $result = $order->scopePorEntregar($mockQuery);

        // Then: La consulta filtra por estado 'aceptado' y precarga usuario, ítems y repartidor.
        $this->assertSame($mockQuery, $result);
    }

    /** @test
     * CP-HU003-025
     * Filtro interno de órdenes entregadas (Order::scopeEntregados)
     * Unit
     * Given: Se prepara el constructor de consultas de órdenes.
     * When: Se aplica el filtro interno de órdenes entregadas.
     * Then: La consulta filtra por estado 'entregado' y precarga usuario, ítems y repartidor.
     */
    public function test_scope_entregados_aplica_where_y_carga_relaciones(): void
    {
        // Given: Se prepara el constructor de consultas de órdenes.
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('status', Order::STATUS_ENTREGADO)
            ->andReturnSelf();

        $mockQuery->shouldReceive('with')
            ->once()
            ->with(['user', 'items', 'deliveryDriver'])
            ->andReturnSelf();

        // When: Se aplica el filtro interno de órdenes entregadas.
        $order = new Order();
        $result = $order->scopeEntregados($mockQuery);

        // Then: La consulta filtra por estado 'entregado' y precarga usuario, ítems y repartidor.
        $this->assertSame($mockQuery, $result);
    }
}
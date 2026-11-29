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

    /** @test */
    public function test_generate_order_code_formato_correcto(): void
    {
        // When
        $code = Order::generateOrderCode();

        // Then
        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{5}$/', $code);
    }

    /** @test */
    public function test_generate_order_code_unicidad_en_mismo_segundo(): void
    {
        // When
        $code1 = Order::generateOrderCode();
        $code2 = Order::generateOrderCode();

        // Then - sufijo aleatorio de 5 chars debe diferir (probabilidad extremadamente baja de colisión)
        $this->assertNotEquals($code1, $code2);
    }

    /** @test */
    public function test_can_be_paid_retorna_true_para_pendiente_pago(): void
    {
        // Given
        $order = new Order(['status' => Order::STATUS_PENDIENTE_PAGO]);

        // When
        $result = $order->canBePaid();

        // Then
        $this->assertTrue($result);
    }

    /** @test */
    public function test_can_be_paid_retorna_false_para_pagado(): void
    {
        // Given
        $order = new Order(['status' => Order::STATUS_PAGADO]);

        // When
        $result = $order->canBePaid();

        // Then
        $this->assertFalse($result);
    }

    /** @test */
    public function test_can_be_paid_retorna_false_para_otros_estados(): void
    {
        // Given
        $estados = [
            Order::STATUS_ACEPTADO,
            Order::STATUS_ENVIADO,
            Order::STATUS_ENTREGADO,
            Order::STATUS_CANCELADO,
        ];

        foreach ($estados as $estado) {
            $order = new Order(['status' => $estado]);
            $this->assertFalse($order->canBePaid(), "Falló para estado: {$estado}");
        }
    }

    /** @test */
    public function test_scope_pendientes_aplica_where_y_carga_relaciones(): void
    {
        // Given
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('status', Order::STATUS_PENDIENTE_PAGO)
            ->andReturnSelf();

        $mockQuery->shouldReceive('with')
            ->once()
            ->with(['user', 'items'])
            ->andReturnSelf();

        // When - llamar scope en instancia del modelo
        $order = new Order();
        $result = $order->scopePendientes($mockQuery);

        // Then
        $this->assertSame($mockQuery, $result);
    }

    /** @test */
    public function test_scope_aceptados_aplica_where_y_carga_relaciones(): void
    {
        // Given
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('status', Order::STATUS_ACEPTADO)
            ->andReturnSelf();

        $mockQuery->shouldReceive('with')
            ->once()
            ->with(['user', 'items'])
            ->andReturnSelf();

        // When
        $order = new Order();
        $result = $order->scopeAceptados($mockQuery);

        // Then
        $this->assertSame($mockQuery, $result);
    }

    /** @test */
    public function test_scope_por_entregar_aplica_where_y_carga_relaciones(): void
    {
        // Given
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('status', Order::STATUS_ACEPTADO)
            ->andReturnSelf();

        $mockQuery->shouldReceive('with')
            ->once()
            ->with(['user', 'items', 'deliveryDriver'])
            ->andReturnSelf();

        // When
        $order = new Order();
        $result = $order->scopePorEntregar($mockQuery);

        // Then
        $this->assertSame($mockQuery, $result);
    }

    /** @test */
    public function test_scope_entregados_aplica_where_y_carga_relaciones(): void
    {
        // Given
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('status', Order::STATUS_ENTREGADO)
            ->andReturnSelf();

        $mockQuery->shouldReceive('with')
            ->once()
            ->with(['user', 'items', 'deliveryDriver'])
            ->andReturnSelf();

        // When
        $order = new Order();
        $result = $order->scopeEntregados($mockQuery);

        // Then
        $this->assertSame($mockQuery, $result);
    }
}
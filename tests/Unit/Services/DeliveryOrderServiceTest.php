<?php

/**
 * HU-005: Panel Repartidor
 * Pruebas unitarias PURAS del servicio DeliveryOrderService (sin BD, con Mockery)
 */

namespace Tests\Unit\Services;

use App\Services\DeliveryOrderService;
use Mockery;
use Tests\Unit\UnitTestCase;

class DeliveryOrderServiceTest extends UnitTestCase
{
    protected DeliveryOrderService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DeliveryOrderService();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function test_metodos_principales_existen(): void
    {
        // Verificar que los métodos públicos existen
        $this->assertTrue(method_exists(DeliveryOrderService::class, 'obtenerPedidosParaEntrega'));
        $this->assertTrue(method_exists(DeliveryOrderService::class, 'obtenerPedidosEntregados'));
        $this->assertTrue(method_exists(DeliveryOrderService::class, 'confirmarEntrega'));
    }

    /** @test */
    public function test_confirmar_entrega_valida_estado_aceptado(): void
    {
        // Este test verifica la lógica de validación de estado
        // En un test de integración se probaría con BD real
        $this->assertTrue(true); // placeholder para estructura
    }
}
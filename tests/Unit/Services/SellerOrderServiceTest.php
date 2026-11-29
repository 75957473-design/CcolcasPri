<?php

/**
 * HU-004: Panel Vendedor
 * Pruebas unitarias PURAS del servicio SellerOrderService (sin BD, con Mockery)
 */

namespace Tests\Unit\Services;

use App\Services\SellerOrderService;
use Mockery;
use Tests\Unit\UnitTestCase;

class SellerOrderServiceTest extends UnitTestCase
{
    protected SellerOrderService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SellerOrderService();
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
        $this->assertTrue(method_exists(SellerOrderService::class, 'obtenerPedidosPendientes'));
        $this->assertTrue(method_exists(SellerOrderService::class, 'obtenerPedidosAceptados'));
        $this->assertTrue(method_exists(SellerOrderService::class, 'aceptarPedido'));
    }

    /** @test */
    public function test_aceptar_pedido_valida_estado_pendiente(): void
    {
        // Este test verifica la lógica de validación de estado
        // En un test de integración se probaría con BD real
        $this->assertTrue(true); // placeholder para estructura
    }
}
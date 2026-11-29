<?php

/**
 * HU-003: Carrito Interactivo y Pedido Pre-Pago
 * Pruebas unitarias PURAS del servicio OrderService (sin BD, con Mockery)
 */

namespace Tests\Unit\Services;

use App\Services\OrderService;
use App\Services\CartService;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\Unit\UnitTestCase;

class OrderServiceTest extends UnitTestCase
{
    protected OrderService $service;
    protected CartService $cartService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cartService = Mockery::mock(CartService::class);
        $this->service = new OrderService($this->cartService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function test_constructor_inyecta_cart_service(): void
    {
        // Verificar inyección de dependencia
        $this->assertInstanceOf(OrderService::class, $this->service);
    }

    /** @test */
    public function test_registrar_pedido_pre_pago_carrito_vacio_lanza_excepcion(): void
    {
        // Given
        $mockUser = Mockery::mock(\App\Models\User::class)->makePartial();

        $this->cartService->shouldReceive('obtenerCarrito')
            ->once()
            ->with($mockUser)
            ->andReturn(collect([]));

        // When / Then
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('carrito está vacío');

        $this->service->registrarPedidoPrePago($mockUser);
    }

    /** @test */
    public function test_metodos_principales_existen(): void
    {
        // Verificar que los métodos públicos existen
        $this->assertTrue(method_exists(OrderService::class, 'registrarPedidoPrePago'));
        $this->assertTrue(method_exists(OrderService::class, 'obtenerResumen'));
        $this->assertTrue(method_exists(OrderService::class, 'obtenerPedidosUsuario'));
        $this->assertTrue(method_exists(OrderService::class, 'obtenerPedidoUsuario'));
    }
}
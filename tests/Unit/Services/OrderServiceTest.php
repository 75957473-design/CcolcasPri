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

    /** @test
     * CP-HU003-009
     * Instanciar servicio de pedidos (OrderService::__construct)
     * Unit
     * Given: Se prepara una instancia simulada del servicio de carrito.
     * When: Se inicializa el servicio de pedidos inyectando el servicio de carrito.
     * Then: El servicio de pedidos se instancia correctamente.
     */
    public function test_constructor_inyecta_cart_service(): void
    {
        // Given: Se prepara una instancia simulada del servicio de carrito.
        // When: Se inicializa el servicio de pedidos inyectando el servicio de carrito.
        // Then: El servicio de pedidos se instancia correctamente.
        $this->assertInstanceOf(OrderService::class, $this->service);
    }

    /** @test
     * CP-HU003-010
     * Impedir pedido con carrito vacío (OrderService::registrarPedidoPrePago)
     * Unit
     * Given: Se simula que el carrito del usuario no tiene ningún producto agregado.
     * When: Se intenta registrar un pedido pre-pago.
     * Then: El sistema bloquea la operación lanzando un error de validación indicando que el 'carrito está vacío'.
     */
    public function test_registrar_pedido_pre_pago_carrito_vacio_lanza_excepcion(): void
    {
        // Given: Se simula que el carrito del usuario no tiene ningún producto agregado.
        $mockUser = Mockery::mock(\App\Models\User::class)->makePartial();

        $this->cartService->shouldReceive('obtenerCarrito')
            ->once()
            ->with($mockUser)
            ->andReturn(collect([]));

        // When / Then: Se intenta registrar un pedido pre-pago.
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('carrito está vacío');

        $this->service->registrarPedidoPrePago($mockUser);
    }

    /** @test
     * CP-HU003-011
     * Verificar método registrarPedidoPrePago (OrderService::registrarPedidoPrePago)
     * Unit
     * Given: Se verifica la estructura de la clase del servicio de pedidos.
     * When: Se comprueba la existencia del método registrarPedidoPrePago.
     * Then: El sistema confirma que el método existe (true).
     * 
     * CP-HU003-012
     * Verificar método obtenerResumen en pedidos (OrderService::obtenerResumen)
     * Unit
     * Given: Se verifica la estructura de la clase del servicio de pedidos.
     * When: Se comprueba la existencia del método obtenerResumen.
     * Then: El sistema confirma que el método existe (true).
     * 
     * CP-HU003-013
     * Verificar método obtenerPedidosUsuario (OrderService::obtenerPedidosUsuario)
     * Unit
     * Given: Se verifica la estructura de la clase del servicio de pedidos.
     * When: Se comprueba la existencia del método obtenerPedidosUsuario.
     * Then: El sistema confirma que el método existe (true).
     * 
     * CP-HU003-014
     * Verificar método obtenerPedidoUsuario (OrderService::obtenerPedidoUsuario)
     * Unit
     * Given: Se verifica la estructura de la clase del servicio de pedidos.
     * When: Se comprueba la existencia del método obtenerPedidoUsuario.
     * Then: El sistema confirma que el método existe (true).
     */
    public function test_metodos_principales_existen(): void
    {
        // Given: Se verifica la estructura de la clase del servicio de pedidos.
        // When: Se comprueba la existencia de los métodos.
        // Then: El sistema confirma que los métodos existen (true).
        $this->assertTrue(method_exists(OrderService::class, 'registrarPedidoPrePago'));
        $this->assertTrue(method_exists(OrderService::class, 'obtenerResumen'));
        $this->assertTrue(method_exists(OrderService::class, 'obtenerPedidosUsuario'));
        $this->assertTrue(method_exists(OrderService::class, 'obtenerPedidoUsuario'));
    }
}
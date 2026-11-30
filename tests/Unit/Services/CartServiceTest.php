<?php

/**
 * HU-003: Carrito Interactivo y Pedido Pre-Pago
 * Pruebas unitarias PURAS del servicio CartService (sin BD, con Mockery)
 */

namespace Tests\Unit\Services;

use App\Services\CartService;
use App\Models\CartItem;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\Unit\UnitTestCase;

class CartServiceTest extends UnitTestCase
{
    protected CartService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CartService();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test
     * CP-HU003-001
     * Calcular total del carrito (CartService::calcularTotal)
     * Unit
     * Given: Se tiene una lista con 2 unidades de un artículo a $15.00 y 1 unidad de otro a $8.50.
     * When: Se solicita calcular el monto total del carrito.
     * Then: El sistema calcula y devuelve 38.50.
     */
    public function test_calcular_total_retorna_suma_correcta(): void
    {
        // Given: Se tiene una lista con 2 unidades de un artículo a $15.00 y 1 unidad de otro a $8.50.
        $item1 = new CartItem(['quantity' => 2, 'unit_price' => 15.00]);
        $item2 = new CartItem(['quantity' => 1, 'unit_price' => 8.50]);
        $items = collect([$item1, $item2]);

        // When: Se solicita calcular el monto total del carrito.
        $result = $this->service->calcularTotal($items);

        // Then: El sistema calcula y devuelve 38.50.
        $this->assertEquals(38.50, $result);
    }

    /** @test
     * CP-HU003-002
     * Calcular total de carrito vacío (CartService::calcularTotal)
     * Unit
     * Given: Se proporciona una lista de artículos completamente vacía.
     * When: Se solicita calcular el monto total del carrito.
     * Then: El sistema devuelve 0.
     */
    public function test_calcular_total_carrito_vacio_retorna_cero(): void
    {
        // Given: Se proporciona una lista de artículos completamente vacía.
        $items = collect([]);

        // When: Se solicita calcular el monto total del carrito.
        $result = $this->service->calcularTotal($items);

        // Then: El sistema devuelve 0.
        $this->assertEquals(0, $result);
    }

    /** @test
     * CP-HU003-003
     * Validar cantidad mínima al actualizar (CartService::actualizarCantidad)
     * Unit
     * Given: Se cuenta con un usuario y se intenta establecer una cantidad de 0 unidades.
     * When: Se ejecuta la actualización de cantidad a 0.
     * Then: El sistema rechaza el cambio lanzando un error de validación con el mensaje 'La cantidad debe ser al menos 1'.
     */
    public function test_actualizar_cantidad_menor_a_uno_lanza_excepcion(): void
    {
        // Given: Se cuenta con un usuario y se intenta establecer una cantidad de 0 unidades.
        $mockUser = Mockery::mock(\App\Models\User::class)->makePartial();
        $mockUser->id = 1;

        // When / Then: Se ejecuta la actualización de cantidad a 0.
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('La cantidad debe ser al menos 1');

        $this->service->actualizarCantidad($mockUser, 1, 0);
    }

    /** @test
     * CP-HU003-004
     * Verificar método incrementar en servicio (CartService::incrementar)
     * Unit
     * Given: Se verifica la estructura de la clase del servicio de carrito.
     * When: Se comprueba la existencia del método incrementar.
     * Then: El sistema confirma que el método existe (true).
     * 
     * CP-HU003-005
     * Verificar método decrementar en servicio (CartService::decrementar)
     * Unit
     * Given: Se verifica la estructura de la clase del servicio de carrito.
     * When: Se comprueba la existencia del método decrementar.
     * Then: El sistema confirma que el método existe (true).
     * 
     * CP-HU003-006
     * Verificar método eliminar en servicio (CartService::eliminar)
     * Unit
     * Given: Se verifica la estructura de la clase del servicio de carrito.
     * When: Se comprueba la existencia del método eliminar.
     * Then: El sistema confirma que el método existe (true).
     * 
     * CP-HU003-007
     * Verificar método vaciar en servicio (CartService::vaciar)
     * Unit
     * Given: Se verifica la estructura de la clase del servicio de carrito.
     * When: Se comprueba la existencia del método vaciar.
     * Then: El sistema confirma que el método existe (true).
     * 
     * CP-HU003-008
     * Verificar método obtenerResumen en servicio (CartService::obtenerResumen)
     * Unit
     * Given: Se verifica la estructura de la clase del servicio de carrito.
     * When: Se comprueba la existencia del método obtenerResumen.
     * Then: El sistema confirma que el método existe (true).
     */
    public function test_incrementar_y_decrementar_son_metodos_presentes(): void
    {
        // Given: Se verifica la estructura de la clase del servicio de carrito.
        // When: Se comprueba la existencia de los métodos.
        // Then: El sistema confirma que los métodos existen (true).
        $this->assertTrue(method_exists(CartService::class, 'incrementar'));
        $this->assertTrue(method_exists(CartService::class, 'decrementar'));
        $this->assertTrue(method_exists(CartService::class, 'eliminar'));
        $this->assertTrue(method_exists(CartService::class, 'vaciar'));
        $this->assertTrue(method_exists(CartService::class, 'obtenerResumen'));
    }
}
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

    /** @test */
    public function test_calcular_total_retorna_suma_correcta(): void
    {
        // Given
        $item1 = new CartItem(['quantity' => 2, 'unit_price' => 15.00]);
        $item2 = new CartItem(['quantity' => 1, 'unit_price' => 8.50]);
        $items = collect([$item1, $item2]);

        // When
        $result = $this->service->calcularTotal($items);

        // Then
        $this->assertEquals(38.50, $result);
    }

    /** @test */
    public function test_calcular_total_carrito_vacio_retorna_cero(): void
    {
        // Given
        $items = collect([]);

        // When
        $result = $this->service->calcularTotal($items);

        // Then
        $this->assertEquals(0, $result);
    }

    /** @test */
    public function test_actualizar_cantidad_menor_a_uno_lanza_excepcion(): void
    {
        // Given - validación temprana
        $mockUser = Mockery::mock(\App\Models\User::class)->makePartial();
        $mockUser->id = 1;

        // When / Then
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('La cantidad debe ser al menos 1');

        $this->service->actualizarCantidad($mockUser, 1, 0);
    }

    /** @test */
    public function test_incrementar_y_decrementar_son_metodos_presentes(): void
    {
        // Verificar que los métodos existen en el servicio
        $this->assertTrue(method_exists(CartService::class, 'incrementar'));
        $this->assertTrue(method_exists(CartService::class, 'decrementar'));
        $this->assertTrue(method_exists(CartService::class, 'eliminar'));
        $this->assertTrue(method_exists(CartService::class, 'vaciar'));
        $this->assertTrue(method_exists(CartService::class, 'obtenerResumen'));
    }
}
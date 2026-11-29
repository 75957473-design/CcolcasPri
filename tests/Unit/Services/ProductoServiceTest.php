<?php

/**
 * HU-001: Página Principal de Productos (Catálogo estilo AliExpress)
 * Pruebas unitarias PURAS del servicio ProductoService (sin BD, con Mockery)
 */

namespace Tests\Unit\Services;

use App\Services\ProductoService;
use Mockery;
use Tests\Unit\UnitTestCase;

class ProductoServiceTest extends UnitTestCase
{
    protected ProductoService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ProductoService();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function test_obtener_ruta_imagen_retorna_url_absoluta(): void
    {
        // Given
        $nombreImagen = 'desinfectante_casa.png';

        // When
        $url = $this->service->obtenerRutaImagen($nombreImagen);

        // Then
        $this->assertStringContainsString('/images/productos/desinfectante_casa.png', $url);
        $this->assertStringStartsWith('http', $url);
    }

    /** @test */
    public function test_formatear_precio_devuelve_formato_peruano(): void
    {
        // When
        $result = $this->service->formatearPrecio(1250.50);

        // Then
        $this->assertEquals('S/ 1.250,50', $result);
    }

    /** @test */
    public function test_formatear_precio_con_decimales_redondea(): void
    {
        // When
        $result = $this->service->formatearPrecio(100.999);

        // Then
        $this->assertEquals('S/ 101,00', $result);
    }

    /** @test */
    public function test_obtener_categorias_oficiales_retorna_las_4_categorias(): void
    {
        // When
        $result = $this->service->obtenerCategoriasOficiales();

        // Then
        $this->assertCount(4, $result);
        $this->assertEquals([
            'Productos para la casa',
            'Productos para la cocina',
            'Productos para el baño',
            'Productos para la limpieza del suelo',
        ], $result);
    }

    /** @test */
    public function test_obtener_imagen_con_fallback_imagen_no_existe_retorna_placeholder(): void
    {
        // Given - mockear imagenExiste para que retorne false
        $this->service = Mockery::mock(ProductoService::class)->makePartial();
        $this->service->shouldReceive('imagenExiste')
            ->once()
            ->with('no_existe.png')
            ->andReturn(false);

        // When
        $result = $this->service->obtenerImagenConFallback('no_existe.png');

        // Then
        $this->assertStringContainsString('placeholder.png', $result);
    }

    /** @test */
    public function test_obtener_imagen_con_fallback_parametro_null_o_vacio(): void
    {
        // When
        $resultNull = $this->service->obtenerImagenConFallback(null);
        $resultEmpty = $this->service->obtenerImagenConFallback('');

        // Then
        $this->assertStringContainsString('placeholder.png', $resultNull);
        $this->assertStringContainsString('placeholder.png', $resultEmpty);
    }

    /** @test */
    public function test_obtener_imagen_con_fallback_imagen_existe(): void
    {
        // Given - mockear imagenExiste para que retorne true
        $this->service = Mockery::mock(ProductoService::class)->makePartial();
        $this->service->shouldReceive('imagenExiste')
            ->once()
            ->with('existe.png')
            ->andReturn(true);

        // When
        $result = $this->service->obtenerImagenConFallback('existe.png');

        // Then - debe retornar la URL real de la imagen
        $this->assertStringContainsString('/images/productos/existe.png', $result);
        $this->assertStringStartsWith('http', $result);
        $this->assertStringNotContainsString('placeholder', $result);
    }
}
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

    /** @test
     * CP-HU001-001
     * Obtener ruta de imagen (ProductoService::obtenerRutaImagen)
     * Unit
     * Given: Se cuenta con el nombre de archivo 'desinfectante_casa.png'.
     * When: Se solicita construir la ruta de la imagen.
     * Then: El sistema devuelve una URL completa que empieza con 'http' y contiene '/images/productos/desinfectante_casa.png'.
     */
    public function test_obtener_ruta_imagen_retorna_url_absoluta(): void
    {
        // Given: Se cuenta con el nombre de archivo 'desinfectante_casa.png'.
        $nombreImagen = 'desinfectante_casa.png';

        // When: Se solicita construir la ruta de la imagen.
        $url = $this->service->obtenerRutaImagen($nombreImagen);

        // Then: El sistema devuelve una URL completa que empieza con 'http' y contiene '/images/productos/desinfectante_casa.png'.
        $this->assertStringContainsString('/images/productos/desinfectante_casa.png', $url);
        $this->assertStringStartsWith('http', $url);
    }

    /** @test
     * CP-HU001-002
     * Formatear precio en moneda local (ProductoService::formatearPrecio)
     * Unit
     * Given: Se ingresa el monto numérico 1250.50.
     * When: Se solicita dar formato monetario al precio.
     * Then: El sistema devuelve 'S/ 1.250,50' cumpliendo con el formato de moneda peruana.
     */
    public function test_formatear_precio_devuelve_formato_peruano(): void
    {
        // Given: Se ingresa el monto numérico 1250.50.
        // When: Se solicita dar formato monetario al precio.
        $result = $this->service->formatearPrecio(1250.50);

        // Then: El sistema devuelve 'S/ 1.250,50' cumpliendo con el formato de moneda peruana.
        $this->assertEquals('S/ 1.250,50', $result);
    }

    /** @test
     * CP-HU001-003
     * Formatear precio con redondeo (ProductoService::formatearPrecio)
     * Unit
     * Given: Se ingresa el monto numérico 100.999.
     * When: Se solicita dar formato monetario al precio.
     * Then: El sistema devuelve 'S/ 101,00' redondeando correctamente a 2 decimales.
     */
    public function test_formatear_precio_con_decimales_redondea(): void
    {
        // Given: Se ingresa el monto numérico 100.999.
        // When: Se solicita dar formato monetario al precio.
        $result = $this->service->formatearPrecio(100.999);

        // Then: El sistema devuelve 'S/ 101,00' redondeando correctamente a 2 decimales.
        $this->assertEquals('S/ 101,00', $result);
    }

    /** @test
     * CP-HU001-004
     * Listar categorías oficiales (ProductoService::obtenerCategoriasOficiales)
     * Unit
     * Given: No se requieren datos de entrada previos.
     * When: Se solicita el listado de categorías oficiales.
     * Then: El sistema devuelve una lista con las 4 categorías exactas: casa, cocina, baño y limpieza del suelo.
     */
    public function test_obtener_categorias_oficiales_retorna_las_4_categorias(): void
    {
        // Given: No se requieren datos de entrada previos.
        // When: Se solicita el listado de categorías oficiales.
        $result = $this->service->obtenerCategoriasOficiales();

        // Then: El sistema devuelve una lista con las 4 categorías exactas: casa, cocina, baño y limpieza del suelo.
        $this->assertCount(4, $result);
        $this->assertEquals([
            'Productos para la casa',
            'Productos para la cocina',
            'Productos para el baño',
            'Productos para la limpieza del suelo',
        ], $result);
    }

    /** @test
     * CP-HU001-005
     * Obtener imagen con respaldo cuando no existe (ProductoService::obtenerImagenConFallback)
     * Unit
     * Given: Se simula que el archivo 'no_existe.png' no se encuentra guardado en el servidor.
     * When: Se solicita la ruta de imagen para 'no_existe.png'.
     * Then: El sistema devuelve automáticamente la URL de la imagen por defecto ('placeholder.png').
     */
    public function test_obtener_imagen_con_fallback_imagen_no_existe_retorna_placeholder(): void
    {
        // Given: Se simula que el archivo 'no_existe.png' no se encuentra guardado en el servidor.
        $this->service = Mockery::mock(ProductoService::class)->makePartial();
        $this->service->shouldReceive('imagenExiste')
            ->once()
            ->with('no_existe.png')
            ->andReturn(false);

        // When: Se solicita la ruta de imagen para 'no_existe.png'.
        $result = $this->service->obtenerImagenConFallback('no_existe.png');

        // Then: El sistema devuelve automáticamente la URL de la imagen por defecto ('placeholder.png').
        $this->assertStringContainsString('placeholder.png', $result);
    }

    /** @test
     * CP-HU001-006
     * Obtener imagen con respaldo ante valor nulo o vacío (ProductoService::obtenerImagenConFallback)
     * Unit
     * Given: Se proporcionan un valor nulo y una cadena vacía como parámetros de entrada.
     * When: Se solicita la ruta de imagen para ambos valores.
     * Then: El sistema devuelve la URL de la imagen por defecto ('placeholder.png') en ambos casos.
     */
    public function test_obtener_imagen_con_fallback_parametro_null_o_vacio(): void
    {
        // Given: Se proporcionan un valor nulo y una cadena vacía como parámetros de entrada.
        // When: Se solicita la ruta de imagen para ambos valores.
        $resultNull = $this->service->obtenerImagenConFallback(null);
        $resultEmpty = $this->service->obtenerImagenConFallback('');

        // Then: El sistema devuelve la URL de la imagen por defecto ('placeholder.png') en ambos casos.
        $this->assertStringContainsString('placeholder.png', $resultNull);
        $this->assertStringContainsString('placeholder.png', $resultEmpty);
    }

    /** @test
     * CP-HU001-007
     * Obtener imagen cuando el archivo existe (ProductoService::obtenerImagenConFallback)
     * Unit
     * Given: Se simula que el archivo 'existe.png' sí se encuentra en el servidor.
     * When: Se solicita la ruta de imagen para 'existe.png'.
     * Then: El sistema devuelve la URL real de la imagen sin recurrir a la imagen por defecto.
     */
    public function test_obtener_imagen_con_fallback_imagen_existe(): void
    {
        // Given: Se simula que el archivo 'existe.png' sí se encuentra en el servidor.
        $this->service = Mockery::mock(ProductoService::class)->makePartial();
        $this->service->shouldReceive('imagenExiste')
            ->once()
            ->with('existe.png')
            ->andReturn(true);

        // When: Se solicita la ruta de imagen para 'existe.png'.
        $result = $this->service->obtenerImagenConFallback('existe.png');

        // Then: El sistema devuelve la URL real de la imagen sin recurrir a la imagen por defecto.
        $this->assertStringContainsString('/images/productos/existe.png', $result);
        $this->assertStringStartsWith('http', $result);
        $this->assertStringNotContainsString('placeholder', $result);
    }
}
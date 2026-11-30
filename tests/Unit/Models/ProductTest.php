<?php

/**
 * HU-001: Página Principal de Productos (Catálogo estilo AliExpress)
 * Pruebas unitarias PURAS del modelo Product - Accessors y Scopes (sin BD, con Mockery)
 */

namespace Tests\Unit\Models;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Mockery;
use Tests\Unit\UnitTestCase;

class ProductTest extends UnitTestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // ===== ACCESSORS =====

    /** @test
     * CP-HU001-008
     * Obtener precio de venta con oferta (Product::precio_venta)
     * Unit
     * Given: Existe un producto con precio normal de 100.00 y precio de oferta de 80.00.
     * When: Se consulta el precio de venta del producto.
     * Then: El sistema devuelve 80.00 (prioriza el precio de oferta).
     */
    public function test_precio_venta_accessor_retorna_precio_oferta_cuando_existe(): void
    {
        // Given: Existe un producto con precio normal de 100.00 y precio de oferta de 80.00.
        $product = new Product(['precio' => 100.00, 'precio_oferta' => 80.00]);

        // When: Se consulta el precio de venta del producto.
        $result = $product->precio_venta;

        // Then: El sistema devuelve 80.00 (prioriza el precio de oferta).
        $this->assertEquals(80.00, $result);
    }

    /** @test
     * CP-HU001-009
     * Obtener precio de venta sin oferta (Product::precio_venta)
     * Unit
     * Given: Existe un producto con precio normal de 100.00 y sin precio de oferta asignado.
     * When: Se consulta el precio de venta del producto.
     * Then: El sistema devuelve 100.00 (retorna el precio normal).
     */
    public function test_precio_venta_accessor_retorna_precio_normal_cuando_no_hay_oferta(): void
    {
        // Given: Existe un producto con precio normal de 100.00 y sin precio de oferta asignado.
        $product = new Product(['precio' => 100.00, 'precio_oferta' => null]);

        // When: Se consulta el precio de venta del producto.
        $result = $product->precio_venta;

        // Then: El sistema devuelve 100.00 (retorna el precio normal).
        $this->assertEquals(100.00, $result);
    }

    /** @test
     * CP-HU001-010
     * Validar existencia de oferta (Product::tiene_oferta)
     * Unit
     * Given: Existe un producto con precio normal de 100.00 y precio de oferta de 75.00.
     * When: Se verifica si el producto tiene una oferta vigente.
     * Then: El sistema devuelve verdadero (true).
     */
    public function test_tiene_oferta_accessor_retorna_true_cuando_oferta_es_menor_a_precio(): void
    {
        // Given: Existe un producto con precio normal de 100.00 y precio de oferta de 75.00.
        $product = new Product(['precio' => 100.00, 'precio_oferta' => 75.00]);

        // When: Se verifica si el producto tiene una oferta vigente.
        $result = $product->tiene_oferta;

        // Then: El sistema devuelve verdadero (true).
        $this->assertTrue($result);
    }

    /** @test
     * CP-HU001-011
     * Validar ausencia de oferta nula (Product::tiene_oferta)
     * Unit
     * Given: Existe un producto con precio normal de 100.00 y sin precio de oferta asignado.
     * When: Se verifica si el producto tiene una oferta vigente.
     * Then: El sistema devuelve falso (false).
     */
    public function test_tiene_oferta_accessor_retorna_false_cuando_oferta_es_nula(): void
    {
        // Given: Existe un producto con precio normal de 100.00 y sin precio de oferta asignado.
        $product = new Product(['precio' => 100.00, 'precio_oferta' => null]);

        // When: Se verifica si el producto tiene una oferta vigente.
        $result = $product->tiene_oferta;

        // Then: El sistema devuelve falso (false).
        $this->assertFalse($result);
    }

    /** @test
     * CP-HU001-012
     * Validar oferta inválida mayor o igual al precio (Product::tiene_oferta)
     * Unit
     * Given: Existen productos con precio normal de 100.00 y precios de oferta de 100.00 (igual) y 120.00 (mayor).
     * When: Se verifica si los productos tienen una oferta vigente.
     * Then: El sistema devuelve falso (false) en ambos casos.
     */
    public function test_tiene_oferta_accessor_retorna_false_cuando_oferta_es_igual_o_mayor_a_precio(): void
    {
        // Given: Existen productos con precio normal de 100.00 y precios de oferta de 100.00 (igual) y 120.00 (mayor).
        $product1 = new Product(['precio' => 100.00, 'precio_oferta' => 100.00]);
        $product2 = new Product(['precio' => 100.00, 'precio_oferta' => 120.00]);

        // When / Then: Se verifica si los productos tienen una oferta vigente.
        $this->assertFalse($product1->tiene_oferta);
        $this->assertFalse($product2->tiene_oferta);
    }

    /** @test
     * CP-HU001-013
     * Calcular porcentaje de descuento exacto (Product::porcentaje_descuento)
     * Unit
     * Given: Existe un producto con precio normal de 100.00 y precio de oferta de 75.00.
     * When: Se consulta el porcentaje de descuento del producto.
     * Then: El sistema calcula y devuelve 25.
     */
    public function test_porcentaje_descuento_accessor_calcula_correctamente(): void
    {
        // Given: Existe un producto con precio normal de 100.00 y precio de oferta de 75.00.
        $product = new Product(['precio' => 100.00, 'precio_oferta' => 75.00]);

        // When: Se consulta el porcentaje de descuento del producto.
        $result = $product->porcentaje_descuento;

        // Then: El sistema calcula y devuelve 25.
        $this->assertEquals(25, $result);
    }

    /** @test
     * CP-HU001-014
     * Calcular porcentaje de descuento con redondeo (Product::porcentaje_descuento)
     * Unit
     * Given: Existe un producto con precio normal de 100.00 y precio de oferta de 33.33.
     * When: Se consulta el porcentaje de descuento del producto.
     * Then: El sistema calcula y devuelve 67 aplicando el redondeo correcto.
     */
    public function test_porcentaje_descuento_accessor_redondea_correctamente(): void
    {
        // Given: Existe un producto con precio normal de 100.00 y precio de oferta de 33.33.
        $product = new Product(['precio' => 100.00, 'precio_oferta' => 33.33]);

        // When: Se consulta el porcentaje de descuento del producto.
        $result = $product->porcentaje_descuento;

        // Then: El sistema calcula y devuelve 67 aplicando el redondeo correcto.
        $this->assertEquals(67, $result); // round(66.67) = 67
    }

    /** @test
     * CP-HU001-015
     * Calcular porcentaje sin oferta (Product::porcentaje_descuento)
     * Unit
     * Given: Existe un producto con precio normal de 100.00 y sin precio de oferta asignado.
     * When: Se consulta el porcentaje de descuento del producto.
     * Then: El sistema devuelve 0.
     */
    public function test_porcentaje_descuento_accessor_retorna_cero_sin_oferta(): void
    {
        // Given: Existe un producto con precio normal de 100.00 y sin precio de oferta asignado.
        $product = new Product(['precio' => 100.00, 'precio_oferta' => null]);

        // When: Se consulta el porcentaje de descuento del producto.
        $result = $product->porcentaje_descuento;

        // Then: El sistema devuelve 0.
        $this->assertEquals(0, $result);
    }

    /** @test
     * CP-HU001-016
     * Obtener URL web de imagen del producto (Product::imagen_url)
     * Unit
     * Given: Existe un producto con el archivo de imagen 'producto_test.png'.
     * When: Se consulta la dirección web de la imagen del producto.
     * Then: El sistema devuelve una URL completa que contiene '/images/productos/producto_test.png'.
     */
    public function test_imagen_url_accessor_genera_url_absoluta_con_asset(): void
    {
        // Given: Existe un producto con el archivo de imagen 'producto_test.png'.
        $product = new Product(['imagen' => 'producto_test.png']);

        // When: Se consulta la dirección web de la imagen del producto.
        $result = $product->imagen_url;

        // Then: El sistema devuelve una URL completa que contiene '/images/productos/producto_test.png'.
        $this->assertStringContainsString('/images/productos/producto_test.png', $result);
        $this->assertStringStartsWith('http', $result);
    }

    // ===== SCOPES (testeados via Builder mock) =====

    /** @test
     * CP-HU001-017
     * Filtro interno por categoría (Product::scopeCategoria)
     * Unit
     * Given: Se prepara el constructor de consultas de productos.
     * When: Se aplica el filtro interno buscando 'Productos para la casa'.
     * Then: La consulta recibe la condición exacta para filtrar por la categoría 'Productos para la casa'.
     */
    public function test_scope_categoria_aplica_where_exacto(): void
    {
        // Given: Se prepara el constructor de consultas de productos.
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('categoria', 'Productos para la casa')
            ->andReturnSelf();

        // When: Se aplica el filtro interno buscando 'Productos para la casa'.
        $product = new Product();
        $result = $product->scopeCategoria($mockQuery, 'Productos para la casa');

        // Then: La consulta recibe la condición exacta para filtrar por la categoría 'Productos para la casa'.
        $this->assertSame($mockQuery, $result);
    }

    /** @test
     * CP-HU001-018
     * Filtro interno de productos activos (Product::scopeActivos)
     * Unit
     * Given: Se prepara el constructor de consultas de productos.
     * When: Se aplica el filtro interno de productos activos.
     * Then: La consulta recibe la condición para filtrar únicamente productos en estado activo.
     */
    public function test_scope_activos_aplica_where_activo_true(): void
    {
        // Given: Se prepara el constructor de consultas de productos.
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('activo', true)
            ->andReturnSelf();

        // When: Se aplica el filtro interno de productos activos.
        $product = new Product();
        $result = $product->scopeActivos($mockQuery);

        // Then: La consulta recibe la condición para filtrar únicamente productos en estado activo.
        $this->assertSame($mockQuery, $result);
    }

    /** @test
     * CP-HU001-019
     * Filtro interno de búsqueda por texto (Product::scopeBuscar)
     * Unit
     * Given: Se prepara el constructor de consultas de productos.
     * When: Se aplica el filtro interno de búsqueda con el término 'desinfectante'.
     * Then: La consulta recibe una condición agrupada para buscar coincidencias parciales en nombre o descripción.
     */
    public function test_scope_buscar_aplica_where_like_en_nombre_o_descripcion(): void
    {
        // Given: Se prepara el constructor de consultas de productos.
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with(Mockery::type('Closure'))
            ->andReturnSelf();

        // When: Se aplica el filtro interno de búsqueda con el término 'desinfectante'.
        $product = new Product();
        $result = $product->scopeBuscar($mockQuery, 'desinfectante');

        // Then: La consulta recibe una condición agrupada para buscar coincidencias parciales en nombre o descripción.
        $this->assertSame($mockQuery, $result);
    }

    // ===== CONSTANTES =====

    /** @test
     * CP-HU001-020
     * Constante de categorías oficiales (Product::CATEGORIAS_OFICIALES)
     * Unit
     * Given: Se consulta la constante definida en el modelo de productos.
     * When: Se accede al listado fijo de categorías oficiales.
     * Then: El sistema devuelve el arreglo con las 4 categorías exactas.
     */
    public function test_categorias_oficiales_constante_contiene_las_4_categorias_exactas(): void
    {
        // Given: Se consulta la constante definida en el modelo de productos.
        // When: Se accede al listado fijo de categorías oficiales.
        $result = Product::CATEGORIAS_OFICIALES;

        // Then: El sistema devuelve el arreglo con las 4 categorías exactas.
        $this->assertCount(4, $result);
        $this->assertEquals([
            'Productos para la casa',
            'Productos para la cocina',
            'Productos para el baño',
            'Productos para la limpieza del suelo',
        ], $result);
    }

    // ===== MÉTODOS DE STOCK (HU-003) =====

    /** @test
     * CP-HU001-021
     * Verificar disponibilidad de stock suficiente (Product::hasStock)
     * Unit
     * Given: Existe un producto con 10 unidades en inventario.
     * When: Se consulta si hay stock disponible para 5 y para 10 unidades.
     * Then: El sistema devuelve verdadero (true) en ambos casos.
     */
    public function test_has_stock_retorna_true_cuando_stock_es_suficiente(): void
    {
        // Given: Existe un producto con 10 unidades en inventario.
        $product = new Product(['stock' => 10]);

        // When / Then: Se consulta si hay stock disponible para 5 y para 10 unidades.
        $this->assertTrue($product->hasStock(5));
        $this->assertTrue($product->hasStock(10)); // exacto
    }

    /** @test
     * CP-HU001-022
     * Verificar falta de stock disponible (Product::hasStock)
     * Unit
     * Given: Existe un producto con 10 unidades en inventario.
     * When: Se consulta si hay stock disponible para 15 unidades.
     * Then: El sistema devuelve falso (false).
     */
    public function test_has_stock_retorna_false_cuando_stock_es_insuficiente(): void
    {
        // Given: Existe un producto con 10 unidades en inventario.
        $product = new Product(['stock' => 10]);

        // When: Se consulta si hay stock disponible para 15 unidades.
        $result = $product->hasStock(15);

        // Then: El sistema devuelve falso (false).
        $this->assertFalse($result);
    }

    /** @test
     * CP-HU001-023
     * Descontar stock con inventario suficiente (Product::decreaseStock)
     * Unit
     * Given: Se simula un producto con 10 unidades en inventario.
     * When: Se ejecuta el descuento de 3 unidades en el stock del producto.
     * Then: El sistema devuelve verdadero (true) y ejecuta la reducción de 3 unidades en el inventario.
     */
    public function test_decrease_stock_retorna_true_y_decrementa_cuando_hay_stock(): void
    {
        // Given: Se simula un producto con 10 unidades en inventario.
        $product = Mockery::mock(Product::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $product->stock = 10;

        $product->shouldReceive('decrement')
            ->once()
            ->with('stock', 3);

        // When: Se ejecuta el descuento de 3 unidades en el stock del producto.
        $result = $product->decreaseStock(3);

        // Then: El sistema devuelve verdadero (true) y ejecuta la reducción de 3 unidades en el inventario.
        $this->assertTrue($result);
    }

    /** @test
     * CP-HU001-024
     * Impedir descuento de stock cuando es insuficiente (Product::decreaseStock)
     * Unit
     * Given: Existe un producto con solo 5 unidades en inventario.
     * When: Se intenta descontar 10 unidades del stock del producto.
     * Then: El sistema devuelve falso (false) y no realiza ningún descuento.
     */
    public function test_decrease_stock_retorna_false_y_no_decrementa_cuando_no_hay_stock(): void
    {
        // Given: Existe un producto con solo 5 unidades en inventario.
        $product = new Product(['stock' => 5]);

        // When: Se intenta descontar 10 unidades del stock del producto.
        $result = $product->decreaseStock(10);

        // Then: El sistema devuelve falso (false) y no realiza ningún descuento.
        $this->assertFalse($result);
    }

    /** @test
     * CP-HU001-025
     * Incrementar stock del producto (Product::increaseStock)
     * Unit
     * Given: Se simula un producto con 5 unidades en inventario.
     * When: Se ejecuta el incremento de 3 unidades en el stock del producto.
     * Then: El sistema ejecuta el aumento de 3 unidades en el inventario.
     */
    public function test_increase_stock_incrementa_stock(): void
    {
        // Given: Se simula un producto con 5 unidades en inventario.
        $product = Mockery::mock(Product::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $product->stock = 5;

        $product->shouldReceive('increment')
            ->once()
            ->with('stock', 3);

        // When: Se ejecuta el incremento de 3 unidades en el stock del producto.
        $product->increaseStock(3);

        // Then: El sistema ejecuta el aumento de 3 unidades en el inventario.
        $this->assertTrue(true);
    }
}
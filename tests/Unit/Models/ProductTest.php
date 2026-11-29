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

    /** @test */
    public function test_precio_venta_accessor_retorna_precio_oferta_cuando_existe(): void
    {
        // Given
        $product = new Product(['precio' => 100.00, 'precio_oferta' => 80.00]);

        // When
        $result = $product->precio_venta;

        // Then
        $this->assertEquals(80.00, $result);
    }

    /** @test */
    public function test_precio_venta_accessor_retorna_precio_normal_cuando_no_hay_oferta(): void
    {
        // Given
        $product = new Product(['precio' => 100.00, 'precio_oferta' => null]);

        // When
        $result = $product->precio_venta;

        // Then
        $this->assertEquals(100.00, $result);
    }

    /** @test */
    public function test_tiene_oferta_accessor_retorna_true_cuando_oferta_es_menor_a_precio(): void
    {
        // Given
        $product = new Product(['precio' => 100.00, 'precio_oferta' => 75.00]);

        // When
        $result = $product->tiene_oferta;

        // Then
        $this->assertTrue($result);
    }

    /** @test */
    public function test_tiene_oferta_accessor_retorna_false_cuando_oferta_es_nula(): void
    {
        // Given
        $product = new Product(['precio' => 100.00, 'precio_oferta' => null]);

        // When
        $result = $product->tiene_oferta;

        // Then
        $this->assertFalse($result);
    }

    /** @test */
    public function test_tiene_oferta_accessor_retorna_false_cuando_oferta_es_igual_o_mayor_a_precio(): void
    {
        // Given - oferta igual a precio
        $product1 = new Product(['precio' => 100.00, 'precio_oferta' => 100.00]);
        // Given - oferta mayor a precio
        $product2 = new Product(['precio' => 100.00, 'precio_oferta' => 120.00]);

        // When / Then
        $this->assertFalse($product1->tiene_oferta);
        $this->assertFalse($product2->tiene_oferta);
    }

    /** @test */
    public function test_porcentaje_descuento_accessor_calcula_correctamente(): void
    {
        // Given
        $product = new Product(['precio' => 100.00, 'precio_oferta' => 75.00]);

        // When
        $result = $product->porcentaje_descuento;

        // Then
        $this->assertEquals(25, $result);
    }

    /** @test */
    public function test_porcentaje_descuento_accessor_redondea_correctamente(): void
    {
        // Given - 66.67% debe redondear a 67
        $product = new Product(['precio' => 100.00, 'precio_oferta' => 33.33]);

        // When
        $result = $product->porcentaje_descuento;

        // Then
        $this->assertEquals(67, $result); // round(66.67) = 67
    }

    /** @test */
    public function test_porcentaje_descuento_accessor_retorna_cero_sin_oferta(): void
    {
        // Given
        $product = new Product(['precio' => 100.00, 'precio_oferta' => null]);

        // When
        $result = $product->porcentaje_descuento;

        // Then
        $this->assertEquals(0, $result);
    }

    /** @test */
    public function test_imagen_url_accessor_genera_url_absoluta_con_asset(): void
    {
        // Given
        $product = new Product(['imagen' => 'producto_test.png']);

        // When
        $result = $product->imagen_url;

        // Then
        $this->assertStringContainsString('/images/productos/producto_test.png', $result);
        $this->assertStringStartsWith('http', $result);
    }

    // ===== SCOPES (testeados via Builder mock) =====

    /** @test */
    public function test_scope_categoria_aplica_where_exacto(): void
    {
        // Given
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('categoria', 'Productos para la casa')
            ->andReturnSelf();

        // When - llamar scope en instancia del modelo
        $product = new Product();
        $result = $product->scopeCategoria($mockQuery, 'Productos para la casa');

        // Then
        $this->assertSame($mockQuery, $result);
    }

    /** @test */
    public function test_scope_activos_aplica_where_activo_true(): void
    {
        // Given
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with('activo', true)
            ->andReturnSelf();

        // When
        $product = new Product();
        $result = $product->scopeActivos($mockQuery);

        // Then
        $this->assertSame($mockQuery, $result);
    }

    /** @test */
    public function test_scope_buscar_aplica_where_like_en_nombre_o_descripcion(): void
    {
        // Given
        $mockQuery = Mockery::mock(Builder::class);

        $mockQuery->shouldReceive('where')
            ->once()
            ->with(Mockery::type('Closure'))
            ->andReturnSelf();

        // When
        $product = new Product();
        $result = $product->scopeBuscar($mockQuery, 'desinfectante');

        // Then
        $this->assertSame($mockQuery, $result);
    }

    // ===== CONSTANTES =====

    /** @test */
    public function test_categorias_oficiales_constante_contiene_las_4_categorias_exactas(): void
    {
        // When
        $result = Product::CATEGORIAS_OFICIALES;

        // Then
        $this->assertCount(4, $result);
        $this->assertEquals([
            'Productos para la casa',
            'Productos para la cocina',
            'Productos para el baño',
            'Productos para la limpieza del suelo',
        ], $result);
    }

    // ===== MÉTODOS DE STOCK (HU-003) =====

    /** @test */
    public function test_has_stock_retorna_true_cuando_stock_es_suficiente(): void
    {
        // Given
        $product = new Product(['stock' => 10]);

        // When / Then
        $this->assertTrue($product->hasStock(5));
        $this->assertTrue($product->hasStock(10)); // exacto
    }

    /** @test */
    public function test_has_stock_retorna_false_cuando_stock_es_insuficiente(): void
    {
        // Given
        $product = new Product(['stock' => 10]);

        // When
        $result = $product->hasStock(15);

        // Then
        $this->assertFalse($result);
    }

    /** @test */
    public function test_decrease_stock_retorna_true_y_decrementa_cuando_hay_stock(): void
    {
        // Given
        $product = Mockery::mock(Product::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $product->stock = 10;

        $product->shouldReceive('decrement')
            ->once()
            ->with('stock', 3);

        // When
        $result = $product->decreaseStock(3);

        // Then
        $this->assertTrue($result);
    }

    /** @test */
    public function test_decrease_stock_retorna_false_y_no_decrementa_cuando_no_hay_stock(): void
    {
        // Given
        $product = new Product(['stock' => 5]);

        // When
        $result = $product->decreaseStock(10);

        // Then
        $this->assertFalse($result);
    }

    /** @test */
    public function test_increase_stock_incrementa_stock(): void
    {
        // Given
        $product = Mockery::mock(Product::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $product->stock = 5;

        $product->shouldReceive('increment')
            ->once()
            ->with('stock', 3);

        // When
        $product->increaseStock(3);

        // Then - verificado por mock
        $this->assertTrue(true);
    }
}
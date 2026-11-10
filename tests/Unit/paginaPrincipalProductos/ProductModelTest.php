<?php

/**
 * HU-001: Página Principal de Productos (Catálogo estilo AliExpress)
 * Pruebas unitarias del modelo Product
 */

namespace Tests\Unit\paginaPrincipalProductos;

use App\Models\Product;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    /**
     * Caso de prueba CP-0001: Verificar que precio_venta retorna el precio de oferta cuando existe
     * Tipo: Unitaria (AAA) - Product::precio_venta accessor
     */
    public function test_retorna_precio_venta_con_oferta(): void
    {
        // Given: un producto con precio normal y precio de oferta
        $producto = Product::factory()->create([
            'precio' => 100.00,
            'precio_oferta' => 80.00,
            'activo' => true,
        ]);

        // When: se obtiene el precio de venta
        $precioVenta = $producto->precio_venta;

        // Then: debe retornar el precio de oferta (80.00)
        $this->assertEquals(80.00, $precioVenta);
    }

    /**
     * Caso de prueba CP-0002: Verificar que precio_venta retorna el precio normal cuando no hay oferta
     * Tipo: Unitaria (AAA) - Product::precio_venta accessor
     */
    public function test_retorna_precio_normal_sin_oferta(): void
    {
        // Given: un producto sin precio de oferta
        $producto = Product::factory()->create([
            'precio' => 100.00,
            'precio_oferta' => null,
            'activo' => true,
        ]);

        // When: se obtiene el precio de venta
        $precioVenta = $producto->precio_venta;

        // Then: debe retornar el precio normal (100.00)
        $this->assertEquals(100.00, $precioVenta);
    }

    /**
     * Caso de prueba CP-0003: Verificar que tiene_oferta retorna true cuando precio_oferta < precio
     * Tipo: Unitaria (AAA) - Product::tiene_oferta accessor
     */
    public function test_indica_tiene_oferta_cuando_precio_oferta_es_menor(): void
    {
        // Given: un producto con oferta válida
        $producto = Product::factory()->create([
            'precio' => 100.00,
            'precio_oferta' => 75.00,
            'activo' => true,
        ]);

        // When: se verifica si tiene oferta
        $tieneOferta = $producto->tiene_oferta;

        // Then: debe retornar true
        $this->assertTrue($tieneOferta);
    }

    /**
     * Caso de prueba CP-0004: Verificar que tiene_oferta retorna false cuando precio_oferta es nulo
     * Tipo: Unitaria (AAA) - Product::tiene_oferta accessor
     */
    public function test_indica_no_tiene_oferta_cuando_precio_oferta_es_nulo(): void
    {
        // Given: un producto sin oferta
        $producto = Product::factory()->create([
            'precio' => 100.00,
            'precio_oferta' => null,
            'activo' => true,
        ]);

        // When: se verifica si tiene oferta
        $tieneOferta = $producto->tiene_oferta;

        // Then: debe retornar false
        $this->assertFalse($tieneOferta);
    }

    /**
     * Caso de prueba CP-0005: Verificar cálculo correcto de porcentaje de descuento
     * Tipo: Unitaria (AAA) - Product::porcentaje_descuento accessor
     */
    public function test_calcula_porcentaje_descuento_correctamente(): void
    {
        // Given: un producto con 25% de descuento
        $producto = Product::factory()->create([
            'precio' => 100.00,
            'precio_oferta' => 75.00,
            'activo' => true,
        ]);

        // When: se obtiene el porcentaje de descuento
        $porcentaje = $producto->porcentaje_descuento;

        // Then: debe ser 25%
        $this->assertEquals(25, $porcentaje);
    }

    /**
     * Caso de prueba CP-0006: Verificar que retorna 0% cuando no hay oferta
     * Tipo: Unitaria (AAA) - Product::porcentaje_descuento accessor
     */
    public function test_retorna_cero_porcentaje_si_no_hay_oferta(): void
    {
        // Given: un producto sin oferta
        $producto = Product::factory()->create([
            'precio' => 100.00,
            'precio_oferta' => null,
            'activo' => true,
        ]);

        // When: se obtiene el porcentaje de descuento
        $porcentaje = $producto->porcentaje_descuento;

        // Then: debe ser 0%
        $this->assertEquals(0, $porcentaje);
    }

    /**
     * Caso de prueba CP-0007: Verificar que imagen_url usa el helper asset() correctamente
     * Tipo: Unitaria (AAA) - Product::imagen_url accessor
     */
    public function test_genera_url_imagen_con_asset_helper(): void
    {
        // Given: un producto con imagen
        $producto = Product::factory()->create([
            'imagen' => 'producto_test.png',
            'activo' => true,
        ]);

        // When: se obtiene la URL de la imagen
        $url = $producto->imagen_url;

        // Then: debe usar el helper asset() apuntando a public/images/productos/
        $this->assertStringContainsString('/images/productos/producto_test.png', $url);
        $this->assertStringStartsWith('http', $url);
    }

    /**
     * Caso de prueba CP-0008: Verificar que scope categoria filtra correctamente
     * Tipo: Unitaria (AAA) - Product::scopeCategoria()
     */
    public function test_scope_categoria_filtra_correctamente(): void
    {
        // Given: productos en diferentes categorías
        Product::factory()->create(['categoria' => 'Productos para la casa', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la cocina', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la casa', 'activo' => true]);

        // When: se filtra por "Productos para la casa"
        $productosCasa = Product::activos()->categoria('Productos para la casa')->get();

        // Then: solo debe retornar productos de esa categoría
        $this->assertCount(2, $productosCasa);
        $this->assertTrue($productosCasa->every(fn($p) => $p->categoria === 'Productos para la casa'));
    }

    /**
     * Caso de prueba CP-0009: Verificar que scope activos excluye productos inactivos
     * Tipo: Unitaria (AAA) - Product::scopeActivos()
     */
    public function test_scope_activos_excluye_inactivos(): void
    {
        // Given: productos activos e inactivos
        Product::factory()->create(['activo' => true]);
        Product::factory()->create(['activo' => false]);

        // When: se consulta solo activos
        $activos = Product::activos()->get();

        // Then: solo debe retornar los activos
        $this->assertCount(1, $activos);
        $this->assertTrue($activos->first()->activo);
    }

    /**
     * Caso de prueba CP-0010: Verificar que scope buscar filtra por nombre y descripción
     * Tipo: Unitaria (AAA) - Product::scopeBuscar()
     */
    public function test_scope_buscar_filtra_por_nombre_y_descripcion(): void
    {
        // Given: productos con diferentes nombres
        Product::factory()->create(['nombre' => 'Desinfectante Multiusos', 'activo' => true]);
        Product::factory()->create(['nombre' => 'Limpiavidrios Cristal', 'activo' => true]);
        Product::factory()->create(['nombre' => 'Jabón Líquido', 'activo' => true]);

        // When: se busca "desinfectante"
        $resultados = Product::activos()->buscar('desinfectante')->get();

        // Then: debe encontrar el producto que contiene el término
        $this->assertCount(1, $resultados);
        $this->assertStringContainsString('Desinfectante', $resultados->first()->nombre);
    }

    /**
     * Caso de prueba CP-0011: Verificar que las categorías oficiales son exactamente 4
     * Tipo: Unitaria (AAA) - Product::CATEGORIAS_OFICIALES constant
     */
    public function test_categorias_oficiales_son_las_4_esperadas(): void
    {
        // Given: el modelo Product
        // When: se obtienen las categorías oficiales
        $categorias = Product::CATEGORIAS_OFICIALES;

        // Then: deben ser exactamente las 4 categorías oficiales de CColcas
        $this->assertCount(4, $categorias);
        $this->assertEquals([
            'Productos para la casa',
            'Productos para la cocina',
            'Productos para el baño',
            'Productos para la limpieza del suelo',
        ], $categorias);
    }
}
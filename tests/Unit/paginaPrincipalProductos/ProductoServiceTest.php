<?php

/**
 * HU-001: Página Principal de Productos (Catálogo estilo AliExpress)
 * Pruebas unitarias del servicio ProductoService
 */

namespace Tests\Unit\paginaPrincipalProductos;

use App\Models\Product;
use App\Services\ProductoService;
use Tests\TestCase;

class ProductoServiceTest extends TestCase
{
    protected ProductoService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ProductoService();
    }

    /**
     * Caso de prueba CP-0001: Verificar que obtenerRutaImagen usa asset() correctamente
     * Tipo: Unitaria (AAA) - ProductoService::obtenerRutaImagen
     * Given: $nombre = 'desinfectante_casa.png'
     * When: Se invoca ProductoService::obtenerRutaImagen()
     * Then: Retorna la URL con asset('images/productos/desinfectante_casa.png')
     */
    public function test_obtener_ruta_imagen_usando_asset(): void
    {
        // Given: un nombre de imagen
        $nombreImagen = 'desinfectante_casa.png';

        // When: se invoca obtenerRutaImagen
        $url = $this->service->obtenerRutaImagen($nombreImagen);

        // Then: retorna la URL con asset() apuntando a public/images/productos/
        $this->assertStringContainsString('/images/productos/desinfectante_casa.png', $url);
        $this->assertStringStartsWith('http', $url);
    }

    /**
     * Caso de prueba CP-0002: Verificar filtrado por categoría retorna solo productos de esa categoría
     * Tipo: Unitaria (AAA) - ProductoService::filtrarPorCategoria
     * Given: $categoria = 'Productos para la cocina'
     * When: Se ejecuta la consulta Eloquent en ProductoService
     * Then: Retorna colección de modelos Product pertenecientes solo a cocina
     */
    public function test_filtrar_por_categoria_retorna_solo_productos_de_esa_categoria(): void
    {
        // Given: productos en diferentes categorías
        Product::factory()->create(['categoria' => 'Productos para la cocina', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la cocina', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la casa', 'activo' => true]);

        // When: se filtra por "Productos para la cocina"
        $resultado = $this->service->filtrarPorCategoria('Productos para la cocina', 10);

        // Then: retorna colección paginada solo con productos de cocina
        $this->assertCount(2, $resultado->items());
        $this->assertTrue(collect($resultado->items())->every(fn($p) => $p->categoria === 'Productos para la cocina'));
    }

    /**
     * Caso de prueba CP-0003: Verificar que categoría inválida retorna todos los productos (fallback)
     * Tipo: Unitaria (AAA) - ProductoService::filtrarPorCategoria
     */
    public function test_filtrar_por_categoria_invalida_retorna_todos(): void
    {
        // Given: productos en diferentes categorías
        Product::factory()->create(['categoria' => 'Productos para la cocina', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la casa', 'activo' => true]);

        // When: se filtra por una categoría que no existe
        $resultado = $this->service->filtrarPorCategoria('Categoria Inexistente', 10);

        // Then: retorna todos los productos (fallback a obtenerTodos)
        $this->assertCount(2, $resultado->items());
    }

    /**
     * Caso de prueba CP-0004: Verificar búsqueda por término en nombre y descripción
     * Tipo: Unitaria (AAA) - ProductoService::buscar
     */
    public function test_buscar_filtra_por_termino_en_nombre_y_descripcion(): void
    {
        // Given: productos con diferentes nombres
        Product::factory()->create(['nombre' => 'Desinfectante Multiusos', 'activo' => true]);
        Product::factory()->create(['nombre' => 'Limpiavidrios', 'activo' => true]);
        Product::factory()->create(['nombre' => 'Desinfectante Baños', 'activo' => true]);

        // When: se busca "desinfectante"
        $resultado = $this->service->buscar('desinfectante', 10);

        // Then: retorna productos que contienen el término
        $this->assertCount(2, $resultado->items());
        $this->assertTrue(collect($resultado->items())->every(fn($p) =>
            stripos($p->nombre, 'desinfectante') !== false ||
            stripos($p->descripcion, 'desinfectante') !== false
        ));
    }

    /**
     * Caso de prueba CP-0005: Verificar búsqueda combinada con filtro de categoría
     * Tipo: Unitaria (AAA) - ProductoService::buscarEnCategoria
     */
    public function test_buscar_en_categoria_combinan_filtros(): void
    {
        // Given: productos en diferentes categorías con nombres similares
        Product::factory()->create(['categoria' => 'Productos para la cocina', 'nombre' => 'Desinfectante Cocina', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la casa', 'nombre' => 'Desinfectante Casa', 'activo' => true]);

        // When: se busca "desinfectante" en "Productos para la cocina"
        $resultado = $this->service->buscarEnCategoria('desinfectante', 'Productos para la cocina', 10);

        // Then: solo retorna el de cocina
        $this->assertCount(1, $resultado->items());
        $this->assertEquals('Productos para la cocina', collect($resultado->items())->first()->categoria);
    }

    /**
     * Caso de prueba CP-0006: Verificar que obtenerDestacados retorna solo productos marcados como destacados
     * Tipo: Unitaria (AAA) - ProductoService::obtenerDestacados
     */
    public function test_obtener_destacados_retorna_solo_productos_destacados(): void
    {
        // Given: productos destacados y no destacados
        Product::factory()->create(['destacado' => true, 'activo' => true]);
        Product::factory()->create(['destacado' => true, 'activo' => true]);
        Product::factory()->create(['destacado' => false, 'activo' => true]);

        // When: se obtienen los destacados
        $destacados = $this->service->obtenerDestacados(5);

        // Then: solo retorna los marcados como destacados
        $this->assertCount(2, $destacados);
        $this->assertTrue($destacados->every(fn($p) => $p->destacado === true));
    }

    /**
     * Caso de prueba CP-0007: Verificar conteo correcto de productos por categoría
     * Tipo: Unitaria (AAA) - ProductoService::obtenerConteoPorCategoria
     */
    public function test_obtener_conteo_por_categoria_retorna_array_con_contadores(): void
    {
        // Given: productos distribuidos en categorías
        Product::factory()->count(3)->create(['categoria' => 'Productos para la casa', 'activo' => true]);
        Product::factory()->count(2)->create(['categoria' => 'Productos para la cocina', 'activo' => true]);
        Product::factory()->count(1)->create(['categoria' => 'Productos para el baño', 'activo' => true]);
        // Productos para la limpieza del suelo: 0

        // When: se obtiene el conteo por categoría
        $conteos = $this->service->obtenerConteoPorCategoria();

        // Then: retorna array con conteo correcto por cada categoría oficial
        $this->assertEquals(3, $conteos['Productos para la casa']);
        $this->assertEquals(2, $conteos['Productos para la cocina']);
        $this->assertEquals(1, $conteos['Productos para el baño']);
        $this->assertEquals(0, $conteos['Productos para la limpieza del suelo']);
    }

    /**
     * Caso de prueba CP-0008: Verificar que obtenerCategoriasOficiales retorna las 4 categorías
     * Tipo: Unitaria (AAA) - ProductoService::obtenerCategoriasOficiales
     */
    public function test_obtener_categorias_oficiales_retorna_las_4_categorias(): void
    {
        // Given: el servicio
        // When: se obtienen las categorías oficiales
        $categorias = $this->service->obtenerCategoriasOficiales();

        // Then: son exactamente las 4 categorías de CColcas
        $this->assertCount(4, $categorias);
        $this->assertContains('Productos para la casa', $categorias);
        $this->assertContains('Productos para la cocina', $categorias);
        $this->assertContains('Productos para el baño', $categorias);
        $this->assertContains('Productos para la limpieza del suelo', $categorias);
    }

    /**
     * Caso de prueba CP-0009: Verificar formato de precio en soles peruanos
     * Tipo: Unitaria (AAA) - ProductoService::formatearPrecio
     */
    public function test_formatear_precio_devuelve_formato_peruano(): void
    {
        // Given: un precio decimal
        $precio = 1250.50;

        // When: se formatea el precio
        $formateado = $this->service->formatearPrecio($precio);

        // Then: retorna formato con separadores peruanos (soles)
        $this->assertEquals('S/ 1.250,50', $formateado);
    }

    /**
     * Caso de prueba CP-0010: Verificar fallback a placeholder cuando imagen no existe
     * Tipo: Unitaria (AAA) - ProductoService::obtenerImagenConFallback
     */
    public function test_obtener_imagen_con_fallback_si_no_existe(): void
    {
        // Given: un nombre de imagen que no existe físicamente
        $imagenInexistente = 'no_existe.png';

        // When: se obtiene la imagen con fallback
        $url = $this->service->obtenerImagenConFallback($imagenInexistente);

        // Then: retorna la URL del placeholder
        $this->assertStringContainsString('placeholder.png', $url);
    }

    /**
     * Caso de prueba CP-0011: Verificar que obtenerEstadisticas retorna estructura completa
     * Tipo: Unitaria (AAA) - ProductoService::obtenerEstadisticas
     */
    public function test_obtener_estadisticas_retorna_datos_completos(): void
    {
        // Given: productos con diferentes estados
        // Usamos state para asegurar control total sobre destacados y ofertas
        Product::factory()->count(5)->create(['activo' => true, 'destacado' => false, 'precio_oferta' => null]);
        Product::factory()->count(3)->create(['activo' => true, 'destacado' => true, 'precio_oferta' => null]);
        Product::factory()->count(2)->create(['activo' => true, 'destacado' => false, 'precio_oferta' => 50]);
        Product::factory()->count(4)->create(['activo' => false]);

        // When: se obtienen las estadísticas
        $stats = $this->service->obtenerEstadisticas();

        // Then: retorna estructura completa con totales (10 activos totales: 5 + 3 + 2)
        $this->assertArrayHasKey('total_productos', $stats);
        $this->assertArrayHasKey('total_destacados', $stats);
        $this->assertArrayHasKey('total_en_oferta', $stats);
        $this->assertArrayHasKey('por_categoria', $stats);
        $this->assertEquals(10, $stats['total_productos']); // solo activos (5 + 3 + 2)
        $this->assertEquals(3, $stats['total_destacados']); // solo los 3 explícitos
        $this->assertEquals(2, $stats['total_en_oferta']); // solo los 2 con precio_oferta
    }
}
<?php

namespace Tests\Integration\Catalogo;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * HU-001: Página Principal de Productos (Catálogo estilo AliExpress)
 * Pruebas de integración HTTP: Ruta → Controller → Model → BD → JSON
 */
class ProductControllerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test Escenario 1: Listar productos activos con paginación */
    public function test_listar_productos_activos_retorna_json_con_paginacion(): void
    {
        // Given: 3 productos activos, 1 inactivo en BD
        Product::factory()->count(3)->create(['activo' => true, 'nombre' => 'Producto Activo']);
        Product::factory()->create(['activo' => false, 'nombre' => 'Producto Inactivo']);

        // When: Petición HTTP GET a /api/productos
        $response = $this->getJson('/api/productos');

        // Then: Respuesta HTTP 200 + JSON estructurado + solo activos
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => ['id', 'nombre', 'precio', 'precio_oferta', 'precio_venta', 'tiene_oferta', 'porcentaje_descuento', 'imagen_url', 'categoria', 'stock', 'activo']
                ],
                'meta' => ['current_page', 'per_page', 'total', 'last_page']
            ])
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data');

        // Verificar que NO viene el inactivo
        $response->assertJsonMissing(['nombre' => 'Producto Inactivo']);
    }

    /** @test Escenario 2: Buscar productos por término */
    public function test_buscar_productos_por_termino_retorna_coincidencias(): void
    {
        // Given: 3 productos con nombres distintos
        Product::factory()->create(['nombre' => 'Detergente ropa', 'activo' => true]);
        Product::factory()->create(['nombre' => 'Desinfectante baño', 'activo' => true]);
        Product::factory()->create(['nombre' => 'Jabón manos', 'activo' => true]);

        // When: GET /api/productos?search=detergente
        $response = $this->getJson('/api/productos?search=detergente');

        // Then: Solo coincidencias parciales en nombre/descripción
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Detergente ropa');
    }

    /** @test Escenario 3: Filtrar por categoría */
    public function test_filtrar_productos_por_categoria(): void
    {
        // Given: Productos en distintas categorías
        Product::factory()->create(['categoria' => 'Productos para la casa', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la cocina', 'activo' => true]);

        // When: GET /api/productos?categoria=Productos%20para%20la%20casa
        $response = $this->getJson('/api/productos?categoria=Productos%20para%20la%20casa');

        // Then: Solo productos de esa categoría
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.categoria', 'Productos para la casa');
    }

    /** @test Escenario 4: Combinar búsqueda y categoría */
    public function test_buscar_y_filtrar_por_categoria_simultaneamente(): void
    {
        Product::factory()->create(['nombre' => 'Detergente casa', 'categoria' => 'Productos para la casa', 'activo' => true]);
        Product::factory()->create(['nombre' => 'Detergente cocina', 'categoria' => 'Productos para la cocina', 'activo' => true]);

        $response = $this->getJson('/api/productos?search=detergente&categoria=Productos%20para%20la%20casa');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Detergente casa');
    }

    /** @test Escenario 5: Obtener productos destacados */
    public function test_obtener_productos_destacados(): void
    {
        Product::factory()->count(5)->create(['activo' => true, 'destacado' => true]);
        Product::factory()->create(['activo' => false, 'destacado' => true]); // No debe aparecer por inactivo
        Product::factory()->create(['activo' => true, 'destacado' => false]); // No debe aparecer por no destacado

        $response = $this->getJson('/api/productos/destacados?limit=3');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data');
    }

    /** @test Escenario 6: Obtener categorías oficiales */
    public function test_obtener_categorias_oficiales(): void
    {
        $response = $this->getJson('/api/productos/categorias');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0', 'Productos para la casa')
            ->assertJsonPath('data.1', 'Productos para la cocina')
            ->assertJsonPath('data.2', 'Productos para el baño')
            ->assertJsonPath('data.3', 'Productos para la limpieza del suelo');
    }

    /** @test Escenario 7: Detalle de producto existente */
    public function test_detalle_producto_existente(): void
    {
        $product = Product::factory()->create([
            'nombre' => 'Detergente Test',
            'precio' => 15.00,
            'precio_oferta' => 12.00,
            'activo' => true,
        ]);

        $response = $this->getJson("/api/productos/{$product->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nombre', 'Detergente Test')
            ->assertJsonPath('data.precio_venta', 12)
            ->assertJsonPath('data.tiene_oferta', true)
            ->assertJsonPath('data.porcentaje_descuento', 20);
    }

    /** @test Escenario 8: Producto inactivo retorna 404 */
    public function test_producto_inactivo_retorna_404(): void
    {
        $product = Product::factory()->create(['activo' => false]);

        $response = $this->getJson("/api/productos/{$product->id}");

        $response->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Producto no disponible');
    }

    /** @test Escenario 9: Paginación funciona correctamente */
    public function test_paginacion_funciona(): void
    {
        Product::factory()->count(25)->create(['activo' => true]);

        $response = $this->getJson('/api/productos?per_page=10&page=2');

        $response->assertStatus(200)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 25)
            ->assertJsonCount(10, 'data');
    }
}
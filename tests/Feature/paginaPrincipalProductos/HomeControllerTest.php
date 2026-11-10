<?php

/**
 * HU-001: Página Principal de Productos (Catálogo estilo AliExpress)
 * Pruebas de integración (Feature) del HomeController
 * Flujo: Ruta → Controller → Service → Model → Vista/JSON
 */

namespace Tests\Feature\paginaPrincipalProductos;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    /**
     * Caso de prueba CP-0004: Verificar que la página principal responde HTTP 200 y asigna productos
     * Tipo: Integración - HomeController@index ↔ DB
     * Given: Entorno con migraciones ejecutadas
     */
    use RefreshDatabase;
    
    protected function setUp(): void
    {
        parent::setUp();
        // Deshabilita el manejo de excepciones para ver el error exacto en los logs
        $this->withoutExceptionHandling();
        // NO llamar a $this->seed() - los tests crean sus propios datos con RefreshDatabase
    }
    public function test_pagina_principal_responde_http_200_y_asigna_productos_a_vista(): void
    {
        // Datos de prueba
        Product::factory()->count(5)->create(['activo' => true]);

        // Petición HTTP
        $response = $this->get(route('home'));

        // Verificaciones
        $response->assertStatus(200);
        $response->assertViewIs('home');
        $response->assertViewHas('productos');
    }

    /**
     * Caso de prueba CP-0005: Verificar que las categorías oficiales se pasan a la vista
     * Tipo: Integración - HomeController@index
     */
    public function test_pagina_principal_muestra_categorias_en_vista(): void
    {
        Product::factory()->create(['categoria' => 'Productos para la casa', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la cocina', 'activo' => true]);

        $response = $this->get(route('home'));

        $response->assertViewHas('categorias');
        $categorias = $response->viewData('categorias');
        $this->assertCount(4, $categorias);
        $this->assertContains('Productos para la casa', $categorias);
        $this->assertContains('Productos para la cocina', $categorias);
    }

    /**
     * Caso de prueba CP-0006: Verificar filtro por categoría vía query string
     * Tipo: Integración - HomeController@index con query param
     */
    public function test_filtrar_por_categoria_via_query_param(): void
    {
        Product::factory()->count(3)->create(['categoria' => 'Productos para la cocina', 'activo' => true]);
        Product::factory()->count(2)->create(['categoria' => 'Productos para la casa', 'activo' => true]);

        $response = $this->get(route('home', ['categoria' => 'Productos para la cocina']));

        $response->assertStatus(200);
        $productos = $response->viewData('productos');
        $this->assertTrue($productos->every(fn($p) => $p->categoria === 'Productos para la cocina'));
    }

    /**
     * Caso de prueba CP-0007: Verificar búsqueda por término en query string
     * Tipo: Integración - HomeController@index con query param
     */
    public function test_busqueda_via_query_param_filtra_productos(): void
    {
        Product::factory()->create(['nombre' => 'Desinfectante Multiusos', 'activo' => true]);
        Product::factory()->create(['nombre' => 'Limpiavidrios', 'activo' => true]);

        $response = $this->get(route('home', ['buscar' => 'desinfectante']));

        $response->assertStatus(200);
        $productos = $response->viewData('productos');
        $this->assertCount(1, $productos);
        $this->assertStringContainsString('Desinfectante', $productos->first()->nombre);
    }

    /**
     * Caso de prueba CP-0008: Verificar combinación de búsqueda y filtro de categoría
     * Tipo: Integración - HomeController@index con múltiples query params
     */
    public function test_combinar_busqueda_y_categoria(): void
    {
        Product::factory()->create(['categoria' => 'Productos para la cocina', 'nombre' => 'Desinfectante Cocina', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la casa', 'nombre' => 'Desinfectante Casa', 'activo' => true]);

        $response = $this->get(route('home', [
            'buscar' => 'desinfectante',
            'categoria' => 'Productos para la cocina'
        ]));

        $productos = $response->viewData('productos');
        $this->assertCount(1, $productos);
        $this->assertEquals('Productos para la cocina', $productos->first()->categoria);
    }

    /**
     * Caso de prueba CP-0009: Verificar endpoint API de búsqueda retorna JSON válido
     * Tipo: Integración - HomeController@buscar (API)
     */
    public function test_api_buscar_retorna_json_con_productos(): void
    {
        Product::factory()->create(['nombre' => 'Desinfectante Test', 'activo' => true]);

        $response = $this->getJson(route('api.buscar', ['q' => 'desinfectante']));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'productos' => [
                    '*' => ['id', 'nombre', 'precio', 'categoria', 'imagen']
                ],
                'total'
            ]);
    }

    /**
     * Caso de prueba CP-0010: Verificar endpoint API de categoría retorna JSON filtrado
     * Tipo: Integración - HomeController@categoria (API)
     */
    public function test_api_categoria_retorna_json_filtrado(): void
    {
        Product::factory()->count(2)->create(['categoria' => 'Productos para la cocina', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la casa', 'activo' => true]);

        $response = $this->getJson(route('api.categoria', ['categoria' => 'Productos para la cocina']));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'productos' => [
                    '*' => ['categoria']
                ],
                'total',
                'categoria'
            ]);

        $this->assertEquals('Productos para la cocina', $response->json('categoria'));
        $this->assertCount(2, $response->json('productos'));
    }

    /**
     * Caso de prueba CP-0011: Verificar paginación funcionando en página principal
     * Tipo: Integración - HomeController@index con paginación
     */
    public function test_paginacion_funciona_en_pagina_principal(): void
    {
        Product::factory()->count(15)->create(['activo' => true]);

        $response = $this->get(route('home'));

        $productos = $response->viewData('productos');
        $this->assertInstanceOf(\Illuminate\Pagination\LengthAwarePaginator::class, $productos);
        $this->assertEquals(12, $productos->perPage());
        $this->assertEquals(15, $productos->total());
    }

    /**
     * Caso de prueba CP-0012: Verificar que productos inactivos no se muestran en la vista
     * Tipo: Integración - HomeController@index + scopeActivos
     */
    public function test_productos_inactivos_no_se_muestran(): void
    {
        Product::factory()->create(['activo' => true, 'nombre' => 'Activo']);
        Product::factory()->create(['activo' => false, 'nombre' => 'Inactivo']);

        $response = $this->get(route('home'));

        $productos = $response->viewData('productos');
        $this->assertCount(1, $productos);
        $this->assertEquals('Activo', $productos->first()->nombre);
    }

    /**
     * Caso de prueba CP-0013: Verificar que productos destacados se pasan a la vista sin filtros
     * Tipo: Integración - HomeController@index + Service::obtenerDestacados
     */
    public function test_destacados_se_pasan_a_vista_sin_filtros(): void
    {
        Product::factory()->count(2)->create(['destacado' => true, 'activo' => true]);
        Product::factory()->create(['destacado' => false, 'activo' => true]);

        $response = $this->get(route('home'));

        $response->assertViewHas('destacados');
        $destacados = $response->viewData('destacados');
        $this->assertCount(2, $destacados);
    }

    /**
     * Caso de prueba CP-0014: Verificar que conteo por categoría se pasa a la vista
     * Tipo: Integración - HomeController@index + Service::obtenerConteoPorCategoria
     */
    public function test_conteo_categorias_se_pasa_a_vista(): void
    {
        Product::factory()->count(3)->create(['categoria' => 'Productos para la casa', 'activo' => true]);
        Product::factory()->count(1)->create(['categoria' => 'Productos para la cocina', 'activo' => true]);

        $response = $this->get(route('home'));

        $response->assertViewHas('conteoCategorias');
        $conteos = $response->viewData('conteoCategorias');
        $this->assertEquals(3, $conteos['Productos para la casa']);
        $this->assertEquals(1, $conteos['Productos para la cocina']);
    }
}
<?php

/**
 * HU-001: Página Principal de Productos (Catálogo estilo AliExpress)
 * Pruebas funcionales de sistema (Browser/Dusk)
 * Tipo: Funcional | Nivel: Sistema
 * Valida comportamiento visible del usuario en navegador real
 */

namespace Tests\Browser\paginaPrincipalProductos;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class CategoryNavigationTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Caso de prueba CP-0005: Usuario ve las 4 categorías en el dropdown
     * Tipo: Sistema (Dusk) - Navegación y Categorías UI
     * Given: Usuario accede a / en navegador real (Chrome)
     * When: Hace clic en selector '@btn-categorias'
     * Then: $browser->waitForText('Productos para la cocina')->assertSee('Productos para el baño')
     */
    public function test_usuario_puede_ver_categorias_en_dropdown(): void
    {
        // Preparar datos: productos en las 4 categorías
        Product::factory()->create(['categoria' => 'Productos para la casa', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la cocina', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para el baño', 'activo' => true]);
        Product::factory()->create(['categoria' => 'Productos para la limpieza del suelo', 'activo' => true]);

        $this->browse(function (Browser $browser) {
            $browser->visit(route('home'))
                // Abrir dropdown de categorías
                ->click('@btn-categorias')
                // Verificar que aparecen las 4 categorías oficiales
                ->waitForText('Productos para la cocina')
                ->assertSee('Productos para el baño')
                ->assertSee('Productos para la casa')
                ->assertSee('Productos para la limpieza del suelo');
        });
    }

    /**
     * Caso de prueba CP-0015: Filtrar productos seleccionando categoría del dropdown
     * Tipo: Sistema (Dusk) - Filtrado visual por categoría
     */
    public function test_filtrar_por_categoria_desde_dropdown(): void
    {
        Product::factory()->count(2)->create(['categoria' => 'Productos para la cocina', 'activo' => true, 'nombre' => 'Producto Cocina']);
        Product::factory()->create(['categoria' => 'Productos para la casa', 'activo' => true, 'nombre' => 'Producto Casa']);

        $this->browse(function (Browser $browser) {
            $browser->visit(route('home'))
                ->click('@btn-categorias')
                ->clickLink('Productos para la cocina')
                // Verificar URL actualizada
                ->assertPathIs('/')
                ->assertQueryStringHas('categoria', 'Productos para la cocina')
                // Verificar filtrado visual
                ->assertSee('Producto Cocina')
                ->assertDontSee('Producto Casa');
        });
    }

    /**
     * Caso de prueba CP-0016: Búsqueda en tiempo real filtra productos
     * Tipo: Sistema (Dusk) - Búsqueda AJAX en tiempo real
     */
    public function test_busqueda_en_tiempo_real_filtrar_productos(): void
    {
        Product::factory()->create(['nombre' => 'Desinfectante Multiusos', 'activo' => true]);
        Product::factory()->create(['nombre' => 'Limpiavidrios Cristal', 'activo' => true]);

        $this->browse(function (Browser $browser) {
            $browser->visit(route('home'))
                ->type('#search-input', 'desinfectante')
                ->pause(500) // espera debounce
                // Verificar filtrado en cliente
                ->assertSee('Desinfectante Multiusos')
                ->assertDontSee('Limpiavidrios Cristal');
        });
    }

    /**
     * Caso de prueba CP-0003: Agregar al carrito actualiza localStorage y muestra toast
     * Tipo: Sistema (Dusk) - AgregarAlCarritoLocal (JS)
     * Given: ProductoID = 1, Cantidad = 1
     * When: Evento click en botón '@btn-agregar-1'
     * Then: Se actualiza la clave 'ccolcas_cart' en localStorage
     */
    public function test_agregar_al_carrito_actualiza_localstorage(): void
    {
        $producto = Product::factory()->create([
            'nombre' => 'Producto Test',
            'precio' => 100.00,
            'activo' => true,
            'stock' => 10,
        ]);

        $this->browse(function (Browser $browser) use ($producto) {
            $browser->visit(route('home'))
                ->click('@btn-agregar-' . $producto->id)
                ->pause(500)
                // Verificar localStorage actualizado
                ->script('return localStorage.getItem("ccolcas_cart")')
                ->assertNotNull()
                // Verificar toast de confirmación
                ->assertSee('Producto Test');
        });
    }

    /**
     * Caso de prueba CP-0017: Vista grid/lista persistida en localStorage
     * Tipo: Sistema (Dusk) - Persistencia de preferencia UI
     */
    public function test_vista_grid_lista_persistida_en_localstorage(): void
    {
        Product::factory()->count(3)->create(['activo' => true]);

        $this->browse(function (Browser $browser) {
            $browser->visit(route('home'))
                ->click('[data-view="list"]')
                ->pause(300)
                // Verificar cambio a vista lista
                ->assertAttributeContains('#products-grid', 'class', 'list-view')
                // Recargar y verificar persistencia
                ->refresh()
                ->assertAttributeContains('#products-grid', 'class', 'list-view');
        });
    }

    /**
     * Caso de prueba CP-0018: Estado vacío al filtrar categoría sin productos
     * Tipo: Sistema (Dusk) - Empty state UI
     */
    public function test_estado_vacio_categoria_sin_productos(): void
    {
        // Solo productos en otras categorías
        Product::factory()->create(['categoria' => 'Productos para la casa', 'activo' => true]);

        $this->browse(function (Browser $browser) {
            $browser->visit(route('home', ['categoria' => 'Productos para el baño']))
                // Verificar empty-state renderizado
                ->assertSee('Categoría sin productos')
                ->assertSee('Productos para el baño')
                ->assertSee('Ver otras categorías');
        });
    }

    /**
     * Caso de prueba CP-0019: Menú móvil responsive funciona
     * Tipo: Sistema (Dusk) - Responsive design
     */
    public function test_responsive_mobile_menu_funciona(): void
    {
        Product::factory()->count(2)->create(['activo' => true]);

        $this->browse(function (Browser $browser) {
            $browser->resize(375, 667)
                ->visit(route('home'))
                ->click('.mobile-menu-toggle')
                // Verificar menú abierto
                ->assertVisible('#mobile-menu')
                ->assertSee('Productos para la casa')
                ->assertSee('Productos para la cocina');
        });
    }
}
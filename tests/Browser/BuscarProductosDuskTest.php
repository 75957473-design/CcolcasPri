<?php

namespace Tests\Browser;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class BuscarProductosDuskTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget('productos_conteo_categoria');
        Product::query()->delete();
        $this->seedProducts();
    }

    private function seedProducts(): void
    {
        Product::factory()->create([
            'nombre' => 'Limpiador Multiusos',
            'descripcion' => 'Para limpieza general del hogar',
            'precio' => 15.50,
            'stock' => 50,
            'activo' => true,
            'destacado' => true,
            'categoria' => 'Productos para la casa',
        ]);

        Product::factory()->create([
            'nombre' => 'Jabón Líquido Manos',
            'descripcion' => 'Jabón antibacterial para baño',
            'precio' => 8.90,
            'stock' => 30,
            'activo' => true,
            'destacado' => true,
            'categoria' => 'Productos para el baño',
        ]);

        Product::factory()->create([
            'nombre' => 'Detergente Ropa',
            'descripcion' => 'Para lavadora, aroma floral',
            'precio' => 25.00,
            'stock' => 0,
            'activo' => true,
            'destacado' => false,
            'categoria' => 'Productos para la casa',
        ]);

        Product::factory()->create([
            'nombre' => 'Limpiador Cocinas',
            'descripcion' => 'Desengrasante profesional',
            'precio' => 12.00,
            'stock' => 20,
            'activo' => true,
            'destacado' => false,
            'categoria' => 'Productos para la cocina',
        ]);
    }

    // ==========================================
    // CP-HU001-001: Búsqueda por término
    // Técnica: Particiones de equivalencia + Valores límite
    // ==========================================

    public function test_busqueda_termino_valido_con_resultados(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->type('#search-input', 'limpieza')
                ->press('button[type="submit"]')
                ->waitForText('limpieza')
                // Solo "Limpiador Multiusos" tiene "limpieza" en descripción
                ->assertSee('Limpiador Multiusos')
                ->assertDontSee('Limpiador Cocinas')
                ->assertDontSee('Jabón Líquido Manos')
                ->assertDontSee('Detergente Ropa');
        });
    }

    public function test_busqueda_termino_valido_sin_resultados(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->type('#search-input', 'xyz999productoinexistente')
                ->press('button[type="submit"]')
                ->waitForText('No se encontraron productos')
                ->assertSee('No se encontraron productos')
                ->assertSee('Ver todo el catálogo')
                ->assertDontSee('Limpiador');
        });
    }

    public function test_busqueda_termino_vacio_valor_limite(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->type('#search-input', '')
                ->press('button[type="submit"]')
                ->assertPathIs('/')
                ->assertSee('Limpiador Multiusos')
                ->assertSee('Jabón Líquido Manos')
                ->assertSee('Detergente Ropa')
                ->assertSee('Limpiador Cocinas');
        });
    }

    // ==========================================
    // CP-HU001-002: Filtrado por categoría
    // Técnica: Particiones de equivalencia + Tablas de decisión
    // ==========================================

    public function test_filtro_categoria_valida_con_productos(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->clickLink('Productos para la casa')
                ->waitForText('Productos para la casa')
                ->assertSee('Productos para la casa')
                ->assertSee('Limpiador Multiusos')
                ->assertSee('Detergente Ropa')
                ->assertDontSee('Jabón Líquido Manos')
                ->assertDontSee('Limpiador Cocinas');
        });
    }

    public function test_filtro_categoria_valida_sin_productos(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->clickLink('Productos para la cocina')
                ->waitForText('Productos para la cocina')
                ->assertSee('Limpiador Cocinas')
                ->assertDontSee('Limpiador Multiusos')
                ->assertDontSee('Jabón Líquido Manos')
                ->assertDontSee('Detergente Ropa');
        });
    }

    public function test_combinacion_busqueda_y_categoria_tabla_decision(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/?categoria=Productos+para+el+baño')
                ->waitForText('Productos para el baño')
                ->type('#search-input', 'jabón')
                ->press('button[type="submit"]')
                ->assertSee('Jabón Líquido Manos')
                ->assertDontSee('Limpiador Multiusos')
                ->assertDontSee('Limpiador Cocinas')
                ->assertDontSee('Detergente Ropa');
        });
    }

    // ==========================================
    // CP-HU001-003: Productos destacados
    // Técnica: Particiones de equivalencia
    // ==========================================

    public function test_home_sin_filtros_muestra_destacados(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->assertSee('⭐ Productos Destacados')
                ->assertSee('Limpiador Multiusos')
                ->assertSee('Jabón Líquido Manos')
                // Detergente Ropa aparece en la lista principal (paginación 12, solo 4 productos)
                // pero NO en la sección "⭐ Productos Destacados"
                ->assertSee('Detergente Ropa')
                ->assertSee('Limpiador Cocinas');
        });
    }

    public function test_home_con_filtro_no_muestra_destacados(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/?categoria=Productos+para+la+casa')
                ->assertDontSee('⭐ Productos Destacados')
                ->assertSee('Limpiador Multiusos')
                ->assertSee('Detergente Ropa');
        });
    }
}
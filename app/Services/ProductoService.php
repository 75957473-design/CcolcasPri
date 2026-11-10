<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class ProductoService
{
    public const CATEGORIAS_OFICIALES = [
        'Productos para la casa',
        'Productos para la cocina',
        'Productos para el baño',
        'Productos para la limpieza del suelo',
    ];

    protected int $productosPorPagina = 12;

    /**
     * Obtener todos los productos activos con paginación
     */
    public function obtenerTodos(int $porPagina = null): LengthAwarePaginator
    {
        $porPagina = $porPagina ?? $this->productosPorPagina;

        return Product::activos()
            ->ordenRelevancia()
            ->paginate($porPagina);
    }

    /**
     * Filtrar productos por categoría oficial
     */
    public function filtrarPorCategoria(string $categoria, int $porPagina = null): LengthAwarePaginator
    {
        if (!in_array($categoria, self::CATEGORIAS_OFICIALES)) {
            return $this->obtenerTodos($porPagina);
        }

        $porPagina = $porPagina ?? $this->productosPorPagina;

        return Product::activos()
            ->categoria($categoria)
            ->ordenRelevancia()
            ->paginate($porPagina);
    }

    /**
     * Buscar productos por término (nombre/descripción)
     */
    public function buscar(string $termino, int $porPagina = null): LengthAwarePaginator
    {
        $porPagina = $porPagina ?? $this->productosPorPagina;

        return Product::activos()
            ->buscar($termino)
            ->ordenRelevancia()
            ->paginate($porPagina);
    }

    /**
     * Buscar productos por término Y categoría
     */
    public function buscarEnCategoria(string $termino, string $categoria, int $porPagina = null): LengthAwarePaginator
    {
        if (!in_array($categoria, self::CATEGORIAS_OFICIALES)) {
            return $this->buscar($termino, $porPagina);
        }

        $porPagina = $porPagina ?? $this->productosPorPagina;

        return Product::activos()
            ->categoria($categoria)
            ->buscar($termino)
            ->ordenRelevancia()
            ->paginate($porPagina);
    }

    /**
     * Obtener productos destacados
     */
    public function obtenerDestacados(int $limite = 8): Collection
    {
        return Product::activos()
            ->destacados()
            ->ordenRelevancia()
            ->limit($limite)
            ->get();
    }

    /**
     * Obtener productos por categoría (sin paginación, para dropdowns)
     */
    public function obtenerPorCategoriaArray(string $categoria): array
    {
        if (!in_array($categoria, self::CATEGORIAS_OFICIALES)) {
            return [];
        }

        return Product::activos()
            ->categoria($categoria)
            ->ordenRelevancia()
            ->get(['id', 'nombre', 'precio', 'precio_oferta', 'imagen', 'destacado'])
            ->toArray();
    }

    /**
     * Obtener conteo de productos por categoría
     */
    public function obtenerConteoPorCategoria(): array
    {
        return Cache::remember('productos_conteo_categoria', 300, function () {
            $conteos = [];
            foreach (self::CATEGORIAS_OFICIALES as $categoria) {
                $conteos[$categoria] = Product::activos()->categoria($categoria)->count();
            }
            return $conteos;
        });
    }

    /**
     * Obtener un producto por ID
     */
    public function obtenerPorId(int $id): ?Product
    {
        return Product::activos()->find($id);
    }

    /**
     * Obtener ruta de imagen usando asset() helper
     * CA-04: Las imágenes deben enrutarse correctamente usando asset()
     */
    public function obtenerRutaImagen(string $nombreImagen): string
    {
        return asset("images/productos/{$nombreImagen}");
    }

    /**
     * Verificar si existe la imagen física
     */
    public function imagenExiste(string $nombreImagen): bool
    {
        return file_exists(public_path("images/productos/{$nombreImagen}"));
    }

    /**
     * Obtener imagen con fallback automático
     */
    public function obtenerImagenConFallback(?string $nombreImagen): string
    {
        if ($nombreImagen && $this->imagenExiste($nombreImagen)) {
            return $this->obtenerRutaImagen($nombreImagen);
        }
        return asset('images/productos/placeholder.png');
    }

    /**
     * Obtener todas las categorías oficiales
     */
    public function obtenerCategoriasOficiales(): array
    {
        return self::CATEGORIAS_OFICIALES;
    }

    /**
     * Obtener productos relacionados (misma categoría, excluyendo el actual)
     */
    public function obtenerRelacionados(int $productoId, int $limite = 4): Collection
    {
        $producto = $this->obtenerPorId($productoId);

        if (!$producto) {
            return collect();
        }

        return Product::activos()
            ->categoria($producto->categoria)
            ->where('id', '!=', $productoId)
            ->ordenRelevancia()
            ->limit($limite)
            ->get();
    }

    /**
     * Formatear precio para visualización (soles peruanos)
     */
    public function formatearPrecio(float $precio): string
    {
        return 'S/ ' . number_format($precio, 2, ',', '.');
    }

    /**
     * Obtener estadísticas para el dashboard/admin
     */
    public function obtenerEstadisticas(): array
    {
        return [
            'total_productos' => Product::activos()->count(),
            'total_con_stock' => Product::activos()->conStock()->count(),
            'total_destacados' => Product::activos()->destacados()->count(),
            'total_en_oferta' => Product::activos()->whereNotNull('precio_oferta')->count(),
            'por_categoria' => $this->obtenerConteoPorCategoria(),
        ];
    }
}
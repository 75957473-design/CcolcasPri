<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    protected ProductoService $productoService;

    public function __construct(ProductoService $productoService)
    {
        $this->productoService = $productoService;
    }

    /**
     * HU-001: Listar productos con filtros y paginación
     * GET /api/productos
     * Query params: search, categoria, page, per_page
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->get('search');
        $categoria = $request->get('categoria');
        $perPage = min($request->integer('per_page', 12), 50);
        $page = $request->integer('page', 1);

        if ($search && $categoria) {
            $productos = $this->productoService->buscarEnCategoria($search, $categoria, $perPage);
        } elseif ($search) {
            $productos = $this->productoService->buscar($search, $perPage);
        } elseif ($categoria) {
            $productos = $this->productoService->filtrarPorCategoria($categoria, $perPage);
        } else {
            $productos = $this->productoService->obtenerTodos($perPage);
        }

        // Ensure we're working with a LengthAwarePaginator
        if (!($productos instanceof \Illuminate\Pagination\LengthAwarePaginator)) {
            $productos = collect($productos)->forPage($page, $perPage);
            $productos = new \Illuminate\Pagination\LengthAwarePaginator(
                $productos->values(),
                count($productos),
                $perPage,
                $page,
                ['path' => $request->url()]
            );
        }

        return response()->json([
            'success' => true,
            'data' => $productos->getCollection()->map(function ($product) {
                return [
                    'id' => $product->id,
                    'nombre' => $product->nombre,
                    'descripcion' => $product->descripcion,
                    'precio' => (float) $product->precio,
                    'precio_oferta' => $product->precio_oferta ? (float) $product->precio_oferta : null,
                    'precio_venta' => (float) $product->precio_venta,
                    'tiene_oferta' => $product->tiene_oferta,
                    'porcentaje_descuento' => (int) $product->porcentaje_descuento,
                    'imagen' => $product->imagen,
                    'imagen_url' => $product->imagen_url,
                    'categoria' => $product->categoria,
                    'stock' => (int) $product->stock,
                    'activo' => $product->activo,
                    'created_at' => $product->created_at?->format('Y-m-d H:i:s'),
                ];
            }),
            'meta' => [
                'current_page' => $productos->currentPage(),
                'per_page' => $productos->perPage(),
                'total' => $productos->total(),
                'last_page' => $productos->lastPage(),
            ],
        ]);
    }

    /**
     * HU-001: Obtener productos destacados
     * GET /api/productos/destacados
     */
    public function featured(Request $request): JsonResponse
    {
        $limit = min($request->integer('limit', 4), 20);
        $productos = $this->productoService->obtenerDestacados($limit);

        return response()->json([
            'success' => true,
            'data' => $productos->map(function ($product) {
                return [
                    'id' => $product->id,
                    'nombre' => $product->nombre,
                    'precio' => (float) $product->precio,
                    'precio_oferta' => $product->precio_oferta ? (float) $product->precio_oferta : null,
                    'precio_venta' => (float) $product->precio_venta,
                    'tiene_oferta' => $product->tiene_oferta,
                    'porcentaje_descuento' => (int) $product->porcentaje_descuento,
                    'imagen_url' => $product->imagen_url,
                ];
            }),
        ]);
    }

    /**
     * HU-001: Obtener categorías oficiales
     * GET /api/productos/categorias
     */
    public function categories(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->productoService->obtenerCategoriasOficiales(),
        ]);
    }

    /**
     * HU-001: Detalle de un producto
     * GET /api/productos/{product}
     */
    public function show(Product $product): JsonResponse
    {
        if (!$product->activo) {
            return response()->json([
                'success' => false,
                'message' => 'Producto no disponible',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $product->id,
                'nombre' => $product->nombre,
                'descripcion' => $product->descripcion,
                'precio' => (float) $product->precio,
                'precio_oferta' => $product->precio_oferta ? (float) $product->precio_oferta : null,
                'precio_venta' => (float) $product->precio_venta,
                'tiene_oferta' => $product->tiene_oferta,
                'porcentaje_descuento' => (int) $product->porcentaje_descuento,
                'imagen' => $product->imagen,
                'imagen_url' => $product->imagen_url,
                'categoria' => $product->categoria,
                'stock' => (int) $product->stock,
                'activo' => $product->activo,
                'created_at' => $product->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $product->updated_at?->format('Y-m-d H:i:s'),
            ],
        ]);
    }
}
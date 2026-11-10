<?php

namespace App\Http\Controllers;

use App\Services\ProductoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    protected ProductoService $productoService;

    /**
     * Inyectar ProductoService via constructor (Dependency Injection)
     */
    public function __construct(ProductoService $productoService)
    {
        $this->productoService = $productoService;
    }

    /**
     * Página principal - Catálogo de productos CColcas
     * CA-01: Mostrar exclusivamente productos de la línea oficial CColcas
     * CA-03: Incluir menú desplegable con las 4 categorías oficiales
     * CA-05: Barra de búsqueda con filtrado en tiempo real
     * CA-07: Separación de responsabilidades (Controller solo maneja HTTP)
     */
    public function index(Request $request): View
    {
        $categoriaSeleccionada = $request->get('categoria');
        $terminoBusqueda = $request->get('buscar');
        $porPagina = 12;

        // Obtener productos según filtros
        if ($terminoBusqueda && $categoriaSeleccionada) {
            $productos = $this->productoService->buscarEnCategoria(
                $terminoBusqueda,
                $categoriaSeleccionada,
                $porPagina
            );
        } elseif ($terminoBusqueda) {
            $productos = $this->productoService->buscar($terminoBusqueda, $porPagina);
        } elseif ($categoriaSeleccionada) {
            $productos = $this->productoService->filtrarPorCategoria($categoriaSeleccionada, $porPagina);
        } else {
            $productos = $this->productoService->obtenerTodos($porPagina);
        }

        // Obtener categorías para el dropdown
        $categorias = $this->productoService->obtenerCategoriasOficiales();

        // Obtener conteo por categoría para badges
        $conteoCategorias = $this->productoService->obtenerConteoPorCategoria();

        // Productos destacados para sección especial
        $destacados = $this->productoService->obtenerDestacados(4);

        return view('home', compact(
            'productos',
            'categorias',
            'conteoCategorias',
            'destacados',
            'categoriaSeleccionada',
            'terminoBusqueda'
        ));
    }

    /**
     * API endpoint para búsqueda en tiempo real (AJAX)
     * CA-05: Filtrado en tiempo real al escribir
     */
    public function buscar(Request $request)
    {
        $termino = $request->get('q', '');
        $categoria = $request->get('categoria');

        if ($termino && $categoria) {
            $productos = $this->productoService->buscarEnCategoria($termino, $categoria, 20);
        } elseif ($termino) {
            $productos = $this->productoService->buscar($termino, 20);
        } elseif ($categoria) {
            $productos = $this->productoService->filtrarPorCategoria($categoria, 20);
        } else {
            $productos = $this->productoService->obtenerTodos(20);
        }

        return response()->json([
            'productos' => $productos->items(),
            'total' => $productos->total(),
        ]);
    }

    /**
     * Obtener productos de una categoría específica (para AJAX)
     */
    public function categoria(Request $request, string $categoria)
    {
        $productos = $this->productoService->filtrarPorCategoria($categoria, 20);

        return response()->json([
            'productos' => $productos->items(),
            'total' => $productos->total(),
            'categoria' => $categoria,
        ]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CartController extends Controller
{
    protected CartService $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    /**
     * Muestra el carrito de compras (GET /cart)
     */
    public function index(Request $request): View
    {
        if ($request->user()) {
            $resumen = $this->cartService->obtenerResumen($request->user());
        } else {
            // Para visitantes, el carrito se maneja en localStorage vía JS
            $resumen = [
                'items' => collect(),
                'total' => 0,
                'count' => 0,
                'subtotales' => [],
            ];
        }

        return view('cart.index', $resumen);
    }

    /**
     * Agrega un producto al carrito (POST /cart/add)
     * Funciona para usuarios autenticados (MySQL) y visitantes (localStorage vía JS)
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'sometimes|integer|min:1|max:99',
        ]);

        $quantity = $request->integer('quantity', 1);

        if ($request->user()) {
            // Usuario autenticado: guardar en MySQL
            try {
                $cartItem = $this->cartService->agregar($request->user(), $request->product_id, $quantity);
                $count = $this->cartService->obtenerConteo($request->user());

                return response()->json([
                    'success' => true,
                    'message' => 'Producto agregado al carrito',
                    'cart_count' => $count,
                    'item' => $cartItem,
                ]);
            } catch (\Illuminate\Validation\ValidationException $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }
        }

        // Visitante: el frontend maneja localStorage, solo respondemos OK
        return response()->json([
            'success' => true,
            'message' => 'Producto agregado (visitante)',
            'guest' => true,
        ]);
    }

    /**
     * Actualiza cantidad de un ítem (PUT /cart/update/{productId})
     */
    public function update(Request $request, int $productId): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        if (!$request->user()) {
            return response()->json([
                'success' => false,
                'message' => 'Debe iniciar sesión para modificar el carrito',
            ], 401);
        }

        try {
            $cartItem = $this->cartService->actualizarCantidad($request->user(), $productId, $request->integer('quantity'));
            $resumen = $this->cartService->obtenerResumen($request->user());

            return response()->json([
                'success' => true,
                'message' => 'Cantidad actualizada',
                'cart_count' => $resumen['count'],
                'total' => $resumen['total'],
                'subtotal' => $cartItem->quantity * $cartItem->unit_price,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Incrementa cantidad en 1 (POST /cart/increment/{productId})
     */
    public function increment(Request $request, int $productId): JsonResponse
    {
        if (!$request->user()) {
            return response()->json(['success' => false, 'message' => 'No autenticado'], 401);
        }

        try {
            $cartItem = $this->cartService->incrementar($request->user(), $productId);
            $resumen = $this->cartService->obtenerResumen($request->user());

            return response()->json([
                'success' => true,
                'cart_count' => $resumen['count'],
                'total' => $resumen['total'],
                'subtotal' => $cartItem->quantity * $cartItem->unit_price,
                'quantity' => $cartItem->quantity,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }
    }

    /**
     * Decrementa cantidad en 1 (POST /cart/decrement/{productId})
     */
    public function decrement(Request $request, int $productId): JsonResponse
    {
        if (!$request->user()) {
            return response()->json(['success' => false, 'message' => 'No autenticado'], 401);
        }

        try {
            $cartItem = $this->cartService->decrementar($request->user(), $productId);
            $resumen = $this->cartService->obtenerResumen($request->user());

            if ($cartItem === null) {
                // Item eliminado
                return response()->json([
                    'success' => true,
                    'removed' => true,
                    'cart_count' => $resumen['count'],
                    'total' => $resumen['total'],
                ]);
            }

            return response()->json([
                'success' => true,
                'cart_count' => $resumen['count'],
                'total' => $resumen['total'],
                'subtotal' => $cartItem->quantity * $cartItem->unit_price,
                'quantity' => $cartItem->quantity,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }
    }

    /**
     * Elimina un producto del carrito (DELETE /cart/remove/{productId})
     */
    public function destroy(Request $request, int $productId): JsonResponse
    {
        if (!$request->user()) {
            return response()->json(['success' => false, 'message' => 'No autenticado'], 401);
        }

        $this->cartService->eliminar($request->user(), $productId);
        $resumen = $this->cartService->obtenerResumen($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Producto eliminado del carrito',
            'cart_count' => $resumen['count'],
            'total' => $resumen['total'],
        ]);
    }

    /**
     * Obtiene el conteo del carrito para el badge (GET /cart/count)
     */
    public function count(Request $request): JsonResponse
    {
        if ($request->user()) {
            $count = $this->cartService->obtenerConteo($request->user());
        } else {
            $count = 0; // El frontend calculará desde localStorage
        }

        return response()->json([
            'count' => $count,
        ]);
    }

    /**
     * Vacía el carrito (POST /cart/clear)
     */
    public function clear(Request $request): JsonResponse
    {
        if (!$request->user()) {
            return response()->json(['success' => false, 'message' => 'No autenticado'], 401);
        }

        $this->cartService->vaciar($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Carrito vaciado',
            'cart_count' => 0,
            'total' => 0,
        ]);
    }
}
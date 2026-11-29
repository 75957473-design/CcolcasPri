<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    protected CartService $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    /**
     * HU-003: Obtener resumen del carrito
     * GET /api/cart
     */
    public function index(Request $request): JsonResponse
    {
        $resumen = $this->cartService->obtenerResumen($request->user());

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $resumen['items']->map(function ($item) {
                    return [
                        'product_id' => $item->product_id,
                        'product_name' => $item->product->nombre ?? 'Producto eliminado',
                        'product_imagen_url' => $item->product->imagen_url ?? null,
                        'quantity' => (int) $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                        'subtotal' => (float) $item->subtotal,
                    ];
                }),
                'total' => (float) $resumen['total'],
                'count' => (int) $resumen['count'],
                'subtotales' => $resumen['subtotales'],
            ],
        ]);
    }

    /**
     * HU-003: Obtener conteo del carrito
     * GET /api/cart/count
     */
    public function count(Request $request): JsonResponse
    {
        $count = $this->cartService->obtenerConteo($request->user());

        return response()->json([
            'success' => true,
            'count' => $count,
        ]);
    }

    /**
     * HU-003: Agregar producto al carrito
     * POST /api/cart
     * Body: product_id, quantity?
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);

        $quantity = $validated['quantity'] ?? 1;

        try {
            $cartItem = $this->cartService->agregar($request->user(), $validated['product_id'], $quantity);
            $count = $this->cartService->obtenerConteo($request->user());

            return response()->json([
                'success' => true,
                'message' => 'Producto agregado al carrito',
                'cart_count' => $count,
                'item' => [
                    'product_id' => $cartItem->product_id,
                    'product_name' => $cartItem->product->nombre,
                    'quantity' => (int) $cartItem->quantity,
                    'unit_price' => (float) $cartItem->unit_price,
                    'subtotal' => (float) $cartItem->subtotal,
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * HU-003: Actualizar cantidad de un item
     * PUT /api/cart/{productId}
     * Body: quantity
     */
    public function update(Request $request, int $productId): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        try {
            $cartItem = $this->cartService->actualizarCantidad($request->user(), $productId, $validated['quantity']);
            $resumen = $this->cartService->obtenerResumen($request->user());

            return response()->json([
                'success' => true,
                'message' => 'Cantidad actualizada',
                'cart_count' => (int) $resumen['count'],
                'total' => (float) $resumen['total'],
                'subtotal' => (float) $cartItem->subtotal,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * HU-003: Incrementar cantidad en 1
     * POST /api/cart/{productId}/increment
     */
    public function increment(Request $request, int $productId): JsonResponse
    {
        try {
            $cartItem = $this->cartService->incrementar($request->user(), $productId);
            $resumen = $this->cartService->obtenerResumen($request->user());

            return response()->json([
                'success' => true,
                'cart_count' => (int) $resumen['count'],
                'total' => (float) $resumen['total'],
                'subtotal' => (float) $cartItem->subtotal,
                'quantity' => (int) $cartItem->quantity,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * HU-003: Decrementar cantidad en 1
     * POST /api/cart/{productId}/decrement
     */
    public function decrement(Request $request, int $productId): JsonResponse
    {
        try {
            $cartItem = $this->cartService->decrementar($request->user(), $productId);
            $resumen = $this->cartService->obtenerResumen($request->user());

            if ($cartItem === null) {
                return response()->json([
                    'success' => true,
                    'removed' => true,
                    'cart_count' => (int) $resumen['count'],
                    'total' => (float) $resumen['total'],
                ]);
            }

            return response()->json([
                'success' => true,
                'cart_count' => (int) $resumen['count'],
                'total' => (float) $resumen['total'],
                'subtotal' => (float) $cartItem->subtotal,
                'quantity' => (int) $cartItem->quantity,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * HU-003: Eliminar producto del carrito
     * DELETE /api/cart/{productId}
     */
    public function destroy(Request $request, int $productId): JsonResponse
    {
        $this->cartService->eliminar($request->user(), $productId);
        $resumen = $this->cartService->obtenerResumen($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Producto eliminado del carrito',
            'cart_count' => (int) $resumen['count'],
            'total' => (float) $resumen['total'],
        ]);
    }

    /**
     * HU-003: Vaciar carrito
     * POST /api/cart/clear
     */
    public function clear(Request $request): JsonResponse
    {
        $this->cartService->vaciar($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Carrito vaciado',
            'cart_count' => 0,
            'total' => 0,
        ]);
    }
}
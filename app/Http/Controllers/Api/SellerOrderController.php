<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\SellerOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SellerOrderController extends Controller
{
    protected SellerOrderService $sellerOrderService;

    public function __construct(SellerOrderService $sellerOrderService)
    {
        $this->sellerOrderService = $sellerOrderService;
    }

    /**
     * HU-004: Listar pedidos pendientes de aceptación
     * GET /api/seller/orders/pending
     */
    public function pending(Request $request): JsonResponse
    {
        $pedidos = $this->sellerOrderService->obtenerPedidosPendientes();

        return response()->json([
            'success' => true,
            'data' => $pedidos->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_code' => $order->order_code,
                    'total_amount' => $order->total_amount,
                    'status' => $order->status,
                    'status_label' => 'Pendiente de pago',
                    'shipping_address' => $order->shipping_address,
                    'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
                    'user' => [
                        'id' => $order->user->id,
                        'name' => $order->user->name,
                        'email' => $order->user->email,
                        'phone' => $order->user->phone,
                        'address' => $order->user->address,
                    ],
                    'items' => $order->items->map(function ($item) {
                        return [
                            'product_name' => $item->product_name,
                            'quantity' => $item->quantity,
                            'unit_price' => $item->unit_price,
                            'subtotal' => $item->subtotal,
                        ];
                    }),
                ];
            }),
        ]);
    }

    /**
     * HU-004: Listar pedidos aceptados
     * GET /api/seller/orders/accepted
     */
    public function accepted(Request $request): JsonResponse
    {
        $pedidos = $this->sellerOrderService->obtenerPedidosAceptados();

        return response()->json([
            'success' => true,
            'data' => $pedidos->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_code' => $order->order_code,
                    'total_amount' => $order->total_amount,
                    'status' => $order->status,
                    'status_label' => 'Aceptado',
                    'shipping_address' => $order->shipping_address,
                    'accepted_at' => $order->accepted_at?->format('Y-m-d H:i:s'),
                    'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
                    'user' => [
                        'id' => $order->user->id,
                        'name' => $order->user->name,
                        'email' => $order->user->email,
                        'phone' => $order->user->phone,
                        'address' => $order->user->address,
                    ],
                    'items' => $order->items->map(function ($item) {
                        return [
                            'product_name' => $item->product_name,
                            'quantity' => $item->quantity,
                            'unit_price' => $item->unit_price,
                            'subtotal' => $item->subtotal,
                        ];
                    }),
                ];
            }),
        ]);
    }

    /**
     * HU-004: Aceptar un pedido (cambia estado a 'aceptado')
     * PATCH /api/seller/orders/{order}/accept
     */
    public function accept(Request $request, Order $order): JsonResponse
    {
        // Verificar que el pedido esté en estado pendiente_pago
        if ($order->status !== Order::STATUS_PENDIENTE_PAGO) {
            return response()->json([
                'success' => false,
                'message' => "Solo se pueden aceptar pedidos en estado 'pendiente_pago'",
            ], 422);
        }

        try {
            $acceptedOrder = $this->sellerOrderService->aceptarPedido($order->id);

            return response()->json([
                'success' => true,
                'message' => "Pedido {$acceptedOrder->order_code} aceptado correctamente.",
                'order' => [
                    'id' => $acceptedOrder->id,
                    'order_code' => $acceptedOrder->order_code,
                    'status' => $acceptedOrder->status,
                    'status_label' => 'Aceptado',
                    'accepted_at' => $acceptedOrder->accepted_at?->format('Y-m-d H:i:s'),
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
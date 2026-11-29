<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\DeliveryOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DeliveryOrderController extends Controller
{
    protected DeliveryOrderService $deliveryOrderService;

    public function __construct(DeliveryOrderService $deliveryOrderService)
    {
        $this->deliveryOrderService = $deliveryOrderService;
    }

    /**
     * HU-005: Listar pedidos pendientes de entrega (cola FIFO)
     * GET /api/delivery/orders/pending
     */
    public function pending(Request $request): JsonResponse
    {
        $pedidos = $this->deliveryOrderService->obtenerPedidosParaEntrega();

        return response()->json([
            'success' => true,
            'data' => $pedidos->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_code' => $order->order_code,
                    'total_amount' => $order->total_amount,
                    'status' => $order->status,
                    'status_label' => 'Aceptado - Pendiente de entrega',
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
     * HU-005: Listar pedidos entregados (historial)
     * GET /api/delivery/orders/completed
     */
    public function completed(Request $request): JsonResponse
    {
        $pedidos = $this->deliveryOrderService->obtenerPedidosEntregados();

        return response()->json([
            'success' => true,
            'data' => $pedidos->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_code' => $order->order_code,
                    'total_amount' => $order->total_amount,
                    'status' => $order->status,
                    'status_label' => 'Entregado',
                    'shipping_address' => $order->shipping_address,
                    'delivered_at' => $order->delivered_at?->format('Y-m-d H:i:s'),
                    'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
                    'delivery_driver_id' => $order->delivery_driver_id,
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
     * HU-005: Confirmar entrega de un pedido
     * PATCH /api/delivery/orders/{order}/deliver
     */
    public function deliver(Request $request, Order $order): JsonResponse
    {
        // Verificar que el pedido esté en estado aceptado
        if ($order->status !== Order::STATUS_ACEPTADO) {
            return response()->json([
                'success' => false,
                'message' => "Solo se pueden entregar pedidos en estado 'aceptado'",
            ], 422);
        }

        try {
            $deliveredOrder = $this->deliveryOrderService->confirmarEntrega($order->id, $request->user()->id);

            return response()->json([
                'success' => true,
                'message' => "Entrega del pedido {$deliveredOrder->order_code} confirmada correctamente.",
                'order' => [
                    'id' => $deliveredOrder->id,
                    'order_code' => $deliveredOrder->order_code,
                    'status' => $deliveredOrder->status,
                    'status_label' => 'Entregado',
                    'delivery_driver_id' => $deliveredOrder->delivery_driver_id,
                    'delivered_at' => $deliveredOrder->delivered_at?->format('Y-m-d H:i:s'),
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
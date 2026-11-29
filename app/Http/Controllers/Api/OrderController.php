<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * HU-003: Listar pedidos del usuario autenticado
     * GET /api/orders
     */
    public function index(Request $request): JsonResponse
    {
        $pedidos = $this->orderService->obtenerPedidosUsuario($request->user());

        return response()->json([
            'success' => true,
            'data' => $pedidos->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_code' => $order->order_code,
                    'total_amount' => $order->total_amount,
                    'status' => $order->status,
                    'status_label' => $this->getStatusLabel($order->status),
                    'shipping_address' => $order->shipping_address,
                    'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
                    'items_count' => $order->items->count(),
                ];
            }),
        ]);
    }

    /**
     * HU-003: Crear pedido pre-pago
     * POST /api/orders
     * Body: notes? (opcional)
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $order = $this->orderService->registrarPedidoPrePago(
                $request->user(),
                $validated['notes'] ?? null
            );

            $resumen = $this->orderService->obtenerResumen($order);

            return response()->json([
                'success' => true,
                'message' => 'Pedido registrado correctamente. Estado: Pendiente de pago.',
                'order' => [
                    'id' => $order->id,
                    'order_code' => $order->order_code,
                    'total_amount' => $order->total_amount,
                    'status' => $order->status,
                    'status_label' => $this->getStatusLabel($order->status),
                    'shipping_address' => $order->shipping_address,
                    'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
                ],
                'items' => $resumen['items'],
                'total' => $resumen['total'],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar el pedido: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * HU-003: Detalle de un pedido
     * GET /api/orders/{order}
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        // Verificar ownership
        if ($order->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Pedido no encontrado',
            ], 404);
        }

        $resumen = $this->orderService->obtenerResumen($order);

        return response()->json([
            'success' => true,
            'order' => $resumen['order'],
            'items' => $resumen['items'],
            'total' => $resumen['total'],
            'can_be_paid' => $resumen['canBePaid'],
        ]);
    }

    /**
     * HU-003: Resumen de pedido
     * GET /api/orders/{order}/summary
     */
    public function summary(Request $request, Order $order): JsonResponse
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Pedido no encontrado',
            ], 404);
        }

        $resumen = $this->orderService->obtenerResumen($order);

        return response()->json([
            'success' => true,
            'data' => $resumen,
        ]);
    }

    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            'pendiente_pago' => 'Pendiente de pago',
            'aceptado' => 'Aceptado',
            'pagado' => 'Pagado',
            'enviado' => 'Enviado',
            'entregado' => 'Entregado',
            'cancelado' => 'Cancelado',
            default => ucfirst($status),
        };
    }
}
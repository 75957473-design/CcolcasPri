<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Crea un pedido pre-pago (POST /orders/create)
     * Protegido por middleware 'auth'
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $order = $this->orderService->registrarPedidoPrePago(
                $request->user(),
                $request->string('notes')
            );

            return response()->json([
                'success' => true,
                'message' => 'Pedido registrado correctamente. Estado: Pendiente de pago.',
                'order' => [
                    'id' => $order->id,
                    'order_code' => $order->order_code,
                    'total_amount' => $order->total_amount,
                    'status' => $order->status,
                    'created_at' => $order->created_at->format('d/m/Y H:i'),
                ],
                'redirect' => route('orders.summary', $order->id),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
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
     * Muestra el resumen del pedido (GET /orders/{order}/summary)
     */
    public function summary(Request $request, int $orderId): View
    {
        $order = $this->orderService->obtenerPedidoUsuario($request->user(), $orderId);

        if (!$order) {
            abort(404, 'Pedido no encontrado');
        }

        $resumen = $this->orderService->obtenerResumen($order);

        return view('orders.summary', $resumen);
    }

    /**
     * Lista de pedidos del usuario (GET /orders)
     */
    public function index(Request $request): View
    {
        $pedidos = $this->orderService->obtenerPedidosUsuario($request->user());

        return view('orders.index', [
            'pedidos' => $pedidos,
        ]);
    }

    /**
     * API: Obtiene detalle de un pedido (GET /api/orders/{order})
     */
    public function show(Request $request, int $orderId): JsonResponse
    {
        $order = $this->orderService->obtenerPedidoUsuario($request->user(), $orderId);

        if (!$order) {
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
}
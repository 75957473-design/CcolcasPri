<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\DeliveryOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DeliveryOrderController extends Controller
{
    protected DeliveryOrderService $deliveryOrderService;

    public function __construct(DeliveryOrderService $deliveryOrderService)
    {
        $this->deliveryOrderService = $deliveryOrderService;
    }

    /**
     * Muestra la lista de pedidos pendientes de entrega (status = 'aceptado')
     */
    public function index(): View
    {
        $pedidos = $this->deliveryOrderService->obtenerPedidosParaEntrega();

        return view('delivery.orders.index', compact('pedidos'));
    }

    /**
     * Muestra el historial de entregas completadas (status = 'entregado')
     */
    public function history(): View
    {
        $pedidos = $this->deliveryOrderService->obtenerPedidosEntregados();

        return view('delivery.orders.history', compact('pedidos'));
    }

    /**
     * Confirma la entrega de un pedido
     */
    public function deliver(Order $order): RedirectResponse
    {
        $this->deliveryOrderService->confirmarEntrega($order->id, auth()->id());

        return redirect()
            ->route('repartidor.entregas.pendientes')
            ->with('success', "Entrega del pedido {$order->order_code} confirmada correctamente.");
    }
}
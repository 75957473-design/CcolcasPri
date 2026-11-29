<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\SellerOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SellerOrderController extends Controller
{
    protected SellerOrderService $sellerOrderService;

    public function __construct(SellerOrderService $sellerOrderService)
    {
        $this->sellerOrderService = $sellerOrderService;
    }

    /**
     * Muestra la lista de pedidos pendientes de aceptación
     */
    public function pending(): View
    {
        $pedidos = $this->sellerOrderService->obtenerPedidosPendientes();

        return view('seller.orders.pending', compact('pedidos'));
    }

    /**
     * Muestra la lista de pedidos aceptados
     */
    public function accepted(): View
    {
        $pedidos = $this->sellerOrderService->obtenerPedidosAceptados();

        return view('seller.orders.accepted', compact('pedidos'));
    }

    /**
     * Acepta un pedido (cambia estado a 'aceptado')
     */
    public function accept(Order $order): RedirectResponse
    {
        $this->sellerOrderService->aceptarPedido($order->id);

        return redirect()
            ->route('vendedor.pedidos.pendientes')
            ->with('success', "Pedido {$order->order_code} aceptado correctamente.");
    }
}
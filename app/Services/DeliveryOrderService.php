<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DeliveryOrderService
{
    protected int $perPage = 15;

    /**
     * Obtiene los pedidos pendientes de entrega (status = 'aceptado')
     */
    public function obtenerPedidosParaEntrega(int $perPage = null): LengthAwarePaginator
    {
        $perPage = $perPage ?? $this->perPage;

        return Order::porEntregar()
            ->orderBy('accepted_at', 'asc')
            ->paginate($perPage);
    }

    /**
     * Obtiene los pedidos ya entregados (status = 'entregado')
     */
    public function obtenerPedidosEntregados(int $perPage = null): LengthAwarePaginator
    {
        $perPage = $perPage ?? $this->perPage;

        return Order::entregados()
            ->orderBy('delivered_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Confirma la entrega de un pedido
     *
     * @throws \InvalidArgumentException Si el pedido no está en estado 'aceptado'
     */
    public function confirmarEntrega(int $orderId, int $driverId): Order
    {
        return DB::transaction(function () use ($orderId, $driverId) {
            $order = Order::findOrFail($orderId);

            if ($order->status !== Order::STATUS_ACEPTADO) {
                throw new \InvalidArgumentException(
                    "Solo se pueden entregar pedidos en estado 'aceptado'. Estado actual: {$order->status}"
                );
            }

            $order->status = Order::STATUS_ENTREGADO;
            $order->delivery_driver_id = $driverId;
            $order->delivered_at = now();
            $order->save();

            return $order->load(['user', 'items', 'deliveryDriver']);
        });
    }
}
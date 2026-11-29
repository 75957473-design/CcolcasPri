<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SellerOrderService
{
    protected int $perPage = 15;

    /**
     * Obtiene los pedidos pendientes de aceptación (status = pendiente_pago)
     */
    public function obtenerPedidosPendientes(int $perPage = null): LengthAwarePaginator
    {
        $perPage = $perPage ?? $this->perPage;

        return Order::pendientes()
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Obtiene los pedidos ya aceptados (status = aceptado)
     */
    public function obtenerPedidosAceptados(int $perPage = null): LengthAwarePaginator
    {
        $perPage = $perPage ?? $this->perPage;

        return Order::aceptados()
            ->orderBy('accepted_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Acepta un pedido: cambia status a 'aceptado' y registra accepted_at
     */
    public function aceptarPedido(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::findOrFail($orderId);

            if ($order->status !== Order::STATUS_PENDIENTE_PAGO) {
                throw new \InvalidArgumentException(
                    "Solo se pueden aceptar pedidos en estado 'pendiente_pago'. Estado actual: {$order->status}"
                );
            }

            $order->status = Order::STATUS_ACEPTADO;
            $order->accepted_at = now();
            $order->save();

            return $order->load(['user', 'items']);
        });
    }
}
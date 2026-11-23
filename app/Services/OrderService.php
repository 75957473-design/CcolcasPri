<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    protected CartService $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    /**
     * Registra un pedido pre-pago (sin pasarela de pago)
     * Transacción atómica: valida stock, crea order + order_items, descuenta stock, vacía carrito
     */
    public function registrarPedidoPrePago(User $user, ?string $notes = null): Order
    {
        $cartItems = $this->cartService->obtenerCarrito($user);

        if ($cartItems->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'El carrito está vacío. Agrega productos antes de comprar.',
            ]);
        }

        // Validar stock disponible para todos los items
        $this->validarStock($cartItems);

        $totalAmount = $this->cartService->calcularTotal($cartItems);
        $shippingAddress = $user->address ?? 'Dirección no registrada';

        return DB::transaction(function () use ($user, $cartItems, $totalAmount, $shippingAddress, $notes) {
            // 1. Crear la orden principal
            $order = Order::create([
                'order_code' => Order::generateOrderCode(),
                'user_id' => $user->id,
                'total_amount' => $totalAmount,
                'status' => Order::STATUS_PENDIENTE_PAGO,
                'shipping_address' => $shippingAddress,
                'notes' => $notes,
            ]);

            // 2. Crear items del pedido y descontar stock
            foreach ($cartItems as $cartItem) {
                $product = $cartItem->product;

                // Verificar stock de nuevo dentro de la transacción (concurrencia)
                if (!$product->hasStock($cartItem->quantity)) {
                    throw ValidationException::withMessages([
                        'stock' => "Stock insuficiente para '{$product->nombre}'. Disponible: {$product->stock}",
                    ]);
                }

                // Crear item del pedido (snapshot de precio y nombre)
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->nombre,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $cartItem->unit_price,
                    // subtotal se calcula automáticamente en el modelo
                ]);

                // Descontar stock
                $product->decreaseStock($cartItem->quantity);
            }

            // 3. Vaciar carrito
            $this->cartService->vaciar($user);

            // 4. Retornar orden con relaciones cargadas
            return $order->load('items.product');
        });
    }

    /**
     * Valida que hay stock suficiente para todos los items del carrito
     */
    protected function validarStock($cartItems): void
    {
        foreach ($cartItems as $item) {
            if (!$item->product->hasStock($item->quantity)) {
                throw ValidationException::withMessages([
                    'stock' => "Stock insuficiente para '{$item->product->nombre}'. Disponible: {$item->product->stock}, solicitado: {$item->quantity}",
                ]);
            }
        }
    }

    /**
     * Obtiene el resumen de un pedido para vista de confirmación
     */
    public function obtenerResumen(Order $order): array
    {
        $order->load('items.product', 'user');

        return [
            'order' => $order,
            'items' => $order->items,
            'total' => $order->total_amount,
            'itemCount' => $order->items->sum('quantity'),
            'canBePaid' => $order->canBePaid(),
        ];
    }

    /**
     * Obtiene pedidos del usuario con paginación
     */
    public function obtenerPedidosUsuario(User $user, int $perPage = 10)
    {
        return $user->orders()->with('items')->paginate($perPage);
    }

    /**
     * Obtiene un pedido específico del usuario (con verificación de propiedad)
     */
    public function obtenerPedidoUsuario(User $user, int $orderId): ?Order
    {
        return $user->orders()->with('items.product')->find($orderId);
    }
}
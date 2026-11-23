<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    /**
     * Agrega un producto al carrito del usuario (o actualiza cantidad si ya existe)
     */
    public function agregar(User $user, int $productId, int $quantity = 1): CartItem
    {
        $product = Product::findOrFail($productId);

        if (!$product->activo) {
            throw ValidationException::withMessages([
                'product_id' => 'El producto no está disponible.',
            ]);
        }

        if (!$product->hasStock($quantity)) {
            throw ValidationException::withMessages([
                'quantity' => "Stock insuficiente. Disponible: {$product->stock}",
            ]);
        }

        $precioVenta = $product->precio_venta;

        return DB::transaction(function () use ($user, $productId, $quantity, $precioVenta, $product) {
            $cartItem = CartItem::firstOrNew([
                'user_id' => $user->id,
                'product_id' => $productId,
            ]);

            $nuevaCantidad = ($cartItem->quantity ?? 0) + $quantity;

            if (!$product->hasStock($nuevaCantidad)) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock insuficiente. Disponible: {$product->stock}",
                ]);
            }

            $cartItem->quantity = $nuevaCantidad;
            $cartItem->unit_price = $precioVenta;
            $cartItem->save();

            return $cartItem->load('product');
        });
    }

    /**
     * Actualiza la cantidad de un ítem en el carrito
     */
    public function actualizarCantidad(User $user, int $productId, int $quantity): CartItem
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'La cantidad debe ser al menos 1.',
            ]);
        }

        $cartItem = CartItem::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->firstOrFail();

        $product = $cartItem->product;

        if (!$product->hasStock($quantity)) {
            throw ValidationException::withMessages([
                'quantity' => "Stock insuficiente. Disponible: {$product->stock}",
            ]);
        }

        $cartItem->quantity = $quantity;
        $cartItem->save();

        return $cartItem->load('product');
    }

    /**
     * Incrementa en 1 la cantidad de un ítem
     */
    public function incrementar(User $user, int $productId): CartItem
    {
        $cartItem = CartItem::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->firstOrFail();

        return $this->actualizarCantidad($user, $productId, $cartItem->quantity + 1);
    }

    /**
     * Decrementa en 1 la cantidad de un ítem (elimina si llega a 0)
     */
    public function decrementar(User $user, int $productId): ?CartItem
    {
        $cartItem = CartItem::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->firstOrFail();

        if ($cartItem->quantity <= 1) {
            return $this->eliminar($user, $productId);
        }

        return $this->actualizarCantidad($user, $productId, $cartItem->quantity - 1);
    }

    /**
     * Elimina un producto del carrito
     */
    public function eliminar(User $user, int $productId): ?CartItem
    {
        $cartItem = CartItem::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();

        if ($cartItem) {
            $cartItem->delete();
        }

        return null;
    }

    /**
     * Obtiene todos los ítems del carrito del usuario con relaciones
     */
    public function obtenerCarrito(User $user): Collection
    {
        return $user->cartItems()->with('product')->get();
    }

    /**
     * Calcula el total general del carrito
     */
    public function calcularTotal(Collection $items): float
    {
        return $items->sum(function ($item) {
            return $item->quantity * $item->unit_price;
        });
    }

    /**
     * Obtiene el conteo total de productos en el carrito (para badge)
     */
    public function obtenerConteo(User $user): int
    {
        return $user->cartItems()->sum('quantity');
    }

    /**
     * Sincroniza carrito de visitante (localStorage) con MySQL al iniciar sesión
     * $cartData = [['product_id' => 1, 'quantity' => 2], ...]
     */
    public function sincronizarDesdeLocalStorage(User $user, array $cartData): int
    {
        if (empty($cartData)) {
            return 0;
        }

        $sincronizados = 0;

        foreach ($cartData as $item) {
            $productId = $item['product_id'] ?? 0;
            $quantity = $item['quantity'] ?? 1;

            if ($productId <= 0) {
                continue;
            }

            try {
                $this->agregar($user, $productId, $quantity);
                $sincronizados++;
            } catch (\Exception $e) {
                // Log error pero continúa con los demás items
                logger()->warning("Error sincronizando carrito: {$e->getMessage()}", [
                    'user_id' => $user->id,
                    'product_id' => $productId,
                ]);
            }
        }

        return $sincronizados;
    }

    /**
     * Vacía completamente el carrito del usuario
     */
    public function vaciar(User $user): int
    {
        return $user->cartItems()->delete();
    }

    /**
     * Verifica si el carrito tiene items
     */
    public function tieneItems(User $user): bool
    {
        return $user->cartItems()->exists();
    }

    /**
     * Obtiene resumen del carrito para checkout
     */
    public function obtenerResumen(User $user): array
    {
        $items = $this->obtenerCarrito($user);
        $total = $this->calcularTotal($items);
        $count = $this->obtenerConteo($user);

        return [
            'items' => $items,
            'total' => $total,
            'count' => $count,
            'subtotales' => $items->mapWithKeys(function ($item) {
                return [$item->product_id => $item->quantity * $item->unit_price];
            })->toArray(),
        ];
    }
}
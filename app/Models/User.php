<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'role',
        'is_seller',
        'is_delivery',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relación: Un usuario tiene muchos ítems en su carrito
     */
    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Relación: Un usuario tiene muchos pedidos
     */
    public function orders()
    {
        return $this->hasMany(Order::class)->latest();
    }

    /**
     * Obtiene el carrito activo del usuario con detalles
     */
    public function getActiveCart()
    {
        return $this->cartItems()->with('product.category')->get();
    }

    /**
     * Cuenta total de productos en el carrito (para badge)
     */
    public function getCartCountAttribute(): int
    {
        return $this->cartItems()->sum('quantity');
    }

    /**
     * Verifica si el usuario es vendedor
     */
    public function getIsSellerAttribute(): bool
    {
        return (bool) $this->attributes['is_seller'];
    }

    /**
     * Verifica si el usuario es repartidor
     */
    public function getIsDeliveryAttribute(): bool
    {
        return (bool) $this->attributes['is_delivery'];
    }

    /**
     * Scope: Usuarios vendedores
     */
    public function scopeSellers($query)
    {
        return $query->where('is_seller', true);
    }

    /**
     * Scope: Usuarios repartidores
     */
    public function scopeDeliveries($query)
    {
        return $query->where('is_delivery', true);
    }
}

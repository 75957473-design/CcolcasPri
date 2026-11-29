<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code',
        'user_id',
        'total_amount',
        'status',
        'shipping_address',
        'notes',
        'accepted_at',
        'delivery_driver_id',
        'delivered_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'status' => 'string',
        'accepted_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    /**
     * Estados válidos del pedido
     */
    public const STATUS_PENDIENTE_PAGO = 'pendiente_pago';
    public const STATUS_ACEPTADO = 'aceptado';
    public const STATUS_PAGADO = 'pagado';
    public const STATUS_ENVIADO = 'enviado';
    public const STATUS_ENTREGADO = 'entregado';
    public const STATUS_CANCELADO = 'cancelado';

    public const STATUSES = [
        self::STATUS_PENDIENTE_PAGO,
        self::STATUS_ACEPTADO,
        self::STATUS_PAGADO,
        self::STATUS_ENVIADO,
        self::STATUS_ENTREGADO,
        self::STATUS_CANCELADO,
    ];

    /**
     * Relación: Un pedido pertenece a un usuario
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relación: Un pedido tiene muchos ítems
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Relación: Repartidor que entregó el pedido
     */
    public function deliveryDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_driver_id');
    }

    /**
     * Scope: Pedidos pendientes de pago (para vendedor)
     */
    public function scopePendientes($query)
    {
        return $query->where('status', self::STATUS_PENDIENTE_PAGO)
                     ->with(['user', 'items']);
    }

    /**
     * Scope: Pedidos aceptados (para vendedor)
     */
    public function scopeAceptados($query)
    {
        return $query->where('status', self::STATUS_ACEPTADO)
                     ->with(['user', 'items']);
    }

    /**
     * Scope: Pedidos por entregar (para repartidor) - status = 'aceptado'
     */
    public function scopePorEntregar($query)
    {
        return $query->where('status', self::STATUS_ACEPTADO)
                     ->with(['user', 'items', 'deliveryDriver']);
    }

    /**
     * Scope: Pedidos entregados (para repartidor) - status = 'entregado'
     */
    public function scopeEntregados($query)
    {
        return $query->where('status', self::STATUS_ENTREGADO)
                     ->with(['user', 'items', 'deliveryDriver']);
    }

    /**
     * Scope: Pedidos pendientes de pago (legacy)
     */
    public function scopePendientePago($query)
    {
        return $query->where('status', self::STATUS_PENDIENTE_PAGO);
    }

    /**
     * Scope: Pedidos del usuario autenticado
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Genera un código de orden único: ORD-YYYYMMDD-XXXXX
     */
    public static function generateOrderCode(): string
    {
        $date = now()->format('Ymd');
        $random = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 5));
        return "ORD-{$date}-{$random}";
    }

    /**
     * Verifica si el pedido puede ser pagado (HU-004)
     */
    public function canBePaid(): bool
    {
        return $this->status === self::STATUS_PENDIENTE_PAGO;
    }
}
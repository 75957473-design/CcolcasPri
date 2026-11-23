<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Product extends Model
{
    use HasFactory;

    /**
     * Las 4 categorías oficiales de limpieza CColcas
     */
    public const CATEGORIAS_OFICIALES = [
        'Productos para la casa',
        'Productos para la cocina',
        'Productos para el baño',
        'Productos para la limpieza del suelo',
    ];

    protected $fillable = [
        'nombre',
        'descripcion',
        'precio',
        'precio_oferta',
        'categoria',
        'imagen',
        'stock',
        'destacado',
        'activo',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'precio_oferta' => 'decimal:2',
        'destacado' => 'boolean',
        'activo' => 'boolean',
    ];

    /**
     * Scope: Filtrar por categoría oficial
     */
    public function scopeCategoria(Builder $query, string $categoria): Builder
    {
        return $query->where('categoria', $categoria);
    }

    /**
     * Scope: Solo productos activos
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * Scope: Solo productos con stock
     */
    public function scopeConStock(Builder $query): Builder
    {
        return $query->where('stock', '>', 0);
    }

    /**
     * Scope: Productos destacados
     */
    public function scopeDestacados(Builder $query): Builder
    {
        return $query->where('destacado', true);
    }

    /**
     * Scope: Búsqueda por nombre o descripción
     */
    public function scopeBuscar(Builder $query, string $termino): Builder
    {
        return $query->where(function ($q) use ($termino) {
            $q->where('nombre', 'LIKE', "%{$termino}%")
              ->orWhere('descripcion', 'LIKE', "%{$termino}%");
        });
    }

    /**
     * Scope: Ordenar por relevancia (destacados primero, luego por nombre)
     */
    public function scopeOrdenRelevancia(Builder $query): Builder
    {
        return $query->orderByDesc('destacado')
                     ->orderBy('nombre');
    }

    /**
     * Obtener el precio de venta (oferta si existe, sino normal)
     */
    public function getPrecioVentaAttribute(): float
    {
        return $this->precio_oferta ?? $this->precio;
    }

    /**
     * Verificar si tiene oferta activa
     */
    public function getTieneOfertaAttribute(): bool
    {
        return $this->precio_oferta !== null && $this->precio_oferta < $this->precio;
    }

    /**
     * Calcular porcentaje de descuento
     */
    public function getPorcentajeDescuentoAttribute(): int
    {
        if (!$this->tiene_oferta) {
            return 0;
        }
        return round((($this->precio - $this->precio_oferta) / $this->precio) * 100);
    }

    /**
     * Accessor para la URL de la imagen usando asset()
     */
    public function getImagenUrlAttribute(): string
    {
        return asset("images/productos/{$this->imagen}");
    }

    /**
     * Accessor para imagen con fallback
     */
    public function getImagenUrlConFallbackAttribute(): string
    {
        if ($this->imagen && file_exists(public_path("images/productos/{$this->imagen}"))) {
            return asset("images/productos/{$this->imagen}");
        }
        return asset('images/productos/placeholder.png');
    }

    /**
     * Relación: Un producto puede estar en muchos carritos
     */
    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Relación: Un producto puede estar en muchos pedidos (ítems de pedido)
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Verifica si hay stock suficiente para una cantidad
     */
    public function hasStock(int $quantity): bool
    {
        return $this->stock >= $quantity;
    }

    /**
     * Descuenta stock (para uso en transacciones)
     */
    public function decreaseStock(int $quantity): bool
    {
        if (!$this->hasStock($quantity)) {
            return false;
        }
        $this->decrement('stock', $quantity);
        return true;
    }

    /**
     * Incrementa stock (para cancelaciones)
     */
    public function increaseStock(int $quantity): void
    {
        $this->increment('stock', $quantity);
    }
}
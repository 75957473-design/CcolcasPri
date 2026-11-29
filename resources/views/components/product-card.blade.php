<?php
/**
 * Componente: Tarjeta de Producto (Estilo AliExpress)
 * CA-02: Colores corporativos rojo granate (#800020) y amarillo/dorado
 * CA-04: Imágenes usando asset() helper
 * CA-06: Botón "Agregar al carrito" con persistencia en localStorage
 *
 * @prop \App\Models\Product $producto Modelo del producto
 * @prop bool $compacto Versión compacta para carruseles
 */
$producto = $producto ?? null;
$compacto = $compacto ?? false;

if (!$producto) return;
?>

<article class="product-card {{ $compacto ? 'compact' : '' }}" data-product-id="{{ $producto->id }}" itemscope itemtype="https://schema.org/Product" data-cy="product-card">
    {{-- Badge de oferta --}}
    @if($producto->tiene_oferta)
        <div class="product-badge product-badge-oferta" aria-label="Oferta: {{ $producto->porcentaje_descuento }}% de descuento" data-cy="badge-oferta">
            -{{ $producto->porcentaje_descuento }}%
        </div>
    @endif

    @if($producto->destacado && !$producto->tiene_oferta)
        <div class="product-badge product-badge-destacado" aria-label="Producto destacado" data-cy="badge-destacado">⭐ Destacado</div>
    @endif

    {{-- Imagen del producto --}}
    <div class="product-image-wrapper">
        <a href="#" class="product-image-link" aria-label="Ver detalles de {{ $producto->nombre }}" data-cy="product-image-link">
            <img src="{{ $producto->imagen_url_con_fallback }}"
                 alt="{{ $producto->nombre }}"
                 class="product-image"
                 loading="lazy"
                 width="300"
                 height="300"
                 itemprop="image"
                 data-cy="product-image">
        </a>

        {{-- Quick actions en hover --}}
        <div class="product-quick-actions">
            <button type="button" class="quick-action-btn quick-view" aria-label="Vista rápida de {{ $producto->nombre }}" data-quick-view data-cy="quick-view">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
            <button type="button" class="quick-action-btn quick-compare" aria-label="Comparar {{ $producto->nombre }}" data-compare data-cy="quick-compare">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="18 6 12 12 18 18"></polyline><polyline points="6 6 12 12 6 18"></polyline></svg>
            </button>
        </div>

        {{-- Indicador de stock bajo --}}
        @if($producto->stock > 0 && $producto->stock <= 5)
            <div class="product-stock-alert" aria-label="Quedan pocas unidades" data-cy="stock-alert">{{ $producto->stock }} disponibles</div>
        @elseif($producto->stock === 0)
            <div class="product-out-of-stock" aria-label="Agotado" data-cy="stock-agotado">Agotado</div>
        @endif
    </div>

    {{-- Información del producto --}}
    <div class="product-info">
        {{-- Categoría --}}
        <div class="product-category" itemprop="category" data-cy="product-category">{{ $producto->categoria }}</div>

        {{-- Nombre --}}
        <h3 class="product-name" itemprop="name">
            <a href="#" aria-label="{{ $producto->nombre }}" data-cy="product-name">{{ $producto->nombre }}</a>
        </h3>

        {{-- Descripción corta --}}
        @if($producto->descripcion && !$compacto)
            <p class="product-description" itemprop="description" data-cy="product-description">{{ Str::limit($producto->descripcion, 80) }}</p>
        @endif

        {{-- Precio --}}
        <div class="product-price" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
            @if($producto->tiene_oferta)
                <span class="price-original" aria-label="Precio original" data-cy="price-original">S/ {{ number_format($producto->precio, 2, ',', '.') }}</span>
                <span class="price-current" itemprop="price" content="{{ $producto->precio_venta }}" data-cy="price-current">S/ {{ number_format($producto->precio_venta, 2, ',', '.') }}</span>
                <meta itemprop="priceCurrency" content="PEN">
            @else
                <span class="price-current" itemprop="price" content="{{ $producto->precio }}" data-cy="price-current">S/ {{ number_format($producto->precio, 2, ',', '.') }}</span>
                <meta itemprop="priceCurrency" content="PEN">
            @endif
        </div>

        {{-- Rating (placeholder para futuro) --}}
        <div class="product-rating" aria-label="Sin valoraciones aún" data-cy="product-rating">
            <svg viewBox="0 0 24 24" fill="var(--color-secundario)" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></svg>
            <svg viewBox="0 0 24 24" fill="var(--color-secundario)" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></svg>
            <svg viewBox="0 0 24 24" fill="var(--color-secundario)" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></svg>
            <svg viewBox="0 0 24 24" fill="#e0e0e0" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></svg>
            <svg viewBox="0 0 24 24" fill="#e0e0e0" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></svg>
        </div>
    </div>

    {{-- Botón Agregar al Carrito --}}
    <div class="product-actions">
        <button type="button"
                class="btn btn-add-cart {{ $producto->stock === 0 ? 'disabled' : '' }}"
                data-add-to-cart
                data-product-id="{{ $producto->id }}"
                data-product-name="{{ $producto->nombre }}"
                data-product-price="{{ $producto->precio_venta }}"
                data-product-image="{{ $producto->imagen_url_con_fallback }}"
                {{ $producto->stock === 0 ? 'disabled aria-disabled="true"' : '' }}
                aria-label="{{ $producto->stock === 0 ? 'Producto agotado' : 'Agregar ' . $producto->nombre . ' al carrito' }}"
                data-cy="btn-agregar">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
            <span class="btn-text">{{ $producto->stock === 0 ? 'Agotado' : 'Agregar' }}</span>
        </button>

        @if(!$compacto && $producto->stock > 0)
            <button type="button" class="btn btn-wishlist" aria-label="Agregar {{ $producto->nombre }} a favoritos" data-wishlist data-cy="btn-wishlist">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
            </button>
        @endif
    </div>
</article>
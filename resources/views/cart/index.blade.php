@extends('layouts.app')

@section('title', 'Tu Carrito - CColcas')

@section('content')
<div class="container py-6">
    {{-- Breadcrumb --}}
    <nav class="breadcrumb mb-6" aria-label="Navegación">
        <ol class="breadcrumb-list">
            <li><a href="{{ route('home') }}">Inicio</a></li>
            <li aria-current="page">Carrito de compras</li>
        </ol>
    </nav>

    <h1 class="page-title">Tu Carrito de Compras</h1>

    @if($items->isEmpty())
        {{-- Carrito vacío --}}
        <div class="cart-empty-state" data-cy="cart-empty">
            <svg class="cart-empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
            <h2>Tu carrito está vacío</h2>
            <p>Parece que aún no has agregado ningún producto de limpieza CColcas.</p>
            <a href="{{ route('home') }}" class="btn btn-primary btn-lg mt-4" data-cy="btn-continue-shopping">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                Seguir comprando
            </a>
        </div>

    @else
        {{-- Carrito con productos --}}
        <div class="cart-layout">
            {{-- Lista de productos --}}
            <div class="cart-items-section">
                <div class="cart-header-row" data-cy="cart-header">
                    <span class="cart-col cart-col-product" data-cy="col-product">Producto</span>
                    <span class="cart-col cart-col-price" data-cy="col-price">Precio</span>
                    <span class="cart-col cart-col-qty" data-cy="col-qty">Cantidad</span>
                    <span class="cart-col cart-col-subtotal" data-cy="col-subtotal">Subtotal</span>
                    <span class="cart-col cart-col-action" data-cy="col-action"></span>
                </div>

                <div class="cart-items-list" id="cart-items-list" data-cy="cart-items-list">
                    @foreach($items as $item)
                        <article class="cart-item" data-product-id="{{ $item->product_id }}" data-cy="cart-item">
                            <div class="cart-col cart-col-product">
                                <div class="cart-item-image">
                                    <img src="{{ $item->product->imagen_url_con_fallback }}" alt="{{ $item->product->nombre }}" loading="lazy" data-cy="product-image">
                                </div>
                                <div class="cart-item-info">
                                    <h3 class="cart-item-name" data-cy="product-name">{{ $item->product->nombre }}</h3>
                                    <p class="cart-item-category" data-cy="product-category">{{ $item->product->categoria }}</p>
                                    @if($item->product->tiene_oferta)
                                        <span class="badge badge-oferta" data-cy="badge-oferta">{{ $item->product->porcentaje_descuento }}% OFF</span>
                                    @endif
                                    @if(!$item->product->hasStock($item->quantity))
                                        <span class="badge badge-stock-low" data-cy="badge-stock-low">Stock bajo: {{ $item->product->stock }} u.</span>
                                    @endif
                                </div>
                            </div>

                            <div class="cart-col cart-col-price">
                                @if($item->product->tiene_oferta)
                                    <span class="price-old" data-cy="price-original">S/ {{ number_format($item->product->precio, 2) }}</span>
                                    <span class="price-current" data-cy="price-current">S/ {{ number_format($item->product->precio_venta, 2) }}</span>
                                @else
                                    <span class="price-current" data-cy="price-current">S/ {{ number_format($item->unit_price, 2) }}</span>
                                @endif
                            </div>

                            <div class="cart-col cart-col-qty">
                                <div class="quantity-control" data-product-id="{{ $item->product_id }}">
                                    <button type="button" class="qty-btn qty-decrement" aria-label="Disminuir cantidad" data-action="decrement" data-cy="btn-decrementar">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                    </button>
                                    <input type="number" class="qty-input" value="{{ $item->quantity }}" min="1" max="{{ $item->product->stock }}" aria-label="Cantidad" readonly data-cy="qty-input">
                                    <button type="button" class="qty-btn qty-increment" aria-label="Aumentar cantidad" data-action="increment" data-cy="btn-incrementar">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="cart-col cart-col-subtotal">
                                <span class="item-subtotal" data-product-id="{{ $item->product_id }}" data-cy="cart-subtotal">S/ {{ number_format($item->quantity * $item->unit_price, 2) }}</span>
                            </div>

                            <div class="cart-col cart-col-action">
                                <button type="button" class="btn btn-icon btn-remove" aria-label="Eliminar {{ $item->product->nombre }}" data-action="remove" data-cy="btn-remove">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Acciones del carrito --}}
                <div class="cart-actions" data-cy="cart-actions">
                    <a href="{{ route('home') }}" class="btn btn-outline" data-cy="btn-continue-shopping">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg>
                        Seguir comprando
                    </a>
                    <button type="button" class="btn btn-danger" id="clear-cart-btn" data-cy="btn-clear">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        Vaciar carrito
                    </button>
                </div>
            </div>

            {{-- Resumen / Sidebar --}}
            <aside class="cart-summary-section" aria-labelledby="cart-summary-title">
                <div class="cart-summary-card sticky-top">
                    <h2 id="cart-summary-title" class="cart-summary-title">Resumen del pedido</h2>

                    <div class="cart-summary-lines">
                        <div class="summary-line" data-cy="summary-subtotal-line">
                            <span data-cy="summary-subtotal-label">Subtotal ({{ $count }} productos)</span>
                            <strong id="summary-subtotal" data-cy="cart-subtotal">S/ {{ number_format($total, 2) }}</strong>
                        </div>

                        <div class="summary-line" data-cy="summary-shipping-line">
                            <span data-cy="summary-shipping-label">Envío</span>
                            <strong id="summary-shipping">
                                @if($total >= 200)
                                    <span class="text-success" data-cy="shipping-free">¡Gratis!</span>
                                @else
                                    <span data-cy="shipping-cost">S/ 15.00</span>
                                @endif
                            </strong>
                        </div>

                        <div class="summary-line summary-divider">
                            <span>Total estimado</span>
                            <strong id="summary-total" class="total-amount" data-cy="cart-total">S/ {{ number_format($total + ($total >= 200 ? 0 : 15), 2) }}</strong>
                        </div>
                    </div>

                    <div class="cart-summary-notice">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                        <span>Los precios incluyen IGV. El envío se calcula en el checkout.</span>
                    </div>

                    {{-- Botón principal COMPRAR --}}
                    <button type="button" class="btn btn-buy btn-block btn-lg" id="btn-comprar-pedido" @if(auth()->guest()) disabled @endif data-cy="btn-comprar">
                        <span class="btn-content">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12V7H5"></path><path d="M16 7l-4-4-4 4"></path><path d="M12 7v10"></path></svg>
                            {{ auth()->guest() ? 'Inicia sesión para comprar' : 'Comprar (Pre-Pago)' }}
                        </span>
                        <span class="btn-total" data-cy="btn-total">Total: S/ {{ number_format($total + ($total >= 200 ? 0 : 15), 2) }}</span>
                    </button>

                    @if(auth()->guest())
                        <p class="cart-login-notice" data-cy="login-notice">
                            <a href="{{ route('login') }}">Inicia sesión</a> o <a href="{{ route('register') }}">crea tu cuenta</a> para realizar tu compra.
                        </p>
                    @endif

                    <div class="cart-security-badges">
                        <span class="badge-item" data-cy="badge-securia">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                            Compra segura
                        </span>
                        <span class="badge-item" data-cy="badge-hu004">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                            Sin pasarela de pago (HU-004)
                        </span>
                    </div>
                </div>
            </aside>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
// Configuración específica del carrito
window.CartConfig = {
    routes: {
        add: '{{ route("cart.add") }}',
        update: '{{ route("cart.update", ":productId") }}',
        increment: '{{ route("cart.increment", ":productId") }}',
        decrement: '{{ route("cart.decrement", ":productId") }}',
        remove: '{{ route("cart.remove", ":productId") }}',
        clear: '{{ route("cart.clear") }}',
        count: '{{ route("cart.count") }}',
        checkout: '{{ route("orders.create") }}',
    },
    isAuthenticated: {{ auth()->check() ? 'true' : 'false' }},
    csrfToken: '{{ csrf_token() }}',
};
</script>
<script src="{{ asset('js/cart.js') }}" defer></script>
@endpush
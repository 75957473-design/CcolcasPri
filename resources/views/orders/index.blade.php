@extends('layouts.app')

@section('title', 'Mis Pedidos - CColcas')

@section('content')
<div class="container py-6">
    {{-- Breadcrumb --}}
    <nav class="breadcrumb mb-6" aria-label="Navegación">
        <ol class="breadcrumb-list">
            <li><a href="{{ route('home') }}">Inicio</a></li>
            <li aria-current="page">Mis Pedidos</li>
        </ol>
    </nav>

    <div class="page-header">
        <h1 class="page-title">Historial de Pedidos</h1>
        <a href="{{ route('cart.index') }}" class="btn btn-primary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
            Ver Carrito
        </a>
    </div>

    @if($pedidos->isEmpty())
        <div class="orders-empty">
            <svg class="orders-empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M21 15V5a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v10"></path>
                <path d="M3 9l9 9 9-9"></path>
            </svg>
            <h2>No tienes pedidos aún</h2>
            <p>Cuando realices tu primera compra, aparecerá aquí.</p>
            <a href="{{ route('home') }}" class="btn btn-primary mt-4">Explorar productos</a>
        </div>
    @else
        <div class="orders-list">
            @foreach($pedidos as $pedido)
                <article class="order-card" data-order-id="{{ $pedido->id }}" data-cy="order-card">
                    <div class="order-card-header">
                        <div class="order-code-section">
                            <span class="order-code-label">Pedido</span>
                            <strong class="order-code">{{ $pedido->order_code }}</strong>
                        </div>
                        <div class="order-date">{{ $pedido->created_at->format('d/m/Y H:i') }}</div>
                        <div class="order-status status-{{ $pedido->status }}">
                            <span class="status-dot"></span>
                            {{ ucfirst(str_replace('_', ' ', $pedido->status)) }}
                        </div>
                    </div>

                    <div class="order-card-body">
                        <div class="order-summary">
                            <div class="order-items-preview">
                                @foreach($pedido->items->take(3) as $item)
                                    <div class="preview-item">
                                        <img src="{{ $item->product->imagen_url_con_fallback ?? asset('images/productos/placeholder.png') }}" alt="{{ $item->product_name }}" class="preview-thumb">
                                        <span class="preview-name">{{ $item->product_name }}</span>
                                        <span class="preview-qty">x{{ $item->quantity }}</span>
                                    </div>
                                @endforeach
                                @if($pedido->items->count() > 3)
                                    <span class="preview-more">+{{ $pedido->items->count() - 3 }} más</span>
                                @endif
                            </div>
                            <div class="order-total">
                                <span>Total</span>
                                <strong>S/ {{ number_format($pedido->total_amount, 2) }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="order-card-actions">
                        <a href="{{ route('orders.summary', $pedido->id) }}" class="btn btn-outline btn-sm">Ver detalle</a>

                        @if($pedido->canBePaid())
                            <button type="button" class="btn btn-primary btn-sm" data-action="pay" data-order-id="{{ $pedido->id }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                Pagar (HU-004)
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Paginación --}}
        @if($pedidos->hasPages())
            <div class="orders-pagination">
                {{ $pedidos->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
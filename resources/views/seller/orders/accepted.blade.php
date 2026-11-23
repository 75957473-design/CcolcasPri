@extends('layouts.app')

@section('title', 'Pedidos Aceptados - Panel Vendedor CColcas')

@section('content')
<div class="container py-6">
    {{-- Breadcrumb --}}
    <nav class="breadcrumb mb-6" aria-label="Navegación">
        <ol class="breadcrumb-list">
            <li><a href="{{ route('home') }}">Inicio</a></li>
            <li><a href="{{ route('vendedor.pedidos.pendientes') }}">Panel Vendedor</a></li>
            <li aria-current="page">Pedidos Aceptados</li>
        </ol>
    </nav>

    <div class="page-header">
        <h1 class="page-title">Pedidos Aceptados</h1>
        <nav class="seller-tabs" aria-label="Navegación entre secciones">
            <a href="{{ route('vendedor.pedidos.pendientes') }}" class="seller-tab">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <polyline points="16 11 12 15 8 11"></polyline>
                </svg>
                Pendientes
            </a>
            <a href="{{ route('vendedor.pedidos.aceptados') }}" class="seller-tab active" aria-current="page">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                Aceptados ({{ $pedidos->total() }})
            </a>
        </nav>
    </div>

    @if($pedidos->isEmpty())
        {{-- Estado vacío --}}
        <div class="seller-empty-state">
            <svg class="seller-empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <h2>No hay pedidos aceptados</h2>
            <p>Los pedidos aceptados aparecerán aquí.</p>
            <a href="{{ route('vendedor.pedidos.pendientes') }}" class="btn btn-primary mt-4">
                Ver pedidos pendientes
            </a>
        </div>
    @else
        {{-- Lista de pedidos aceptados --}}
        <div class="seller-orders-list">
            @foreach($pedidos as $pedido)
                <article class="seller-order-card accepted" data-order-id="{{ $pedido->id }}">
                    <div class="seller-order-header">
                        <div class="seller-order-code">
                            <span class="seller-order-label">Pedido</span>
                            <strong class="seller-order-code-value">{{ $pedido->order_code }}</strong>
                        </div>
                        <div class="seller-order-date">
                            Creado: {{ $pedido->created_at->format('d/m/Y H:i') }}
                            @if($pedido->accepted_at)
                                <br>Aceptado: {{ $pedido->accepted_at->format('d/m/Y H:i') }}
                            @endif
                        </div>
                        <div class="seller-order-status status-{{ $pedido->status }}">
                            <span class="status-dot"></span>
                            {{ ucfirst(str_replace('_', ' ', $pedido->status)) }}
                        </div>
                    </div>

                    <div class="seller-order-body">
                        <div class="seller-order-customer">
                            <strong>Cliente:</strong> {{ $pedido->user->name }} ({{ $pedido->user->email }})
                            @if($pedido->user->phone)
                                <br><strong>Tel:</strong> {{ $pedido->user->phone }}
                            @endif
                        </div>

                        <div class="seller-order-items">
                            <strong>Productos:</strong>
                            <ul class="seller-items-list">
                                @foreach($pedido->items as $item)
                                    <li>
                                        {{ $item->product_name }} &times; {{ $item->quantity }}
                                        <span class="seller-item-price">S/ {{ number_format($item->subtotal, 2) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="seller-order-address">
                            <strong>Dirección:</strong> {{ nl2br(e($pedido->shipping_address)) }}
                            @if($pedido->notes)
                                <br><strong>Notas:</strong> {{ e($pedido->notes) }}
                            @endif
                        </div>

                        <div class="seller-order-total">
                            <span>Total:</span>
                            <strong class="total-amount">S/ {{ number_format($pedido->total_amount, 2) }}</strong>
                        </div>
                    </div>

                    <div class="seller-order-actions">
                        <span class="badge badge-accepted">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            Aceptado el {{ $pedido->accepted_at?->format('d/m/Y H:i') ?? '—' }}
                        </span>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Paginación --}}
        @if($pedidos->hasPages())
            <div class="seller-pagination">
                {{ $pedidos->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
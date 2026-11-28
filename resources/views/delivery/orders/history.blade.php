@extends('layouts.app')

@section('title', 'Entregas Completadas - Panel Repartidor CColcas')

@section('content')
<div class="container py-6">
    {{-- Breadcrumb --}}
    <nav class="breadcrumb mb-6" aria-label="Navegación">
        <ol class="breadcrumb-list">
            <li><a href="{{ route('home') }}">Inicio</a></li>
            <li><a href="{{ route('repartidor.entregas.pendientes') }}">Panel Repartidor</a></li>
            <li aria-current="page">Entregas Completadas</li>
        </ol>
    </nav>

    <div class="page-header">
        <h1 class="page-title">Entregas Completadas</h1>
        <nav class="delivery-tabs" aria-label="Navegación entre secciones">
            <a href="{{ route('repartidor.entregas.pendientes') }}" class="delivery-tab">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M21 15V5a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v10"></path>
                    <path d="M3 9l9 9 9-9"></path>
                </svg>
                Pendientes
            </a>
            <a href="{{ route('repartidor.entregas.completadas') }}" class="delivery-tab active" aria-current="page">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                Completadas ({{ $pedidos->total() }})
            </a>
        </nav>
    </div>

    @if($pedidos->isEmpty())
        {{-- Estado vacío --}}
        <div class="delivery-empty-state">
            <svg class="delivery-empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <h2>No hay entregas completadas</h2>
            <p>El historial aparecerá aquí cuando confirmes entregas.</p>
        </div>
    @else
        {{-- Lista de entregas completadas --}}
        <div class="delivery-orders-list">
            @foreach($pedidos as $pedido)
                <article class="delivery-order-card delivered">
                    <div class="delivery-order-header">
                        <div class="delivery-order-code">
                            <span class="delivery-order-label">Pedido</span>
                            <strong class="delivery-order-code-value">{{ $pedido->order_code }}</strong>
                        </div>
                        <div class="delivery-order-date">Entregado: {{ $pedido->delivered_at?->format('d/m/Y H:i') ?? '—' }}</div>
                        <div class="delivery-order-status status-entregado">
                            <span class="status-dot"></span>
                            Entregado
                        </div>
                    </div>

                    <div class="delivery-order-body">
                        <div class="delivery-order-customer">
                            <strong>Cliente:</strong> {{ $pedido->user->name }}
                            @if($pedido->user->phone)
                                <br><strong>Tel:</strong> <a href="tel:{{ $pedido->user->phone }}">{{ $pedido->user->phone }}</a>
                            @endif
                            @if($pedido->user->email)
                                <br><strong>Email:</strong> <a href="mailto:{{ $pedido->user->email }}">{{ $pedido->user->email }}</a>
                            @endif
                        </div>

                        <div class="delivery-order-address">
                            <strong>Dirección de entrega:</strong><br>
                            {{ nl2br(e($pedido->shipping_address)) }}
                            @if($pedido->notes)
                                <br><strong>Notas:</strong> {{ e($pedido->notes) }}
                            @endif
                        </div>

                        <div class="delivery-order-items">
                            <strong>Productos entregados:</strong>
                            <ul class="delivery-items-list">
                                @foreach($pedido->items as $item)
                                    <li>
                                        {{ $item->product_name }} &times; {{ $item->quantity }}
                                        <span class="delivery-item-price">S/ {{ number_format($item->subtotal, 2) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="delivery-order-total">
                            <span>Total:</span>
                            <strong class="total-amount">S/ {{ number_format($pedido->total_amount, 2) }}</strong>
                        </div>

                        @if($pedido->deliveryDriver)
                            <div class="delivery-order-driver">
                                <strong>Repartidor:</strong> {{ $pedido->deliveryDriver->name }}
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Paginación --}}
        @if($pedidos->hasPages())
            <div class="delivery-pagination">
                {{ $pedidos->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
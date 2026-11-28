@extends('layouts.app')

@section('title', 'Entregas Pendientes - Panel Repartidor CColcas')

@section('content')
<div class="container py-6">
    {{-- Breadcrumb --}}
    <nav class="breadcrumb mb-6" aria-label="Navegación">
        <ol class="breadcrumb-list">
            <li><a href="{{ route('home') }}">Inicio</a></li>
            <li><a href="{{ route('repartidor.entregas.pendientes') }}">Panel Repartidor</a></li>
            <li aria-current="page">Entregas Pendientes</li>
        </ol>
    </nav>

    <div class="page-header">
        <h1 class="page-title">Entregas Pendientes</h1>
        <nav class="delivery-tabs" aria-label="Navegación entre secciones">
            <a href="{{ route('repartidor.entregas.pendientes') }}" class="delivery-tab active" aria-current="page">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M21 15V5a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v10"></path>
                    <path d="M3 9l9 9 9-9"></path>
                </svg>
                Pendientes ({{ $pedidos->total() }})
            </a>
            <a href="{{ route('repartidor.entregas.completadas') }}" class="delivery-tab">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                Completadas
            </a>
        </nav>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="alert">
            {{ session('success') }}
        </div>
    @endif

    @if($pedidos->isEmpty())
        {{-- Estado vacío --}}
        <div class="delivery-empty-state">
            <svg class="delivery-empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M21 15V5a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v10"></path>
                <path d="M3 9l9 9 9-9"></path>
            </svg>
            <h2>No hay entregas pendientes</h2>
            <p>Todos los pedidos aceptados han sido entregados.</p>
        </div>
    @else
        {{-- Lista de entregas pendientes --}}
        <div class="delivery-orders-list">
            @foreach($pedidos as $pedido)
                <article class="delivery-order-card" data-order-id="{{ $pedido->id }}">
                    <div class="delivery-order-header">
                        <div class="delivery-order-code">
                            <span class="delivery-order-label">Pedido</span>
                            <strong class="delivery-order-code-value">{{ $pedido->order_code }}</strong>
                        </div>
                        <div class="delivery-order-date">Aceptado: {{ $pedido->accepted_at?->format('d/m/Y H:i') ?? '—' }}</div>
                        <div class="delivery-order-status status-{{ $pedido->status }}">
                            <span class="status-dot"></span>
                            {{ ucfirst(str_replace('_', ' ', $pedido->status)) }}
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
                            <strong>Productos a entregar:</strong>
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
                    </div>

                    <div class="delivery-order-actions">
                        <form action="{{ route('repartidor.entregas.confirmar', $pedido) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="btn btn-deliver"
                                    dusk="btn-confirmar-entrega-{{ $pedido->id }}"
                                    aria-label="Confirmar entrega del pedido {{ $pedido->order_code }}">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                </svg>
                                Confirmar Entrega
                            </button>
                        </form>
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
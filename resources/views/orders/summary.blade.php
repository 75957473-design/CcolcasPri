@extends('layouts.app')

@section('title', 'Pedido Registrado #' . $order->order_code . ' - CColcas')

@section('content')
<div class="container py-6">
    {{-- Breadcrumb --}}
    <nav class="breadcrumb mb-6" aria-label="Navegación">
        <ol class="breadcrumb-list">
            <li><a href="{{ route('home') }}">Inicio</a></li>
            <li><a href="{{ route('cart.index') }}">Carrito</a></li>
            <li aria-current="page">Pedido {{ $order->order_code }}</li>
        </ol>
    </nav>

    {{-- Header de éxito --}}
    <div class="order-success-header">
        <div class="success-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
        </div>
        <h1 class="page-title">¡Pedido Registrado!</h1>
        <p class="order-code">Código de orden: <strong data-cy="order-code">{{ $order->order_code }}</strong></p>

        <div class="order-status-badge status-{{ $order->status }}">
            <span class="status-dot"></span>
            <span>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
        </div>

        <p class="order-status-note">
            Tu pedido ha sido guardado en el sistema con estado <strong>"Pendiente de pago"</strong>.
            No se ha procesado ningún pago. La gestión de pago se realizará en la siguiente fase (HU-004).
        </p>
    </div>

    <div class="order-layout">
        {{-- Detalles del pedido --}}
        <section class="order-details-section" aria-labelledby="order-details-title">
            <h2 id="order-details-title" class="section-title">Detalle del Pedido</h2>

            <div class="order-info-grid">
                <div class="order-info-card">
                    <h3>Información del Pedido</h3>
                    <dl class="order-info-list">
                        <div>
                            <dt>Código de orden</dt>
                            <dd>{{ $order->order_code }}</dd>
                        </div>
                        <div>
                            <dt>Fecha</dt>
                            <dd>{{ $order->created_at->format('d/m/Y H:i:s') }}</dd>
                        </div>
                        <div>
                            <dt>Estado</dt>
                            <dd><span class="badge status-{{ $order->status }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span></dd>
                        </div>
                        <div>
                            <dt>Total</dt>
                            <dd class="total-amount">S/ {{ number_format($order->total_amount, 2) }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="order-info-card">
                    <h3>Dirección de Envío</h3>
                    <address class="order-address">
                        {{ nl2br(e($order->shipping_address)) }}
                    </address>
                    @if($order->notes)
                        <div class="order-notes">
                            <strong>Notas:</strong> {{ e($order->notes) }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- Tabla de productos --}}
            <div class="order-items-table">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Producto</th>
                            <th scope="col">Precio Unit.</th>
                            <th scope="col">Cantidad</th>
                            <th scope="col">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td>
                                    <div class="order-item-info">
                                        <img src="{{ $item->product->imagen_url_con_fallback }}" alt="{{ $item->product_name }}" class="order-item-thumb">
                                        <div>
                                            <strong>{{ $item->product_name }}</strong>
                                            @if($item->product)
                                                <br><small class="text-muted">{{ $item->product->categoria }}</small>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>S/ {{ number_format($item->unit_price, 2) }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>S/ {{ number_format($item->subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-total">
                            <th colspan="3" scope="row">Total</th>
                            <td class="total-amount">S/ {{ number_format($total, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- Próximos pasos / HU-004 --}}
        <section class="order-next-steps" aria-labelledby="next-steps-title">
            <h2 id="next-steps-title" class="section-title">Próximos Pasos</h2>

            <div class="steps-timeline">
                <div class="step completed">
                    <div class="step-marker"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg></div>
                    <div class="step-content">
                        <h3>Pedido Registrado</h3>
                        <p>Tu orden ha sido guardada en el sistema (HU-003)</p>
                    </div>
                </div>

                <div class="step current">
                    <div class="step-marker"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle></svg></div>
                    <div class="step-content">
                        <h3>Pendiente de Pago</h3>
                        <p>Esperando procesamiento de pago (HU-004)</p>
                    </div>
                </div>

                <div class="step pending">
                    <div class="step-marker"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12V7H5"></path><path d="M16 7l-4-4-4 4"></path></svg></div>
                    <div class="step-content">
                        <h3>Pagado</h3>
                        <p>Confirmación de pago y preparación</p>
                    </div>
                </div>

                <div class="step pending">
                    <div class="step-marker"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"></path><path d="M12 5l7 7-7 7"></path></svg></div>
                    <div class="step-content">
                        <h3>Enviado</h3>
                        <p>En camino a tu dirección</p>
                    </div>
                </div>

                <div class="step pending">
                    <div class="step-marker"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15V5a2 2 0 0 0-2-2H9a2 2 0 0 0-2 2v10"></path><path d="M3 9l9 9 9-9"></path></svg></div>
                    <div class="step-content">
                        <h3>Entregado</h3>
                        <p>Pedido completado exitosamente</p>
                    </div>
                </div>
            </div>

            <div class="order-actions mt-6">
                <a href="{{ route('orders.index') }}" class="btn btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                    Ver mis pedidos
                </a>
                <a href="{{ route('home') }}" class="btn btn-outline">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    Seguir comprando
                </a>
            </div>

            <div class="order-hu004-notice">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                <div>
                    <strong>Nota para desarrollo (HU-004):</strong>
                    Este pedido está listo para la integración de pasarela de pago. Los datos guardados incluyen:
                    <ul>
                        <li>Código único: {{ $order->order_code }}</li>
                        <li>Comprador: {{ $order->user->name }} (ID: {{ $order->user_id }})</li>
                        <li>{{ $itemCount }} productos con precios y cantidades exactas</li>
                        <li>Total: S/ {{ number_format($total, 2) }}</li>
                        <li>Estado inicial: <code>pendiente_pago</code></li>
                        <li>Dirección de envío registrada</li>
                    </ul>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
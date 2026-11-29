<?php
/**
 * Componente: Estado Vacío (Empty State)
 * CA-08: Componente Blade para cuando una categoría no tiene productos
 *
 * @prop string $icon SVG icon name o custom SVG
 * @prop string $title Título principal
 * @prop string $message Mensaje descriptivo
 * @prop string $actionText Texto del botón de acción
 * @prop string $actionUrl URL del botón de acción
 * @prop string $variant Variante visual: default, search, category, cart
 */
$icon = $icon ?? 'box';
$title = $title ?? 'No hay productos disponibles';
$message = $message ?? 'Esta categoría aún no tiene productos registrados.';
$actionText = $actionText ?? 'Ver todo el catálogo';
$actionUrl = $actionUrl ?? route('home');
$variant = $variant ?? 'default';
?>

<div class="empty-state empty-state--{{ $variant }}" role="status" aria-live="polite" data-cy="empty-state">
    <div class="empty-state-icon" aria-hidden="true">
        @switch($icon)
            @case('box')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                </svg>
                @break
            @case('search')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    <path d="M8 8l6 6M14 8l-6 6" stroke="var(--color-texto-secundario)" stroke-width="1.5" opacity="0.5"></path>
                </svg>
                @break
            @case('category')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                    <path d="M8 14v0.5" opacity="0.5"></path>
                    <path d="M16 14v0.5" opacity="0.5"></path>
                </svg>
                @break
            @case('cart')
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
                @break
            @default
                {{ $icon }}
        @endswitch
    </div>

    <h3 class="empty-state-title">{{ $title }}</h3>
    <p class="empty-state-message">{{ $message }}</p>

    @if($actionText && $actionUrl)
        <a href="{{ $actionUrl }}" class="btn btn-primary empty-state-action">
            {{ $actionText }}
        </a>
    @endif
</div>
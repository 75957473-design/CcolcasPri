<?php
/**
 * Componente: Dropdown de Categorías
 * CA-03: Menú desplegable con las 4 categorías oficiales de CColcas
 * Accesible en Web y Móvil
 *
 * @prop array $categorias Lista de categorías oficiales
 * @prop array $conteoCategorias Conteo de productos por categoría
 * @prop string|null $categoriaActual Categoría actualmente seleccionada
 */
$categorias = $categorias ?? [];
$conteoCategorias = $conteoCategorias ?? [];
$categoriaActual = $categoriaActual ?? null;
?>

<div class="categoria-dropdown" role="menu" aria-label="Categorías de productos" data-cy="category-dropdown">
    {{-- Botón principal del dropdown --}}
    <button type="button"
            class="categoria-toggle btn btn-category"
            aria-haspopup="true"
            aria-expanded="false"
            aria-controls="categoria-menu"
            data-categoria-toggle
            data-cy="category-dropdown-toggle">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
        <span class="text">Categorías</span>
        <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <polyline points="6 9 12 15 18 9"></polyline>
        </svg>
    </button>

    {{-- Menú dropdown --}}
    <div class="categoria-menu" id="categoria-menu" role="menu" aria-orientation="vertical" hidden>
        <div class="categoria-menu-header">
            <h3>Categorías de Limpieza CColcas</h3>
            <button type="button" class="categoria-close" aria-label="Cerrar categorías" data-categoria-close data-cy="category-close">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>

        <ul class="categoria-list" role="none">
            @foreach($categorias as $categoria)
                <?php
                    $count = $conteoCategorias[$categoria] ?? 0;
                    $isActive = $categoriaActual === $categoria;
                    $hasProducts = $count > 0;
                ?>
                <li role="none">
                    <a href="{{ route('home', ['categoria' => $categoria]) }}"
                       class="categoria-item {{ $isActive ? 'active' : '' }} {{ !$hasProducts ? 'empty' : '' }}"
                       role="menuitem"
                       aria-current="{{ $isActive ? 'page' : 'false' }}"
                       {{ !$hasProducts ? 'aria-disabled="true" tabindex="-1"' : '' }}
                       data-cy="category-item-{{ $loop->index }}">
                        <span class="categoria-icon" aria-hidden="true">
                            @switch($categoria)
                                @case('Productos para la casa')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                                @break
                                @case('Productos para la cocina')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><path d="M12 2v9"></path></svg>
                                @break
                                @case('Productos para el baño')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h4z"></path><path d="M8 6h8"></path><path d="M8 10h8"></path><path d="M8 14h8"></path><path d="M8 18h8"></path></svg>
                                @break
                                @case('Productos para la limpieza del suelo')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="4 14 8 10 16 18 20 14"></polyline><path d="M4 10v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"></path></svg>
                                @break
                            @endswitch
                        </span>
                        <span class="categoria-name" data-cy="category-name">{{ $categoria }}</span>
                        @if($hasProducts)
                            <span class="categoria-count" data-cy="category-count">{{ $count }}</span>
                        @else
                            <span class="categoria-empty-badge" data-cy="category-empty">Sin productos</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="categoria-footer">
            <a href="{{ route('home') }}" class="categoria-view-all" data-cy="view-all">Ver todos los productos</a>
        </div>
    </div>
</div>
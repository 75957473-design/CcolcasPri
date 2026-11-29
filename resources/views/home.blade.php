@extends('layouts.app')

@section('title', 'Catálogo de Productos de Limpieza CColcas')

@section('content')
<div class="page-home">
    {{-- Hero Section / Banner Principal --}}
    <section class="hero" aria-labelledby="hero-title">
        <div class="container">
            <div class="hero-content">
                <h1 id="hero-title" class="hero-title">
                    <span class="hero-brand">CColcas</span>
                    <span class="hero-tagline">Productos de Limpieza Profesional</span>
                </h1>
                <p class="hero-description">
                    Descubre nuestra línea completa de productos de limpieza para el hogar.
                    Calidad, rendimiento y los mejores precios del mercado boliviano.
                </p>
                <div class="hero-actions">
                    <a href="#productos" class="btn btn-primary btn-lg">Ver Catálogo</a>
                    <a href="#productos" class="btn btn-outline btn-lg">Ofertas de la Semana</a>
                </div>
                <div class="hero-stats" aria-label="Estadísticas de CColcas">
                    <div class="stat">
                        <strong class="stat-number" data-count="{{ $productos->total() ?? 0 }}">{{ $productos->total() ?? 0 }}</strong>
                        <span class="stat-label">Productos</span>
                    </div>
                    <div class="stat">
                        <strong class="stat-number">4</strong>
                        <span class="stat-label">Categorías</span>
                    </div>
                    <div class="stat">
                        <strong class="stat-number">{{ $destacados->count() ?? 0 }}</strong>
                        <span class="stat-label">Destacados</span>
                    </div>
                    <div class="stat">
                        <strong class="stat-number">100%</strong>
                        <span class="stat-label">Boliviano</span>
                    </div>
                </div>
            </div>
            <div class="hero-visual" aria-hidden="true">
                <div class="hero-image-wrapper">
                    <img src="{{ asset('images/hero/hero-products.svg') }}"
                         alt="Productos CColcas"
                         class="hero-image"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="hero-placeholder" style="display: none;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Sección de Categorías Rápidas (Chips) --}}
    <section class="quick-categories" aria-labelledby="quick-cats-title">
        <div class="container">
            <h2 id="quick-cats-title" class="section-title">Comprar por Categoría</h2>
            <div class="quick-categories" role="list" aria-label="Categorías de productos" data-cy="category-chips">
                @foreach($categorias as $categoria)
                    <?php
                        $count = $conteoCategorias[$categoria] ?? 0;
                        $isActive = request('categoria') === $categoria;
                        $icon = match($categoria) {
                            'Productos para la casa' => 'home',
                            'Productos para la cocina' => 'utensils',
                            'Productos para el baño' => 'bath',
                            'Productos para la limpieza del suelo' => 'droplet',
                            default => 'box'
                        };
                    ?>
                    <a href="{{ route('home', ['categoria' => $categoria]) }}"
                       class="category-chip {{ $isActive ? 'active' : '' }} {{ $count === 0 ? 'empty' : '' }}"
                       role="listitem"
                       aria-current="{{ $isActive ? 'true' : 'false' }}"
                       {{ $count === 0 ? 'aria-disabled="true" tabindex="-1"' : '' }}
                       data-cy="category-chip-{{ $loop->index }}">
                        <span class="chip-icon" aria-hidden="true">
                            @switch($icon)
                                @case('home')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                                @break
                                @case('utensils')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"></path><path d="M7 2v20"></path><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h4z"></path></svg>
                                @break
                                @case('bath')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h4z"></path><path d="M8 6h8"></path><path d="M8 10h8"></path><path d="M8 14h8"></path><path d="M8 18h8"></path></svg>
                                @break
                                @case('droplet')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2.69a5.5 5.5 0 0 1 7.79 4.32A5.5 5.5 0 0 1 12 21.31 5.5 5.5 0 0 1 4.21 17a5.5 5.5 0 0 1 7.79-14.32z"></path></svg>
                                @break
                            @endswitch
                        </span>
                        <span class="chip-name" data-cy="category-name">{{ $categoria }}</span>
                        @if($count > 0)
                            <span class="chip-count" data-cy="category-count">{{ $count }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Sección Principal de Productos --}}
    <section id="productos" class="products-section" aria-labelledby="products-title">
        <div class="container">
            <div class="products-header">
                <div class="products-header-left">
                    <h2 id="products-title" class="section-title">
                        {{ request('categoria')
                            ? 'Categoría: ' . request('categoria')
                            : (request('buscar')
                                ? 'Resultados para: "' . e(request('buscar')) . '"'
                                : 'Nuestros Productos') }}
                    </h2>
                    <p class="products-count" aria-live="polite">
                        {{ $productos->total() }} producto{{ $productos->total() !== 1 ? 's' : '' }} encontrado{{ $productos->total() !== 1 ? 's' : '' }}
                    </p>
                </div>

                @if($productos->total() > 0)
                    <div class="products-toolbar">
                        <div class="sort-select">
                            <label for="sort-select" class="sr-only">Ordenar por</label>
                            <select id="sort-select" name="sort" aria-label="Ordenar productos" data-cy="sort-select">
                                <option value="relevancia" selected>Relevancia</option>
                                <option value="precio-asc">Precio: Menor a Mayor</option>
                                <option value="precio-desc">Precio: Mayor a Menor</option>
                                <option value="nuevos">Más Nuevos</option>
                                <option value="ofertas">Con Oferta</option>
                            </select>
                        </div>
                        <div class="view-toggle" role="group" aria-label="Vista de productos">
                            <button type="button" class="view-btn active" data-view="grid" aria-label="Vista en cuadrícula" aria-pressed="true" data-cy="view-grid">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect></svg>
                            </button>
                            <button type="button" class="view-btn" data-view="list" aria-label="Vista en lista" aria-pressed="false" data-cy="view-list">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Grid de Productos --}}
            <div class="products-grid" id="products-grid" role="list" aria-label="Lista de productos" data-cy="products-grid">
                @forelse($productos as $producto)
                    <x-product-card :producto="$producto" />
                @empty
                    {{-- Estado Vacío - CA-08 --}}
                    @if(request('buscar'))
                        <x-empty-state
                            icon="search"
                            title="No se encontraron productos"
                            message="No hay productos que coincidan con '<strong>{{ e(request('buscar')) }}</strong>'. Intenta con otros términos o revisa la ortografía."
                            action-text="Ver todo el catálogo"
                            action-url="{{ route('home') }}"
                            variant="search"
                        />
                    @elseif(request('categoria'))
                        <x-empty-state
                            icon="category"
                            title="Categoría sin productos"
                            message="La categoría '<strong>{{ e(request('categoria')) }}</strong>' aún no tiene productos registrados. Pronto tendremos novedades."
                            action-text="Ver otras categorías"
                            action-url="{{ route('home') }}"
                            variant="category"
                        />
                    @else
                        <x-empty-state
                            icon="box"
                            title="Catálogo vacío"
                            message="Aún no hay productos publicados en el catálogo CColcas."
                            action-text="Contactar ventas"
                            action-url="mailto:ventas@ccolcas.com"
                            variant="default"
                        />
                    @endif
                @endforelse
            </div>

            {{-- Paginación --}}
            @if($productos->hasPages())
                <div class="products-pagination" aria-label="Paginación de productos">
                    {{ $productos->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>

    {{-- Sección de Productos Destacados (si no hay filtro activo) --}}
    @if(!request('categoria') && !request('buscar') && $destacados->count() > 0)
        <section class="featured-section" aria-labelledby="featured-title">
            <div class="container">
                <div class="section-header">
                    <h2 id="featured-title" class="section-title">⭐ Productos Destacados</h2>
                    <p class="section-subtitle">Nuestra selección especial con las mejores ofertas</p>
                </div>
                <div class="featured-grid" role="list">
                    @foreach($destacados as $producto)
                        <x-product-card :producto="$producto" :compacto="true" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Banner de Confianza / Beneficios --}}
    <section class="benefits" aria-labelledby="benefits-title">
        <div class="container">
            <h2 id="benefits-title" class="sr-only">Por qué elegir CColcas</h2>
            <div class="benefits-grid">
                <article class="benefit">
                    <div class="benefit-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    </div>
                    <h3>Calidad Garantizada</h3>
                    <p>Productos probados y certificados para el hogar boliviano</p>
                </article>
                <article class="benefit">
                    <div class="benefit-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path></svg>
                    </div>
                    <h3>Entrega Rápida</h3>
                    <p>Envíos a todo Bolivia en 24-48 horas hábiles</p>
                </article>
                <article class="benefit">
                    <div class="benefit-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    </div>
                    <h3>Mejor Precio</h3>
                    <p>Precios directos de fábrica sin intermediarios</p>
                </article>
                <article class="benefit">
                    <div class="benefit-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                    <h3>Satisfacción Total</h3>
                    <p>Garantía de devolución 30 días sin preguntas</p>
                </article>
            </div>
        </div>
    </section>

    {{-- Newsletter / CTA Final --}}
    <section class="newsletter" aria-labelledby="newsletter-title">
        <div class="container">
            <div class="newsletter-content">
                <h2 id="newsletter-title">¿Quieres las mejores ofertas?</h2>
                <p>Suscríbete a nuestro boletín y recibe descuentos exclusivos en productos CColcas</p>
                <form class="newsletter-form" action="#" method="POST" aria-label="Suscripción al boletín">
                    <label for="newsletter-email" class="sr-only">Tu correo electrónico</label>
                    <input type="email" id="newsletter-email" name="email" placeholder="tu@email.com" required autocomplete="email">
                    <button type="submit" class="btn btn-primary">Suscribirme</button>
                </form>
                <p class="newsletter-privacy">No hacemos spam. Tu email está seguro con nosotros.</p>
            </div>
        </div>
    </section>
</div>
@endsection
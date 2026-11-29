<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CColcas - Productos de limpieza profesional para el hogar. Catálogo oficial con las mejores ofertas.">
    <meta name="theme-color" content="#800020">
    <title>{{ config('app.name', 'CColcas') }} - {{ $title ?? 'Catálogo de Productos de Limpieza' }}</title>

    {{-- Vite para assets compilados (CSS + JS) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    {{-- Header / Navbar --}}
    <header class="header" role="banner">
        <div class="header-top">
            <div class="container">
                <div class="header-top-content">
                    <div class="header-contact">
                        <span class="header-phone">📞 <a href="tel:+51987654321">987-654-321</a></span>
                        <span class="header-location">📍 Cusco, Perú</span>
                        <span class="header-shipping">🚚 Envío gratis desde S/ 200</span>
                    </div>
                    <div class="header-actions">
                        @guest
                            <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Iniciar Sesión</a>
                            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Registrarse</a>
                        @else
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm" data-cy="btn-logout">Cerrar Sesión</button>
                            </form>
                        @endguest
                        <button class="btn btn-icon btn-cart" aria-label="Carrito de compras" data-cart-toggle data-cy="btn-cart">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            <span class="cart-count" id="cart-count" data-cy="cart-count">{{ auth()->check() ? auth()->user()->cart_count : 0 }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <nav class="header-main" role="navigation" aria-label="Navegación principal">
            <div class="container">
                <div class="header-main-content">
                    {{-- Logo --}}
                    <a href="{{ route('home') }}" class="header-logo" aria-label="CColcas - Inicio">
                        <svg class="logo-icon" viewBox="0 0 60 60" aria-hidden="true">
                            <circle cx="30" cy="30" r="28" fill="var(--color-primario)"/>
                            <text x="30" y="38" text-anchor="middle" fill="var(--color-secundario)" font-size="24" font-weight="bold" font-family="Arial">CC</text>
                        </svg>
                        <span class="logo-text">CColcas</span>
                        <span class="logo-tagline">Limpieza Profesional</span>
                    </a>

                    {{-- Buscador --}}
                    <div class="header-search" role="search">
                        <form id="search-form" action="{{ route('home') }}" method="GET">
                            <label for="search-input" class="sr-only">Buscar productos</label>
                            <div class="search-wrapper">
                                <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <input type="search" id="search-input" name="buscar" placeholder="Buscar productos de limpieza..." value="{{ request('buscar') }}" autocomplete="off" aria-describedby="search-hint" data-cy="search-input">
                                <button type="submit" class="btn btn-search" aria-label="Buscar" data-cy="btn-search">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                </button>
                            </div>
                            <div id="search-suggestions" class="search-suggestions" role="listbox" aria-label="Sugerencias"></div>
                            <span id="search-hint" class="search-hint">Escribe para filtrar en tiempo real</span>
                        </form>
                    </div>

                    {{-- Categorías Dropdown --}}
                    <div class="header-categorias">
                        <x-category-dropdown
                            :categorias="$categorias ?? []"
                            :conteo-categorias="$conteoCategorias ?? []"
                            :categoria-actual="request('categoria')"
                        />
                    </div>
                </div>
            </div>
        </nav>

        {{-- Mobile Menu Toggle --}}
        <button class="mobile-menu-toggle" aria-expanded="false" aria-controls="mobile-menu" aria-label="Abrir menú">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
        </button>

        {{-- Mobile Menu --}}
        <div class="mobile-menu" id="mobile-menu" role="navigation" aria-label="Menú móvil">
            <div class="mobile-search">
                <form action="{{ route('home') }}" method="GET">
                    <input type="search" name="buscar" placeholder="Buscar productos..." value="{{ request('buscar') }}">
                    <button type="submit">Buscar</button>
                </form>
            </div>
            <nav class="mobile-categorias">
                <h3>Categorías</h3>
                <ul>
                    @foreach($categorias ?? [] as $cat)
                        <li>
                            <a href="{{ route('home', ['categoria' => $cat]) }}" class="{{ request('categoria') === $cat ? 'active' : '' }}">
                                {{ $cat }}
                                @if(($conteoCategorias[$cat] ?? 0) > 0)
                                    <span class="badge">{{ $conteoCategorias[$cat] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </header>

    {{-- Main Content --}}
    <main id="main-content" role="main">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="footer" role="contentinfo">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <div class="footer-logo">
                        <svg viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="28" fill="var(--color-primario)"/><text x="30" y="38" text-anchor="middle" fill="var(--color-secundario)" font-size="24" font-weight="bold">CC</text></svg>
                        <span>CColcas</span>
                    </div>
                    <p>Productos de limpieza profesional para el hogar peruano. Calidad, confianza y tradición.</p>
                    <div class="footer-social">
                        <a href="#" aria-label="Facebook"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a>
                        <a href="#" aria-label="Instagram"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg></a>
                        <a href="#" aria-label="WhatsApp"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.472.099-.174.05-.372-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378 9.86 9.86 0 0 1-.473-.225l-.052-.032c-.895-.54-1.638-1.312-1.92-1.972a9.874 9.874 0 0 1-.33-2.53c.015-.7.118-1.278.37-1.754.573-1.012 1.49-1.868 3.16-2.507l-.386-1.293c-.038-.143.063-.248.177-.296a.261.261 0 0 1 .169-.034c.125.02.372.11.728.345 2.036 1.341 3.366 3.088 3.62 3.519.252.43.252.906.126 1.158-.14.265-.506.746-1.076 1.484l-.114.143c-.133.17-.22.346-.294.52l-.34 1.072c-.042.161.046.337.212.38.144.037 2.008.401 2.008 2.724 0 2.205-1.427 3.867-3.35 3.933-.347.012-.693.012-1.041.012-.27 0-.539-.004-.81-.015z"/></svg></a>
                    </div>
                </div>

                <div class="footer-links">
                    <h4>Enlaces Rápidos</h4>
                    <ul>
                        <li><a href="{{ route('home') }}">Catálogo Completo</a></li>
                        <li><a href="{{ route('home', ['categoria' => 'Productos para la casa']) }}">Productos para la Casa</a></li>
                        <li><a href="{{ route('home', ['categoria' => 'Productos para la cocina']) }}">Productos para la Cocina</a></li>
                        <li><a href="{{ route('home', ['categoria' => 'Productos para el baño']) }}">Productos para el Baño</a></li>
                        <li><a href="{{ route('home', ['categoria' => 'Productos para la limpieza del suelo']) }}">Limpieza del Suelo</a></li>
                        <li><a href="#">Ofertas Especiales</a></li>
                    </ul>
                </div>

                <div class="footer-links">
                    <h4>Atención al Cliente</h4>
                    <ul>
                        <li><a href="#">Preguntas Frecuentes</a></li>
                        <li><a href="#">Política de Envíos</a></li>
                        <li><a href="#">Devoluciones y Garantía</a></li>
                        <li><a href="#">Términos y Condiciones</a></li>
                        <li><a href="#">Privacidad</a></li>
                        <li><a href="#">Contacto</a></li>
                    </ul>
                </div>

                <div class="footer-contact">
                    <h4>Contacto</h4>
                    <ul>
                        <li>📞 <a href="tel:+51987654321">987-654-321</a></li>
                        <li>📧 <a href="mailto:info@ccolcas.com">info@ccolcas.com</a></li>
                        <li>📍 Av. El Sol #456, Cusco</li>
                        <li>🕐 Lun-Vie: 8:00 - 18:00</li>
                        <li>🕐 Sáb: 9:00 - 13:00</li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; {{ date('Y') }} CColcas. Todos los derechos reservados. Hecho con ❤️ en Perú.</p>
            </div>
        </div>
    </footer>

    {{-- Cart Sidebar (Offcanvas) --}}
    <aside class="cart-sidebar" id="cart-sidebar" role="dialog" aria-label="Carrito de compras" aria-hidden="true">
        <div class="cart-header">
            <h3>Tu Carrito</h3>
            <button class="cart-close" aria-label="Cerrar carrito">&times;</button>
        </div>
        <div class="cart-body" id="cart-body">
            <div class="cart-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                <p>Tu carrito está vacío</p>
                <a href="{{ route('home') }}" class="btn btn-primary">Seguir comprando</a>
            </div>
        </div>
        <div class="cart-footer" id="cart-footer" style="display: none;">
            <div class="cart-summary">
                <span>Subtotal</span>
                <strong id="cart-subtotal">S/ 0.00</strong>
            </div>
            <div class="cart-summary">
                <span>Envío</span>
                <strong id="cart-shipping">Calculando...</strong>
            </div>
            <div class="cart-summary cart-total">
                <span>Total</span>
                <strong id="cart-total">S/ 0.00</strong>
            </div>
            <button class="btn btn-primary btn-block" id="checkout-btn">Proceder al Pago</button>
            <a href="#" class="btn btn-outline btn-block">Ver Carrito Completo</a>
        </div>
    </aside>
    <div class="cart-overlay" id="cart-overlay" aria-hidden="true"></div>

    {{-- Toast Container --}}
    <div class="toast-container" id="toast-container" role="region" aria-live="polite" aria-label="Notificaciones"></div>

    {{-- Scripts globales --}}
    <script>
        // Configuración global para JavaScript
        window.CColcas = {
            baseUrl: '{{ url('/') }}',
            assetUrl: '{{ asset('') }}',
            csrfToken: '{{ csrf_token() }}',
            locale: '{{ app()->getLocale() }}',
        };
    </script>

    @stack('scripts')
</body>
</html>
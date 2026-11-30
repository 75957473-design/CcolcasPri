/**
 * CColcas - Frontend Application
 * Funcionalidades:
 * - Búsqueda en tiempo real (debounced)
 * - Persistencia de carrito en localStorage
 * - Interacciones UI (dropdowns, modals, toasts)
 * - Lazy loading de imágenes
 */

import './bootstrap';

// Configuración global
window.CColcas = window.CColcas || {
    baseUrl: '/',
    assetUrl: '/',
    csrfToken: '',
    locale: 'es'
};

/**
 * Utilidades
 */
const Utils = {
    // Debounce function
    debounce(fn, delay) {
        let timeoutId;
        return (...args) => {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => fn.apply(this, args), delay);
        };
    },

    // Throttle function
    throttle(fn, limit) {
        let inThrottle;
        return (...args) => {
            if (!inThrottle) {
                fn.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },

    // Formatear precio en soles peruanos
    formatPrice(price) {
        return new Intl.NumberFormat('es-PE', {
            style: 'currency',
            currency: 'PEN',
            minimumFractionDigits: 2
        }).format(price);
    },

    // Sanitizar HTML para prevenir XSS
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },

    // Generar ID único
    generateId() {
        return Date.now().toString(36) + Math.random().toString(36).substr(2);
    }
};

/**
 * Gestor del Carrito (localStorage)
 */
const CartManager = {
    STORAGE_KEY: 'ccolcas_cart',

    getCart() {
        try {
            return JSON.parse(localStorage.getItem(this.STORAGE_KEY) || '[]');
        } catch (e) {
            console.error('Error reading cart:', e);
            return [];
        }
    },

    saveCart(cart) {
        try {
            localStorage.setItem(this.STORAGE_KEY, JSON.stringify(cart));
            this.notifyChange(cart);
        } catch (e) {
            console.error('Error saving cart:', e);
        }
    },

    add(product) {
        const cart = this.getCart();
        const existingIndex = cart.findIndex(item => item.id === product.id);

        if (existingIndex >= 0) {
            cart[existingIndex].quantity += product.quantity || 1;
        } else {
            cart.push({
                id: product.id,
                name: product.name,
                price: parseFloat(product.price),
                image: product.image || '',
                quantity: product.quantity || 1,
                addedAt: Date.now()
            });
        }

        this.saveCart(cart);
        return cart;
    },

    updateQuantity(id, quantity) {
        const cart = this.getCart();
        const index = cart.findIndex(item => item.id === id);

        if (index >= 0) {
            if (quantity <= 0) {
                cart.splice(index, 1);
            } else {
                cart[index].quantity = quantity;
            }
            this.saveCart(cart);
        }
        return cart;
    },

    remove(id) {
        const cart = this.getCart().filter(item => item.id !== id);
        this.saveCart(cart);
        return cart;
    },

    clear() {
        this.saveCart([]);
    },

    getTotalItems() {
        return this.getCart().reduce((sum, item) => sum + item.quantity, 0);
    },

    getSubtotal() {
        return this.getCart().reduce((sum, item) => sum + (item.price * item.quantity), 0);
    },

    getShipping(subtotal) {
        return subtotal >= 200 ? 0 : 15;
    },

    getTotal() {
        const subtotal = this.getSubtotal();
        return subtotal + this.getShipping(subtotal);
    },

    // Event system
    listeners: new Set(),
    subscribe(fn) {
        this.listeners.add(fn);
        return () => this.listeners.delete(fn);
    },
    notifyChange(cart) {
        this.listeners.forEach(fn => fn(cart));
        // También disparar evento global
        window.dispatchEvent(new CustomEvent('ccolcas:cart-updated', { detail: { cart } }));
    }
};

/**
 * Buscador en Tiempo Real
 */
const SearchManager = {
    input: null,
    suggestionsBox: null,
    debouncedSearch: null,
    currentQuery: '',
    abortController: null,

    init(inputSelector = '#search-input', suggestionsSelector = '#search-suggestions') {
        this.input = document.querySelector(inputSelector);
        this.suggestionsBox = document.querySelector(suggestionsSelector);

        if (!this.input || !this.suggestionsBox) return;

        this.debouncedSearch = Utils.debounce(this.performSearch.bind(this), 250);

        this.input.addEventListener('input', (e) => this.onInput(e));
        this.input.addEventListener('focus', (e) => this.onFocus(e));
        document.addEventListener('click', (e) => this.onDocumentClick(e));

        // Keyboard navigation
        this.input.addEventListener('keydown', (e) => this.onKeydown(e));
    },

    onInput(e) {
        const query = e.target.value.trim().toLowerCase();
        this.currentQuery = query;

        if (query.length < 2) {
            this.hideSuggestions();
            return;
        }

        this.debouncedSearch(query);
    },

    onFocus(e) {
        if (this.currentQuery.length >= 2) {
            this.performSearch(this.currentQuery);
        }
    },

    onDocumentClick(e) {
        if (!this.input.contains(e.target) && !this.suggestionsBox.contains(e.target)) {
            this.hideSuggestions();
        }
    },

    onKeydown(e) {
        const items = this.suggestionsBox.querySelectorAll('.suggestion-item');
        if (!items.length) return;

        const activeIndex = Array.from(items).findIndex(item => item.classList.contains('active'));

        switch (e.key) {
            case 'ArrowDown':
                e.preventDefault();
                this.navigateSuggestions(items, activeIndex, 1);
                break;
            case 'ArrowUp':
                e.preventDefault();
                this.navigateSuggestions(items, activeIndex, -1);
                break;
            case 'Enter':
                if (activeIndex >= 0) {
                    e.preventDefault();
                    items[activeIndex].click();
                }
                break;
            case 'Escape':
                this.hideSuggestions();
                this.input.blur();
                break;
        }
    },

    navigateSuggestions(items, activeIndex, direction) {
        items.forEach(item => item.classList.remove('active'));
        let newIndex = activeIndex + direction;
        if (newIndex < 0) newIndex = items.length - 1;
        if (newIndex >= items.length) newIndex = 0;
        items[newIndex].classList.add('active');
        items[newIndex].scrollIntoView({ block: 'nearest' });
    },

    async performSearch(query) {
        if (this.abortController) this.abortController.abort();
        this.abortController = new AbortController();

        try {
            const url = `${CColcas.baseUrl}/api/buscar?q=${encodeURIComponent(query)}&limit=8`;
            const response = await fetch(url, {
                signal: this.abortController.signal,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) throw new Error('Search failed');
            const data = await response.json();

            this.renderSuggestions(data.productos || []);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('Search error:', error);
                this.hideSuggestions();
            }
        }
    },

    renderSuggestions(productos) {
        if (!productos.length) {
            this.hideSuggestions();
            return;
        }

        this.suggestionsBox.innerHTML = productos.map(p => `
            <a href="${CColcas.baseUrl}/producto/${p.id}" class="suggestion-item" role="option" data-id="${p.id}">
                <img src="${Utils.escapeHtml(p.imagen_url_con_fallback || `${CColcas.assetUrl}/images/productos/placeholder.png`)}"
                     alt="" class="suggestion-image" loading="lazy">
                <div class="suggestion-info">
                    <span class="suggestion-name">${Utils.escapeHtml(p.nombre)}</span>
                    <span class="suggestion-category">${Utils.escapeHtml(p.categoria)}</span>
                    <span class="suggestion-price">${Utils.formatPrice(p.precio_venta || p.precio)}</span>
                </div>
                ${p.tiene_oferta ? `<span class="suggestion-badge">-${p.porcentaje_descuento}%</span>` : ''}
            </a>
        `).join('');

        this.suggestionsBox.hidden = false;
    },

    hideSuggestions() {
        this.suggestionsBox.hidden = true;
        this.suggestionsBox.innerHTML = '';
    }
};

/**
 * Sistema de Notificaciones (Toasts)
 */
const ToastManager = {
    container: null,

    init() {
        this.container = document.getElementById('toast-container');
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'toast-container';
            this.container.setAttribute('role', 'region');
            this.container.setAttribute('aria-live', 'polite');
            this.container.setAttribute('aria-label', 'Notificaciones');
            document.body.appendChild(this.container);
        }
    },

    show(message, type = 'info', duration = 4000) {
        if (!this.container) this.init();

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'polite');
        toast.innerHTML = `
            <span class="toast-message">${message}</span>
            <button class="toast-close" aria-label="Cerrar notificación">&times;</button>
        `;

        this.container.appendChild(toast);

        // Animar entrada
        requestAnimationFrame(() => toast.classList.add('show'));

        // Auto-cerrar
        const timeout = setTimeout(() => this.remove(toast), duration);

        // Cerrar manual
        toast.querySelector('.toast-close').addEventListener('click', () => {
            clearTimeout(timeout);
            this.remove(toast);
        });

        return toast;
    },

    remove(toast) {
        toast.classList.remove('show');
        toast.addEventListener('transitionend', () => toast.remove(), { once: true });
    },

    success(message, duration) { return this.show(message, 'success', duration); },
    error(message, duration) { return this.show(message, 'error', duration); },
    warning(message, duration) { return this.show(message, 'warning', duration); },
    info(message, duration) { return this.show(message, 'info', duration); }
};

/**
 * Interacción "Agregar al Carrito"
 */
const AddToCartManager = {
    init(selector = '[data-add-to-cart]') {
        document.querySelectorAll(selector).forEach(btn => {
            btn.addEventListener('click', (e) => this.handleClick(e, btn));
        });
    },

    handleClick(event, button) {
        event.preventDefault();

        if (button.classList.contains('disabled') || button.disabled) return;

        const productId = parseInt(button.dataset.productId);
        const productName = button.dataset.productName;
        const productPrice = parseFloat(button.dataset.productPrice);
        const productImage = button.dataset.productImage;

        if (!productId || !productName || isNaN(productPrice)) {
            console.error('Datos de producto inválidos', { productId, productName, productPrice });
            return;
        }

        this.addToCart(productId, productName, productPrice, productImage, button);
    },

    addToCart(id, name, price, image, button) {
        CartManager.add({ id, name, price, image, quantity: 1 });

        // Feedback visual en el botón
        this.animateButton(button);

        // Toast notification
        ToastManager.success(`✅ "${name}" agregado al carrito`);

        // Actualizar contador en header
        this.updateCartCount();

        // Disparar evento
        window.dispatchEvent(new CustomEvent('ccolcas:cart-item-added', {
            detail: { id, name, price, image }
        }));
    },

    animateButton(button) {
        button.classList.add('adding');
        const originalText = button.querySelector('.btn-text');
        if (originalText) originalText.textContent = 'Agregado ✓';

        setTimeout(() => {
            button.classList.remove('adding');
            if (originalText) originalText.textContent = 'Agregar';
        }, 1500);
    },

    updateCartCount() {
        const countEl = document.getElementById('cart-count');
        if (countEl) {
            const total = CartManager.getTotalItems();
            countEl.textContent = total;
            countEl.style.display = total > 0 ? 'flex' : 'none';
        }
    }
};

/**
 * Sidebar del Carrito
 */
const CartSidebar = {
    sidebar: null,
    overlay: null,
    body: null,
    footer: null,

    init() {
        this.sidebar = document.getElementById('cart-sidebar');
        this.overlay = document.getElementById('cart-overlay');
        this.body = document.getElementById('cart-body');
        this.footer = document.getElementById('cart-footer');

        if (!this.sidebar) return;

        // Toggle buttons
        document.querySelectorAll('[data-cart-toggle]').forEach(btn => {
            btn.addEventListener('click', () => this.open());
        });

        // Close buttons
        this.sidebar?.querySelector('.cart-close')?.addEventListener('click', () => this.close());
        this.overlay?.addEventListener('click', () => this.close());

        // Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen()) this.close();
        });

        // Listen for cart updates
        CartManager.subscribe(() => {
            if (this.isOpen()) this.render();
            AddToCartManager.updateCartCount();
        });

        // Initial count
        AddToCartManager.updateCartCount();
    },

    isOpen() {
        return this.sidebar?.classList.contains('open');
    },

    open() {
        this.sidebar?.classList.add('open');
        this.overlay?.classList.add('open');
        document.body.style.overflow = 'hidden';
        this.render();
        // Focus trap
        this.sidebar?.querySelector('.cart-close')?.focus();
    },

    close() {
        this.sidebar?.classList.remove('open');
        this.overlay?.classList.remove('open');
        document.body.style.overflow = '';
    },

    render() {
        const cart = CartManager.getCart();

        if (cart.length === 0) {
            this.renderEmpty();
            return;
        }

        this.renderItems(cart);
        this.renderFooter(cart);
    },

    renderEmpty() {
        this.body.innerHTML = `
            <div class="cart-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
                <p>Tu carrito está vacío</p>
                <a href="${CColcas.baseUrl}" class="btn btn-primary" onclick="window.CColcas.CartSidebar.close()">Seguir comprando</a>
            </div>
        `;
        this.footer.style.display = 'none';
    },

    renderItems(cart) {
        this.body.innerHTML = cart.map(item => {
            const itemTotal = item.price * item.quantity;
            return `
                <div class="cart-item" data-id="${item.id}">
                    <img src="${Utils.escapeHtml(item.image)}"
                         alt="${Utils.escapeHtml(item.name)}"
                         class="cart-item-image"
                         loading="lazy">
                    <div class="cart-item-details">
                        <h4 class="cart-item-name">${Utils.escapeHtml(item.name)}</h4>
                        <p class="cart-item-price">${Utils.formatPrice(item.price)}</p>
                        <div class="cart-item-qty">
                            <button class="qty-btn" data-action="decrease" aria-label="Disminuir cantidad" data-id="${item.id}">-</button>
                            <span class="qty-value">${item.quantity}</span>
                            <button class="qty-btn" data-action="increase" aria-label="Aumentar cantidad" data-id="${item.id}">+</button>
                        </div>
                    </div>
                    <button class="cart-item-remove" aria-label="Eliminar ${Utils.escapeHtml(item.name)}" data-id="${item.id}">&times;</button>
                </div>
            `;
        }).join('');

        // Event listeners
        this.body.querySelectorAll('[data-action="increase"]').forEach(btn => {
            btn.addEventListener('click', () => this.updateQuantity(parseInt(btn.dataset.id), 1));
        });
        this.body.querySelectorAll('[data-action="decrease"]').forEach(btn => {
            btn.addEventListener('click', () => this.updateQuantity(parseInt(btn.dataset.id), -1));
        });
        this.body.querySelectorAll('.cart-item-remove').forEach(btn => {
            btn.addEventListener('click', () => this.removeItem(parseInt(btn.dataset.id)));
        });
    },

    renderFooter(cart) {
        const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const shipping = subtotal >= 200 ? 0 : 15;
        const total = subtotal + shipping;

        this.footer.innerHTML = `
            <div class="cart-summary">
                <span>Subtotal</span>
                <strong>${Utils.formatPrice(subtotal)}</strong>
            </div>
            <div class="cart-summary">
                <span>Envío</span>
                <strong>${shipping === 0 ? 'Gratis' : Utils.formatPrice(shipping)}</strong>
            </div>
            <div class="cart-summary cart-total">
                <span>Total</span>
                <strong>${Utils.formatPrice(total)}</strong>
            </div>
            <button class="btn btn-primary btn-block" id="checkout-btn">Proceder al Pago</button>
            <a href="#" class="btn btn-outline btn-block">Ver Carrito Completo</a>
        `;
        this.footer.style.display = 'block';

        // Checkout button
        this.footer.querySelector('#checkout-btn')?.addEventListener('click', () => this.checkout());
    },

    updateQuantity(id, delta) {
        const cart = CartManager.getCart();
        const item = cart.find(i => i.id === id);
        if (item) {
            CartManager.updateQuantity(id, item.quantity + delta);
        }
    },

    removeItem(id) {
        CartManager.remove(id);
        ToastManager.info('Producto eliminado del carrito');
    },

    checkout() {
        // Redirigir a checkout o mostrar modal
        ToastManager.info('Redirigiendo al checkout...');
        // window.location.href = `${CColcas.baseUrl}/checkout`;
    }
};

/**
 * Lazy Loading de Imágenes (fallback para navegadores sin soporte nativo)
 */
const LazyImageLoader = {
    init() {
        if ('loading' in HTMLImageElement.prototype) return; // Soporte nativo

        const images = document.querySelectorAll('img[loading="lazy"]:not([data-lazy-loaded])');
        if (!images.length) return;

        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                    }
                    img.removeAttribute('loading');
                    img.dataset.lazyLoaded = 'true';
                    obs.unobserve(img);
                }
            });
        }, { rootMargin: '50px 0px' });

        images.forEach(img => observer.observe(img));
    }
};

/**
 * View Toggle (Grid/List)
 */
const ViewToggleManager = {
    init() {
        const grid = document.getElementById('products-grid');
        const buttons = document.querySelectorAll('.view-btn');

        if (!grid || !buttons.length) return;

        // Restaurar preferencia guardada
        const savedView = localStorage.getItem('ccolcas_view');
        if (savedView) {
            this.applyView(grid, buttons, savedView);
        }

        buttons.forEach(btn => {
            btn.addEventListener('click', () => {
                const view = btn.dataset.view;
                this.applyView(grid, buttons, view);
                localStorage.setItem('ccolcas_view', view);
            });
        });
    },

    applyView(grid, buttons, view) {
        grid.classList.toggle('list-view', view === 'list');
        buttons.forEach(b => {
            const isActive = b.dataset.view === view;
            b.classList.toggle('active', isActive);
            b.setAttribute('aria-pressed', isActive);
        });
    }
};

/**
 * Category Dropdown (Mobile/Desktop)
 */
const CategoryDropdown = {
    init() {
        const dropdown = document.querySelector('.categoria-dropdown');
        if (!dropdown) return;

        const toggle = dropdown.querySelector('[data-categoria-toggle]');
        const menu = dropdown.querySelector('.categoria-menu');
        const closeBtn = dropdown.querySelector('[data-categoria-close]');

        if (!toggle || !menu) return;

        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            this.toggle(dropdown, toggle, menu);
        });

        closeBtn?.addEventListener('click', () => this.close(dropdown, toggle, menu));

        // Cerrar al click fuera
        document.addEventListener('click', (e) => {
            if (dropdown.classList.contains('open') && !dropdown.contains(e.target)) {
                this.close(dropdown, toggle, menu);
            }
        });

        // Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && dropdown.classList.contains('open')) {
                this.close(dropdown, toggle, menu);
                toggle.focus();
            }
        });

        // Touch support para mobile
        this.addTouchSupport(dropdown);
    },

    toggle(dropdown, toggle, menu) {
        const isOpen = dropdown.classList.contains('open');
        isOpen ? this.close(dropdown, toggle, menu) : this.open(dropdown, toggle, menu);
    },

    open(dropdown, toggle, menu) {
        dropdown.classList.add('open');
        toggle.setAttribute('aria-expanded', 'true');
        menu.hidden = false;

        // Focus trap
        const focusable = menu.querySelectorAll('a, button');
        focusable[0]?.focus();

        document.body.style.overflow = 'hidden';
    },

    close(dropdown, toggle, menu) {
        dropdown.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
        menu.hidden = true;
        document.body.style.overflow = '';
    },

    addTouchSupport(dropdown) {
        let startX = 0;
        dropdown.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
        }, { passive: true });

        dropdown.addEventListener('touchend', (e) => {
            const endX = e.changedTouches[0].clientX;
            const diff = startX - endX;
            // Swipe right to close (on mobile)
            if (diff < -50 && window.innerWidth <= 768) {
                const toggle = dropdown.querySelector('[data-categoria-toggle]');
                const menu = dropdown.querySelector('.categoria-menu');
                this.close(dropdown, toggle, menu);
            }
        }, { passive: true });
    }
};

/**
 * Mobile Menu
 */
const MobileMenu = {
    init() {
        const toggle = document.querySelector('.mobile-menu-toggle');
        const menu = document.getElementById('mobile-menu');

        if (!toggle || !menu) return;

        toggle.addEventListener('click', () => {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', !expanded);
            menu.classList.toggle('open');
            document.body.style.overflow = expanded ? '' : 'hidden';
        });

        // Cerrar al click en enlace
        menu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                menu.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            });
        });
    }
};

/**
 * Inicialización Principal
 */
document.addEventListener('DOMContentLoaded', () => {
    // Inicializar todos los managers
    SearchManager.init();
    CartSidebar.init();
    AddToCartManager.init();
    ToastManager.init();
    LazyImageLoader.init();
    ViewToggleManager.init();
    CategoryDropdown.init();
    MobileMenu.init();

    // Animar contadores en hero
    animateCounters();

    console.log('🛒 CColcas App inicializada');
});

/**
 * Animar contadores numéricos
 */
function animateCounters() {
    const counters = document.querySelectorAll('[data-count]');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el = entry.target;
                const target = parseInt(el.dataset.count) || 0;
                animateValue(el, 0, target, 1500);
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(c => observer.observe(c));
}

function animateValue(element, start, end, duration) {
    const startTime = performance.now();
    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const easeOut = 1 - Math.pow(1 - progress, 3);
        const current = Math.floor(start + (end - start) * easeOut);
        element.textContent = current.toLocaleString('es-PE');
        if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
}

/**
 * Gestor de Autenticación (HU-002)
 * - Tabs Login/Register
 * - Toggle password visibility
 * - Sincronización carrito localStorage → sesión al autenticarse
 */
const AuthManager = {
    form: null,
    loginTab: null,
    registerTab: null,
    loginPanel: null,
    registerPanel: null,
    indicator: null,

    init() {
        this.form = document.querySelector('.auth-form');
        this.loginTab = document.getElementById('tab-login');
        this.registerTab = document.getElementById('tab-register');
        this.loginPanel = document.getElementById('panel-login');
        this.registerPanel = document.getElementById('panel-register');
        this.indicator = document.querySelector('.auth-tab-indicator');

        if (!this.loginTab || !this.registerTab) return;

        this.bindTabs();
        this.bindPasswordToggles();
        this.bindFormValidation();
        this.updateIndicator();

        // Verificar si hay carrito en localStorage para sincronizar tras login
        this.checkPendingCartSync();

        console.log('🔐 AuthManager inicializado');
    },

    bindTabs() {
        const switchTab = (tab) => {
            const isLogin = tab === 'login';

            // Actualizar tabs
            this.loginTab.classList.toggle('active', isLogin);
            this.registerTab.classList.toggle('active', !isLogin);
            this.loginTab.setAttribute('aria-selected', isLogin);
            this.registerTab.setAttribute('aria-selected', !isLogin);
            this.loginTab.tabIndex = isLogin ? 0 : -1;
            this.registerTab.tabIndex = isLogin ? -1 : 0;

            // Actualizar paneles
            this.loginPanel.classList.toggle('active', isLogin);
            this.registerPanel.classList.toggle('active', !isLogin);
            this.loginPanel.hidden = !isLogin;
            this.registerPanel.hidden = isLogin;

            // Actualizar indicador
            this.updateIndicator();

            // Focus en primer input del panel activo
            const activePanel = isLogin ? this.loginPanel : this.registerPanel;
            const firstInput = activePanel.querySelector('input:not([type="hidden"]):not([disabled])');
            firstInput?.focus();
        };

        this.loginTab.addEventListener('click', () => switchTab('login'));
        this.registerTab.addEventListener('click', () => switchTab('register'));

        // Navegación por teclado
        [this.loginTab, this.registerTab].forEach(tab => {
            tab.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                    e.preventDefault();
                    switchTab(e.key === 'ArrowRight' ? 'register' : 'login');
                }
            });
        });
    },

    updateIndicator() {
        if (!this.indicator) return;
        const activeTab = this.loginTab.classList.contains('active') ? this.loginTab : this.registerTab;
        this.indicator.style.width = `${activeTab.offsetWidth}px`;
        this.indicator.style.transform = `translateX(${activeTab.offsetLeft}px)`;
    },

    bindPasswordToggles() {
        document.querySelectorAll('.toggle-password').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const wrapper = btn.closest('.input-wrapper');
                const input = wrapper?.querySelector('input[type="password"], input[type="text"]');
                const eyeOpen = btn.querySelector('.eye-open');
                const eyeClosed = btn.querySelector('.eye-closed');

                if (!input) return;

                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                eyeOpen?.classList.toggle('hidden', !isPassword);
                eyeClosed?.classList.toggle('hidden', isPassword);
                btn.setAttribute('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
            });
        });
    },

    bindFormValidation() {
        // Validación en tiempo real
        document.querySelectorAll('.auth-form input[required]').forEach(input => {
            input.addEventListener('blur', () => this.validateField(input));
            input.addEventListener('input', () => {
                if (input.classList.contains('is-invalid')) {
                    this.validateField(input);
                }
            });
        });

        // Validación de confirmación de contraseña
        const passwordReg = document.getElementById('password_reg');
        const passwordConfirm = document.getElementById('password_confirmation');
        if (passwordReg && passwordConfirm) {
            passwordConfirm.addEventListener('input', () => {
                if (passwordConfirm.value && passwordReg.value !== passwordConfirm.value) {
                    passwordConfirm.setCustomValidity('Las contraseñas no coinciden');
                    passwordConfirm.classList.add('is-invalid');
                } else {
                    passwordConfirm.setCustomValidity('');
                    passwordConfirm.classList.remove('is-invalid');
                }
            });
        }
    },

    validateField(input) {
        if (!input.checkValidity()) {
            input.classList.add('is-invalid');
        } else {
            input.classList.remove('is-invalid');
        }
    },

    /**
     * Sincronizar carrito de localStorage con la sesión del servidor tras login/registro
     */
    async checkPendingCartSync() {
        const cart = CartManager.getCart();
        if (cart.length === 0) return;

        // Verificar si hay un intento de login/registro reciente
        const pendingSync = sessionStorage.getItem('ccolcas_pending_cart_sync');
        if (pendingSync) {
            sessionStorage.removeItem('ccolcas_pending_cart_sync');
            await this.syncCartToServer(cart);
        }
    },

    async syncCartToServer(cart) {
        try {
            const response = await fetch(`${CColcas.baseUrl}/api/cart/sync`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CColcas.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ items: cart })
            });

            if (response.ok) {
                // Limpiar carrito local si la sincronización fue exitosa
                CartManager.clear();
                ToastManager.success('🛒 Tu carrito se ha sincronizado con tu cuenta');
            }
        } catch (error) {
            console.error('Error sincronizando carrito:', error);
            // Mantener carrito en localStorage para reintentar después
        }
    },

    /**
     * Marcar carrito para sincronizar después del login
     */
    markCartForSync() {
        const cart = CartManager.getCart();
        if (cart.length > 0) {
            sessionStorage.setItem('ccolcas_pending_cart_sync', 'true');
        }
    }
};

// Marcar carrito para sincronizar al hacer click en login/register
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.btn-login, .btn-register').forEach(btn => {
        btn.addEventListener('click', () => AuthManager.markCartForSync());
    });
});

// Exponer globalmente
window.CColcas.AuthManager = AuthManager;
window.CColcas.Utils = Utils;
window.CColcas.CartManager = CartManager;
window.CColcas.SearchManager = SearchManager;
window.CColcas.ToastManager = ToastManager;
window.CColcas.AddToCartManager = AddToCartManager;
window.CColcas.CartSidebar = CartSidebar;
window.CColcas.ViewToggleManager = ViewToggleManager;
window.CColcas.CategoryDropdown = CategoryDropdown;
/**
 * CColcas - Carrito de Compras (Página Completa)
 * Funcionalidades:
 * - Gestión de cantidades (increment/decrement)
 * - Eliminar productos
 * - Actualización en tiempo real de subtotales y totales
 * - Botón Comprar (Pre-Pago) - POST /orders/create
 * - Sincronización con backend (MySQL) para usuarios autenticados
 */

(function() {
    'use strict';

    // Configuración desde Blade
    const config = window.CartConfig || {
        routes: {},
        isAuthenticated: false,
        csrfToken: ''
    };

    const API_BASE = config.baseUrl || '';

    // Estado del carrito
    let cartItems = [];
    let isUpdating = false;

    // Elementos DOM
    const elements = {
        itemsList: document.getElementById('cart-items-list'),
        subtotalEl: document.getElementById('summary-subtotal') || document.getElementById('cart-subtotal'),
        shippingEl: document.getElementById('summary-shipping') || document.getElementById('cart-shipping'),
        totalEl: document.getElementById('summary-total') || document.getElementById('cart-total'),
        countBadge: document.getElementById('cart-count'),
        checkoutBtn: document.getElementById('btn-comprar-pedido'),
        clearBtn: document.getElementById('clear-cart-btn'),
    };

    // Utilidades
    const Utils = {
        formatPrice(price) {
            return 'S/ ' + parseFloat(price).toFixed(2);
        },

        showToast(message, type = 'info') {
            if (window.CColcas?.ToastManager) {
                window.CColcas.ToastManager[type](message);
            } else {
                // Fallback simple
                const toast = document.createElement('div');
                toast.className = `toast toast-${type}`;
                toast.setAttribute('role', 'alert');
                toast.textContent = message;
                document.body.appendChild(toast);
                setTimeout(() => toast.remove(), 3000);
            }
        },

        async apiRequest(url, options = {}) {
            const response = await fetch(url, {
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    ...options.headers
                },
                ...options
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(data.message || `Error ${response.status}`);
            }

            return data;
        }
    };

    // Inicialización
    document.addEventListener('DOMContentLoaded', () => {
        if (!elements.itemsList) return; // No estamos en la página del carrito

        bindEvents();
        loadCartFromServer();
    });

    function bindEvents() {
        // Delegación de eventos para botones de cantidad
        elements.itemsList?.addEventListener('click', handleItemAction);

        // Botón vaciar carrito
        elements.clearBtn?.addEventListener('click', handleClearCart);

        // Botón Comprar (Pre-Pago)
        elements.checkoutBtn?.addEventListener('click', handleCheckout);

        // Actualizar contador si hay datos en la vista
        updateCartCountFromView();
    }

    async function loadCartFromServer() {
        if (!config.isAuthenticated) return;

        try {
            // Los datos ya vienen renderizados en Blade, solo actualizamos totales
            calculateTotals();
        } catch (error) {
            console.error('Error cargando carrito:', error);
        }
    }

    function handleItemAction(e) {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;

        const productId = parseInt(btn.dataset.productId);
        const action = btn.dataset.action;
        const itemEl = btn.closest('.cart-item');

        if (isUpdating) return;
        isUpdating = true;

        try {
            switch (action) {
                case 'increment':
                    updateQuantity(productId, 1);
                    break;
                case 'decrement':
                    updateQuantity(productId, -1);
                    break;
                case 'remove':
                    removeItem(productId, itemEl);
                    break;
            }
        } finally {
            isUpdating = false;
        }
    }

    async function updateQuantity(productId, delta) {
        if (!config.isAuthenticated) {
            Utils.showToast('Debes iniciar sesión para modificar el carrito', 'warning');
            return;
        }

        const itemEl = elements.itemsList.querySelector(`[data-product-id="${productId}"]`);
        const qtyInput = itemEl?.querySelector('.qty-input');
        const currentQty = parseInt(qtyInput?.value) || 1;
        const newQty = currentQty + delta;

        if (newQty < 1) {
            removeItem(productId, itemEl);
            return;
        }

        try {
            const response = await Utils.apiRequest(config.routes.update.replace(':productId', productId), {
                method: 'PUT',
                body: JSON.stringify({ quantity: newQty })
            });

            if (response.success) {
                // Actualizar UI
                qtyInput.value = response.quantity || newQty;
                updateItemSubtotal(itemEl, productId, response.subtotal);
                updateTotals(response.cart_count, response.total);
                updateCartBadge(response.cart_count);
                Utils.showToast('Cantidad actualizada', 'success');
            }
        } catch (error) {
            Utils.showToast(error.message, 'error');
            // Revertir input
            qtyInput.value = currentQty;
        }
    }

    async function removeItem(productId, itemEl) {
        if (!config.isAuthenticated) {
            Utils.showToast('Debes iniciar sesión para modificar el carrito', 'warning');
            return;
        }

        if (!confirm('¿Eliminar este producto del carrito?')) return;

        try {
            const response = await Utils.apiRequest(config.routes.remove.replace(':productId', productId), {
                method: 'DELETE'
            });

            if (response.success) {
                // Animar salida
                itemEl.style.opacity = '0';
                itemEl.style.transform = 'translateX(20px)';
                itemEl.style.transition = 'opacity 0.3s, transform 0.3s';

                setTimeout(() => {
                    itemEl.remove();
                    checkEmptyCart();
                }, 300);

                updateTotals(response.cart_count, response.total);
                updateCartBadge(response.cart_count);
                Utils.showToast('Producto eliminado', 'success');
            }
        } catch (error) {
            Utils.showToast(error.message, 'error');
        }
    }

    async function handleClearCart() {
        if (!config.isAuthenticated) {
            Utils.showToast('Debes iniciar sesión', 'warning');
            return;
        }

        if (!confirm('¿Vaciar todo el carrito?')) return;

        try {
            const response = await Utils.apiRequest(config.routes.clear, {
                method: 'POST'
            });

            if (response.success) {
                elements.itemsList.innerHTML = '';
                checkEmptyCart();
                updateTotals(0, 0);
                updateCartBadge(0);
                Utils.showToast('Carrito vaciado', 'success');
            }
        } catch (error) {
            Utils.showToast(error.message, 'error');
        }
    }

    async function handleCheckout() {
        if (!config.isAuthenticated) {
            window.location.href = config.routes.login || '/login';
            return;
        }

        if (cartItems.length === 0 && !hasItemsInView()) {
            Utils.showToast('El carrito está vacío', 'warning');
            return;
        }

        const btn = elements.checkoutBtn;
        const originalHTML = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="btn-spinner"></span> Procesando...';

        try {
            const response = await Utils.apiRequest(config.routes.checkout, {
                method: 'POST',
                body: JSON.stringify({ notes: '' })
            });

            if (response.success && response.redirect) {
                Utils.showToast(response.message || 'Pedido registrado', 'success');
                // Redirigir a resumen
                setTimeout(() => {
                    window.location.href = response.redirect;
                }, 1000);
            } else {
                throw new Error(response.message || 'Error al crear pedido');
            }
        } catch (error) {
            Utils.showToast(error.message, 'error');
            btn.disabled = false;
            btn.innerHTML = originalHTML;
        }
    }

    function updateItemSubtotal(itemEl, productId, subtotal) {
        const subtotalEl = document.querySelector(`.item-subtotal[data-product-id="${productId}"]`);
        if (subtotalEl && subtotal !== undefined) {
            subtotalEl.textContent = Utils.formatPrice(subtotal);
        }
    }

    function calculateTotals() {
        // Los totales vienen del servidor en la vista Blade
        // Solo necesitamos leerlos y formatearlos si es necesario
        const subtotalText = elements.subtotalEl?.textContent;
        const totalText = elements.totalEl?.textContent;
    }

    function updateTotals(cartCount, total) {
        if (elements.subtotalEl && total !== undefined) {
            // El shipping se calcula en el frontend basado en el subtotal
            const subtotal = total;
            const shipping = subtotal >= 200 ? 0 : 15;
            const grandTotal = subtotal + shipping;

            elements.subtotalEl.textContent = Utils.formatPrice(subtotal);
            elements.shippingEl.innerHTML = shipping === 0
                ? '<span class="text-success">¡Gratis!</span>'
                : Utils.formatPrice(shipping);
            elements.totalEl.textContent = Utils.formatPrice(grandTotal);

            // Actualizar botón de comprar
            if (elements.checkoutBtn) {
                const btnTotal = elements.checkoutBtn.querySelector('.btn-total');
                if (btnTotal) {
                    btnTotal.textContent = `Total: ${Utils.formatPrice(grandTotal)}`;
                }
            }
        }

        if (elements.countBadge && cartCount !== undefined) {
            elements.countBadge.textContent = cartCount;
        }
    }

    function updateCartBadge(count) {
        if (elements.countBadge) {
            elements.countBadge.textContent = count;
            elements.countBadge.style.display = count > 0 ? 'flex' : 'none';
        }
    }

    function updateCartCountFromView() {
        // Contar items renderizados en la vista
        const items = elements.itemsList?.querySelectorAll('.cart-item') || [];
        cartItems = Array.from(items).map(el => ({
            productId: parseInt(el.dataset.productId),
            quantity: parseInt(el.querySelector('.qty-input')?.value) || 1,
        }));

        if (elements.countBadge && config.isAuthenticated) {
            // El count viene del servidor en el badge inicial
        }
    }

    function hasItemsInView() {
        return elements.itemsList?.querySelectorAll('.cart-item').length > 0;
    }

    function checkEmptyCart() {
        if (!hasItemsInView()) {
            // Mostrar estado vacío
            elements.itemsList.innerHTML = `
                <div class="cart-empty-state">
                    <svg class="cart-empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                    <h2>Tu carrito está vacío</h2>
                    <p>Parece que has eliminado todos los productos.</p>
                    <a href="${window.CColcas?.baseUrl || '/'}" class="btn btn-primary btn-lg mt-4">Seguir comprando</a>
                </div>
            `;
            elements.checkoutBtn?.setAttribute('disabled', 'true');
            if (elements.clearBtn) elements.clearBtn.style.display = 'none';
        }
    }

    // Exponer API global para testing/debugging
    window.CColcas.CartPage = {
        updateQuantity,
        removeItem,
        handleCheckout,
        calculateTotals,
    };

})();
// ============================================================
// PRUEBA DE COMPRA - CColcas
// Tipo: Prueba de aceptación (E2E)
// Nivel: Funcional - Valida flujo compra pre-pago HU-003
// ============================================================

describe('Carrito de Compras - HU-003', () => {
  beforeEach(() => {
    // Registrar usuario de prueba
    const timestamp = Date.now();
    cy.envData = {
      name: `Cliente ${timestamp}`,
      email: `cliente${timestamp}@test.com`,
      password: 'Password123!'
    };

    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type(cy.envData.name)
    cy.get('[data-cy="input-email"]').type(cy.envData.email)
    cy.get('[data-cy="input-password"]').type(cy.envData.password)
    cy.get('[data-cy="input-confirm-password"]').type(cy.envData.password)
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Esperar a estar en home
    cy.url().should('eq', `${ Cypress.config().baseUrl }/`)
  })

  it('CP-HU003-001: agrega producto al carrito desde la página principal', () => {
    // Given: Usuario autenticado en la página principal
    // And: Hay productos visibles
    cy.get('[data-cy="product-card"]').should('have.length.greaterThan', 0)
    
    // When: El usuario agrega un producto al carrito
    cy.get('[data-cy="product-card"]').first().find('[data-cy="btn-agregar"]').click()
    
    // Then: Se muestra notificación de éxito
    cy.contains('Producto agregado al carrito').should('be.visible')
    
    // And: El contador del carrito actualiza
    cy.get('[data-cy="cart-count"]').invoke('text').then((count) => {
      const numericCount = parseInt(count, 10)
      expect(numericCount).to.be.greaterThan(0)
    })
  })

  it('CP-HU003-002: muestra el carrito con los items agregados', () => {
    // Given: Un producto agregado al carrito
    cy.visit('/cart')
    
    // Then: Se muestra el listado del carrito
    cy.get('[data-cy="cart-item"]').should('have.length.greaterThan', 0)
    
    // And: Se muestra el total calculado
    cy.get('[data-cy="cart-subtotal"]').should('exist')
    cy.get('[data-cy="cart-total"]').should('exist')
  })

  it('CP-HU003-003: actualiza la cantidad de un ítem en el carrito', () => {
    // Given: Un ítem en el carrito
    cy.visit('/cart')
    
    // When: El usuario incrementa la cantidad
    cy.get('[data-cy="cart-item"]').first().find('[data-cy="btn-incrementar"]').click()
    
    // Then: La cantidad se actualiza
    cy.get('[data-cy="cart-item"]').first().find('[data-cy="qty-input"]').should('have.value', '2')
    
    // And: El total se recalcula
    cy.get('[data-cy="cart-total"]').should('exist')
  })

  it('CP-HU003-004: elimina un ítem del carrito', () => {
    // Given: Un ítem en el carrito
    cy.visit('/cart')
    cy.get('[data-cy="cart-item"]').should('have.length.greaterThan', 0)
    
    // When: El usuario elimina el ítem
    cy.get('[data-cy="cart-item"]').first().find('[data-cy="btn-remove"]').click()
    
    // Then: Se muestra notificación
    cy.contains('Producto eliminado').should('be.visible')
    
    // And: El carrito está vacío o el ítem fue removido
    cy.get('[data-cy="cart-item"]').should('have.length.lessThan', 1)
  })

  it('CP-HU003-005: vacía el carrito completo', () => {
    // Given: Varios ítems en el carrito
    cy.visit('/cart')
    
    // When: El usuario vacía el carrito
    cy.get('[data-cy="btn-clear"]').click()
    
    // Then: Se muestra notificación
    cy.contains('Carrito vaciado').should('be.visible')
    
    // And: El contador vuelve a 0
    cy.get('[data-cy="cart-count"]').should('have.text', '0')
  })

  it('CP-HU003-006: crea un pedido pre-pago con éxito', () => {
    // Given: Un producto en el carrito
    cy.get('[data-cy="product-card"]').first().find('[data-cy="btn-agregar"]').click()
    cy.contains('Producto agregado al carrito')
    
    // When: El usuario hace clic en comprar
    cy.visit('/cart')
    cy.get('[data-cy="btn-comprar"]').click()
    
    // Then: Se crea el pedido
    cy.contains('Pedido registrado').should('be.visible')
    
    // And: Se muestra código único
    cy.get('[data-cy="order-code"]').invoke('text').then(code => {
      expect(code).to.match(/^ORD-\d{8}-[A-Z]{5}$/)
    })
  })

  it('CP-HU003-007: visita el historial de pedidos', () => {
    // Given: Un pedido creado
    cy.get('[data-cy="product-card"]').first().find('[data-cy="btn-agregar"]').click()
    cy.visit('/cart')
    cy.get('[data-cy="btn-comprar"]').click()
    cy.contains('Pedido registrado')
    
    // When: El usuario va al historial
    cy.visit('/orders')
    
    // Then: Muestra los pedidos
    cy.get('[data-cy="order-card"]').should('exist')
  })
})
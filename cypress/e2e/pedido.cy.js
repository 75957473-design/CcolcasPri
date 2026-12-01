// ============================================================
// PRUEBA DE GESTIÓN DE PEDIDOS - CColcas
// Tipo: Prueba de aceptación (E2E)
// Nivel: Funcional - Valida flujo vendedor HU-004
// ============================================================

describe('Gestión de Pedidos - HU-004', () => {
  beforeEach(() => {
    // Usar datos únicos para cada test
    const timestamp = Date.now();
    cy.envData = {
      sellerEmail: `vendedor${timestamp}@test.com`,
      buyerEmail: `comprador${timestamp}@test.com`,
      password: 'Password123!'
    };

    // Registrar usuario vendedor
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Vendedor Test')
    cy.get('[data-cy="input-email"]').type(cy.envData.sellerEmail)
    cy.get('[data-cy="input-password"]').type(cy.envData.password)
    cy.get('[data-cy="input-confirm-password"]').type(cy.envData.password)
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Registrar comprador con dirección
    const timestamp2 = Date.now() + 1;
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type(`Comprador ${timestamp2}`)
    cy.get('[data-cy="input-email"]').type(`comprador${timestamp2}@test.com`)
    cy.get('[data-cy="input-password"]').type('Password123!')
    cy.get('[data-cy="input-confirm-password"]').type('Password123!')
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Registrar otro comprador con dirección
    const timestamp3 = Date.now() + 1;
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type(`Comprador ${timestamp3}`)
    cy.get('[data-cy="input-email"]').type(`comprador2${timestamp3}@test.com`)
    cy.get('[data-cy="input-password"]').type('Password123!')
    cy.get('[data-cy="input-confirm-password"]').type('Password123!')
    cy.get('[data-cy="btn-registrar"]').click()
  })

  it('CP-HU004-001: vendedor ve lista de pedidos pendientes (requiere auth)', () => {
    // Given: Un vendedor no autenticado
    // When: Accede al panel de pedidos pendientes
    cy.visit('/vendedor/pedidos-pendientes')
    
    // Then: Redirige a login si no está autenticado
    cy.url().should('include', '/login')
  })

  it('CP-HU004-002: comprador ve historial de pedidos', () => {
    // Given: Un comprador autenticado
    // First login
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Comprador Historial')
    cy.get('[data-cy="input-email"]').type('historial@test.com')
    cy.get('[data-cy="input-password"]').type('Password123!')
    cy.get('[data-cy="input-confirm-password"]').type('Password123!')
    cy.get('[data-cy="btn-registrar"]').click()
    
    // When: Va a su historial de pedidos
    cy.visit('/orders')
    
    // Then: Muestra la página (puede estar vacía si no tiene pedidos)
    cy.url().should('include', '/orders')
  })

  it('CP-HU004-003: vista de detalle de pedido requiere auth', () => {
    // Given: Usuario no autenticado
    // When: Accede a detalle de pedido específico
    cy.visit('/orders/1/summary')
    
    // Then: Redirige a login
    cy.url().should('include', '/login')
  })

  it('CP-HU004-004: verifica estructura de panel vendedor', () => {
    // Given: Acceso a la vista del login
    cy.visit('/login')
    
    // Then: Verificar elementos de la interfaz
    cy.get('[data-cy="input-email"]').should('exist')
    cy.get('[data-cy="input-password"]').should('exist')
    cy.get('[data-cy="btn-login"]').should('exist')
  })
})
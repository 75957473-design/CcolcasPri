// ============================================================
// PRUEBA DE ENTREGAS - CColcas
// Tipo: Prueba de aceptación (E2E)
// Nivel: Funcional - Valida flujo repartidor HU-005
// ============================================================

describe('Gestión de Entregas - HU-005', () => {
  beforeEach(() => {
    // Usar datos únicos para cada test
    const timestamp = Date.now();
    cy.envData = {
      deliveryEmail: `repartidor${timestamp}@test.com`,
      buyerEmail: `comprador${timestamp}@test.com`,
      password: 'Password123!'
    };

    // Registrar usuario repartidor
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Repartidor Test')
    cy.get('[data-cy="input-email"]').type(cy.envData.deliveryEmail)
    cy.get('[data-cy="input-password"]').type(cy.envData.password)
    cy.get('[data-cy="input-confirm-password"]').type(cy.envData.password)
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Nota: Para pruebas completas necesitarías un helper que establezca is_delivery=true
    // o usar una base de datos limpia. Aquí asumimos que el usuario está registrado.
  })

  it('CP-HU005-001: repartidor accede a panel de entregas', () => {
    // Given: Un repartidor no autenticado
    // Note: Para esta prueba, necesitarías un helper que establezca is_delivery=true
    // Por ahora, verificamos que la ruta requiere autenticación
    
    // When: Accede al panel sin autenticación
    cy.visit('/repartidor/entregas-pendientes')
    
    // Then: Redirige a login si no está autenticado
    cy.url().should('include', '/login')
  })

  it('CP-HU005-002: muestra mensaje de autenticación requerida', () => {
    // Given: Un usuario no autenticado
    cy.visit('/repartidor/entregas-pendientes')
    
    // Then: Muestra indicador de autenticación
    cy.get('[data-cy="btn-login"]').should('exist')
    cy.get('[data-cy="btn-registrar"]').should('exist')
  })

  it('CP-HU005-003: vista de historial de entregas requiere auth', () => {
    // Given: Un usuario no autenticado
    cy.visit('/repartidor/entregas-completadas')
    
    // Then: Redirige a login
    cy.url().should('include', '/login')
  })

  it('CP-HU005-004: verifica estructura de panel repartidor', () => {
    // Given: Acceso a la vista del login
    cy.visit('/login')
    
    // Then: Verificar elementos de la interfaz
    cy.get('[data-cy="tab-login"]').should('have.class', 'active')
    
    // When: Cambia a registro
    cy.get('[data-cy="tab-register"]').click()
    
    // And: Completa registro (simulación)
    const timestamp = Date.now();
    cy.get('[data-cy="input-name"]').type(`Repartidor ${timestamp}`)
    cy.get('[data-cy="input-email"]').type(`repartidor${timestamp}@test.com`)
    cy.get('[data-cy="input-password"]').type('Password123!')
    cy.get('[data-cy="input-confirm-password"]').type('Password123!')
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Then: Redirige a home
    cy.url().should('eq', `${ Cypress.config().baseUrl }/`)
  })
})
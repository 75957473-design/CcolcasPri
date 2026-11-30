// ============================================================
// PRUEBA DE PANEL DE VENDEDOR - CColcas
// Tipo: Prueba de aceptación (E2E)
// Nivel: Funcional - Valida flujo vendedor HU-004
// ============================================================

describe('Panel de Vendedor - HU-004', () => {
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
  })

  it('CP-HU004-005: registro requiere email único', () => {
    // Given: Email ya registrado
    const email = `duplicado${Date.now()}@test.com`;
    
    // When: Registra primer usuario
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Usuario 1')
    cy.get('[data-cy="input-email"]').type(email)
    cy.get('[data-cy="input-password"]').type('Password123!')
    cy.get('[data-cy="input-confirm-password"]').type('Password123!')
    cy.get('[data-cy="btn-registrar"]').click()
    cy.contains('Bienvenido')
    
    // And: Cierra sesión
    cy.get('[data-cy="btn-logout"]').click()
    
    // When: Intenta registrar con mismo email
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Usuario 2')
    cy.get('[data-cy="input-email"]').type(email)
    cy.get('[data-cy="input-password"]').type('Password456!')
    cy.get('[data-cy="input-confirm-password"]').type('Password456!')
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Then: Muestra error
    cy.contains('Este correo electrónico').should('be.visible')
  })

  it('CP-HU004-006: cambia entre pestañas login/registro', () => {
    // Given: Usuario en página de login
    cy.visit('/login')
    
    // And: El tab de login está activo
    cy.get('[data-cy="tab-login"]').should('have.class', 'active')
    
    // When: Cambia a registro
    cy.get('[data-cy="tab-register"]').click()
    
    // Then: Muestra formulario de registro
    cy.get('[data-cy="input-name"]').should('be.visible')
    cy.url().should('include', '/register')
  })
})
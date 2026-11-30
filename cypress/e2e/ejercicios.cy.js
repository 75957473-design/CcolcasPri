/**
 * Ejercicios adicionales según la guía de la Universidad Continental
 * Estos tests sirven para practicar comandos Cypress con interfaces reales
 */

describe('Ejercicio 1: Registro de usuario con email duplicado', () => {
  it('CP-TEST-001: verifica que email duplicado muestra error visible', () => {
    // Given: Registrar un usuario primero
    const timestamp = Date.now();
    const email = `duplicado${timestamp}@test.com`;
    
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Usuario Test')
    cy.get('[data-cy="input-email"]').type(email)
    cy.get('[data-cy="input-password"]').type('Password123!')
    cy.get('[data-cy="input-confirm-password"]').type('Password123!')
    cy.get('[data-cy="btn-registrar"]').click()
    
    cy.contains('Bienvenido')
    
    // And: Cerrar sesión
    cy.get('[data-cy="btn-logout"]').click()
    
    // When: Intentar registrar con el mismo email
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Otro Usuario')
    cy.get('[data-cy="input-email"]').type(email)
    cy.get('[data-cy="input-password"]').type('Password123!')
    cy.get('[data-cy="input-confirm-password"]').type('Password123!')
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Then: Verificar mensaje de error visible
    cy.contains('Este correo electrónico').should('be.visible')
  })
})

describe('Ejercicio 3: Navegación entre secciones', () => {
  beforeEach(() => {
    // Registrar e iniciar sesión
    const timestamp = Date.now();
    cy.envData = {
      name: `Navegacion ${timestamp}`,
      email: `navega${timestamp}@test.com`,
      password: 'Password123!'
    };

    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type(cy.envData.name)
    cy.get('[data-cy="input-email"]').type(cy.envData.email)
    cy.get('[data-cy="input-password"]').type(cy.envData.password)
    cy.get('[data-cy="input-confirm-password"]').type(cy.envData.password)
    cy.get('[data-cy="btn-registrar"]').click()
  })

  it('CP-TEST-004: confirma la ruta de inicio al hacer clic en el logo', () => {
    // Given: Usuario autenticado en inicio
    cy.url().should('eq', `${ Cypress.config().baseUrl }/`)
    
    // When: Click en logo o botón de home
    cy.get('.header-logo').click()
    cy.url().should('eq', `${ Cypress.config().baseUrl }/`)
  })
})
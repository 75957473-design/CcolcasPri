// ============================================================
// PRUEBA DE INTERFAZ EXTERNA - Ejemplo Cypress
// Tipo: Prueba de aceptación (E2E) - Demostración
// Propósito: Aprender comandos básicos de Cypress
// ============================================================

describe('Prueba de aceptación sobre una interfaz externa de demostración', () => {
  it('interactúa con controles del sitio de ejemplo de Cypress', () => {
    // Visitar página externa de demostración
    cy.visit('https://example.cypress.io/commands/actions')

    // Verificar título de página
    cy.contains('jQuery', { timeout: 10000 }).should('be.visible')

    // Completar campo de email
    cy.get('.action-email')
      .type('estudiante@example.com')
      .should('have.value', 'estudiante@example.com')

    // Verificar que el valor se ingresó correctamente
    cy.get('.action-email')
      .should('have.value', 'estudiante@example.com')

    // Marcar checkbox
    cy.get('.action-checkboxes [type="checkbox"]')
      .first()
      .check()
      .should('be.checked')

    // Seleccionar opción de dropdown
    cy.get('.action-select')
      .select('apples')
      .should('have.value', 'fr-apples')

    // Verificar texto visible
    cy.contains('cucumber')
      .should('be.visible')
  })

  it('prueba navegación con enlaces del sitio externo', () => {
    // Visitar página principal de ejemplo
    cy.visit('https://example.cypress.io')

    // Verificar logo/título presente
    cy.contains('jQuery').should('be.visible')

    // Click en enlace de navegación
    cy.contains('Commands').click()

    // Verificar navegación a página de comandos
    cy.url().should('include', '/commands')

    // Verificar contenido específico
    cy.contains('Action').should('be.visible')
  })

  it('prueba formularios y validaciones en interfaz externa', () => {
    // Visitar página de formularios
    cy.visit('https://example.cypress.io/commands/actions')

    // Verificar campo de texto
    cy.get('.action-input[type="text"]')
      .should('exist')

    // Escribir en campo
    cy.get('.action-input[type="text"]')
      .type(' texto de prueba ')

    // Verificar valor
    cy.get('.action-input[type="text"]')
      .should('have.value', ' texto de prueba ')

    // Limpiar campo
    cy.get('.action-input[type="text"]')
      .clear()
      .should('have.value', '')
  })

  it('prueba checkboxes y radio buttons', () => {
    // Visitar página con checkboxes
    cy.visit('https://example.cypress.io/commands/actions')
    
    // Verificar estado inicial
    cy.get('.action-checkboxes [type="checkbox"]')
      .first()
      .should('not.be.checked')
    
    // Marcar checkbox
    cy.get('.action-checkboxes [type="checkbox"]')
      .first()
      .check()
      .should('be.checked')
    
    // Desmarcar
    cy.get('.action-checkboxes [type="checkbox"]')
      .first()
      .uncheck()
      .should('not.be.checked')
  })

  it('interactúa con formulario de ejemplo externo', () => {
    cy.visit('https://example.cypress.io/commands/actions')

    cy.get('h1').should('contain', 'Actions')
    cy.get('.action-email').should('exist')
    cy.get('.action-email')
      .type('test@example.com')
      .should('have.value', 'test@example.com')
  })

  it('verifica checkbox y select en interfaz externa', () => {
    cy.visit('https://example.cypress.io/commands/actions')

    cy.get('.action-checkboxes [type="checkbox"]')
      .first()
      .check()
      .should('be.checked')

    cy.get('.action-select')
      .select('apples')
      .should('have.value', 'fr-apples')
  })
})
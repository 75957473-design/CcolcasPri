// ***********************************************
// This example commands.js shows you how to
// create various custom commands and overwrite
// existing commands.
//
// For more comprehensive examples of custom
// commands please read more here:
// https://on.cypress.io/custom-commands
// ***********************************************

// Comando personalizado para login como vendedor
Cypress.Commands.add('loginAsSeller', (email, password) => {
  cy.visit('/login')
  cy.get('[data-cy="input-email"]').type(email)
  cy.get('[data-cy="input-password"]').type(password)
  cy.get('[data-cy="btn-login"]').click()
  cy.url().should('eq', `${Cypress.config().baseUrl}/`)
})

// Comando personalizado para login como repartidor
Cypress.Commands.add('loginAsDelivery', (email, password) => {
  cy.visit('/login')
  cy.get('[data-cy="input-email"]').type(email)
  cy.get('[data-cy="input-password"]').type(password)
  cy.get('[data-cy="btn-login"]').click()
  cy.url().should('eq', `${Cypress.config().baseUrl}/`)
})

// Comando para verificar que el usuario está autenticado
Cypress.Commands.add('shouldBeAuthenticated', () => {
  cy.get('[data-cy="btn-logout"]').should('be.visible')
})

// Comando para verificar que el usuario NO está autenticado
Cypress.Commands.add('shouldNotBeAuthenticated', () => {
  cy.get('[data-cy="btn-login"]').should('exist')
})

// Comando para limpiar y agregar al carrito
Cypress.Commands.add('addToCart', (productId) => {
  cy.request({
    method: 'POST',
    url: '/cart/add',
    body: {
      product_id: productId,
      quantity: 1
    },
    headers: {
      'X-Requested-With': 'XMLHttpRequest'
    }
  })
})

// Comando para obtener el conteo del carrito
Cypress.Commands.add('getCartCount', () => {
  return cy.get('[data-cy="cart-count"]').invoke('text')
})
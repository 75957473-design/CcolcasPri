// ============================================================
// PRUEBA DE REGISTRO DE USUARIO - CColcas
// Tipo: Prueba de aceptación (E2E)
// Nivel: Funcional - Valida flujo registro/login HU-002
// ============================================================

describe('Registro de usuario - HU-002', () => {
  beforeEach(() => {
    // Usar datos únicos para cada test
    const timestamp = Date.now();
    cy.envData = {
      name: `Usuario ${timestamp}`,
      email: `usuario${timestamp}@test.com`,
      password: 'Password123!'
    };
  })

  it('CP-HU002-001: registra un nuevo usuario correctamente', () => {
    // Given: Usuario en la página de registro
    cy.visit('/register')
    
    // And: Se muestra el formulario de registro
    cy.get('[data-cy="btn-registrar"]').should('contain', 'Crear Cuenta')
    
    // When: El usuario completa el formulario
    cy.get('[data-cy="input-name"]').type(cy.envData.name)
    cy.get('[data-cy="input-email"]').type(cy.envData.email)
    cy.get('[data-cy="input-password"]').type(cy.envData.password)
    cy.get('[data-cy="input-confirm-password"]').type(cy.envData.password)
    
    // And: El usuario pulsa registrar
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Then: Se muestra mensaje de bienvenida y se redirige a inicio
    cy.contains('Bienvenido a CColcas').should('be.visible')
    cy.url().should('eq', `${ Cypress.config().baseUrl }/`)
    
    // And: El usuario está autenticado
    cy.get('[data-cy="btn-logout"]').should('be.visible')
    
    // And: El badge del carrito muestra 0
    cy.get('[data-cy="cart-count"]').should('have.text', '0')
  })

  it('CP-HU002-002: muestra error al intentar registrar email existente', () => {
    // Given: Un usuario registrado previamente
    const timestamp = Date.now();
    const existingEmail = `duplicado${timestamp}@test.com`;
    
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Usuario Original')
    cy.get('[data-cy="input-email"]').type(existingEmail)
    cy.get('[data-cy="input-password"]').type('Password123!')
    cy.get('[data-cy="input-confirm-password"]').type('Password123!')
    cy.get('[data-cy="btn-registrar"]').click()
    cy.contains('Bienvenido a CColcas')
    
    // Cerrar sesión
    cy.get('[data-cy="btn-logout"]').click()
    
    // And: El usuario intenta registrarse con el mismo email
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Usuario Duplicado')
    cy.get('[data-cy="input-email"]').type(existingEmail)
    cy.get('[data-cy="input-password"]').type('Password456!')
    cy.get('[data-cy="input-confirm-password"]').type('Password456!')
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Then: Se muestra error de validación
    cy.contains('Este correo electrónico ya está registrado').should('be.visible')
  })

  it('CP-HU002-003: muestra error al contraseña menor de 8 caracteres', () => {
    // When: El usuario ingresa una contraseña corta
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Test User')
    cy.get('[data-cy="input-email"]').type('test.corto@test.com')
    cy.get('[data-cy="input-password"]').type('123')
    cy.get('[data-cy="input-confirm-password"]').type('123')
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Then: Se muestra error de validación
    cy.contains('La contraseña debe tener al menos 8 caracteres').should('be.visible')
  })

  it('CP-HU002-004: muestra error al no confirmar contraseña', () => {
    // When: El usuario no confirma correctamente la contraseña
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type('Test User')
    cy.get('[data-cy="input-email"]').type('test.confirm@test.com')
    cy.get('[data-cy="input-password"]').type('Password123')
    cy.get('[data-cy="input-confirm-password"]').type('OtraClave')
    cy.get('[data-cy="btn-registrar"]').click()
    
    // Then: Se muestra error de validación
    cy.contains('confirmación').should('be.visible')
  })

  it('CP-HU002-005: cambia entre pestañas login/registro', () => {
    // Given: Usuario en página de login
    cy.visit('/login')
    
    // And: El tab de login está activo
    cy.get('[data-cy="tab-login"]').should('have.class', 'active')
    
    // When: El usuario hace click en "Crear Cuenta"
    cy.get('[data-cy="tab-register"]').click()
    
    // Then: Se muestra el formulario de registro
    cy.get('[data-cy="input-name"]').should('be.visible')
    cy.url().should('include', '/register')
  })

  it('CP-HU002-006: inicia sesión correctamente después de registro', () => {
    // Given: Se registra un nuevo usuario
    const timestamp = Date.now();
    cy.visit('/register')
    cy.get('[data-cy="input-name"]').type(`Login Test ${timestamp}`)
    cy.get('[data-cy="input-email"]').type(`logintest${timestamp}@test.com`)
    cy.get('[data-cy="input-password"]').type('Password123!')
    cy.get('[data-cy="input-confirm-password"]').type('Password123!')
    cy.get('[data-cy="btn-registrar"]').click()
    
    // When: El usuario cierra sesión
    cy.get('[data-cy="btn-logout"]').click()
    
    // And: Va a la página de login
    cy.visit('/login')
    
    // When: Inicia sesión con sus credenciales
    cy.get('[data-cy="input-email"]').type(`logintest${timestamp}@test.com`)
    cy.get('[data-cy="input-password"]').type('Password123!')
    cy.get('[data-cy="btn-login"]').click()
    
    // Then: Se redirige a inicio y muestra mensaje de bienvenida
    cy.url().should('eq', `${ Cypress.config().baseUrl }/`)
    cy.contains('Bienvenido a CColcas').should('be.visible')
  })
})
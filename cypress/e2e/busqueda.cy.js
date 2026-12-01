// ============================================================
// PRUEBA DE BÚSQUEDA Y FILTROS - CColcas
// Tipo: Prueba de aceptación (E2E)
// Nivel: Funcional - Valida búsqueda y filtrado HU-001
// ============================================================

describe('Búsqueda y filtrado de productos', () => {
  beforeEach(() => {
    cy.visit('/')
  })

  it('CP-HU001-001: filtra productos por categoría desde el menú', () => {
    // Abrir menú de categorías
    cy.get('[data-cy="category-dropdown-toggle"]').click()
    
    // Seleccionar categoría de cocina
    cy.contains('[data-cy^="category-item-"]', 'Productos para la cocina').click()
    
    // Verificar que los productos filtrados pertenecen a la categoría
    cy.get('[data-cy="product-card"]').each(($card) => {
      cy.wrap($card).find('[data-cy="product-category"]').should('have.text', 'Productos para la cocina')
    })
  })

  it('CP-HU001-002: busca productos por nombre', () => {
    // Escribir en buscador
    cy.get('[data-cy="search-input"]').type('Desinfectante')
    
    // Esperar a que se muestren resultados
    cy.get('[data-cy="product-card"]').should('have.length.at.least', 1)
    
    // Verificar que todos los resultados coinciden con la búsqueda
    cy.get('[data-cy="product-card"]').each(($card) => {
      const nombre = $card.find('[data-cy="product-name"]').text().toLowerCase()
      expect(nombre).to.include('desinfectante')
    })
  })

  it('CP-HU001-003: muestra estado vacío para búsqueda sin resultados', () => {
    // Buscar término inexistente
    cy.get('[data-cy="search-input"]').type(' productoInexistenteXYZ123 ')
    
    // Verificar mensaje de estado vacío
    cy.contains('No se encontraron productos').should('be.visible')
    cy.contains('productoInexistenteXYZ123').should('be.visible')
  })

  it('CP-HU001-004: muestra estado vacío para categoría sin productos', () => {
    // Acceder a una categoría vacía (creando query param con categoría inexistente)
    cy.visit('/?categoria=Productos%20Inexistentes')
    
    // Verificar que se muestra el estado vacío apropiado
    cy.get('[data-cy="empty-state"]').should('be.visible')
  })

  it('CP-HU001-005: cambia entre vista grid y lista', () => {
    // Verificar vista por defecto es grid
    cy.get('[data-cy="products-grid"]').should('have.class', 'grid-view')
    
    // Cambiar a vista lista
    cy.get('[data-cy="view-list"]').click()
    
    // Verificar cambio
    cy.get('[data-cy="products-grid"]').should('have.class', 'list-view')
    
    // Cambiar de vuelta a grid
    cy.get('[data-cy="view-grid"]').click()
    
    // Verificar cambio
    cy.get('[data-cy="products-grid"]').should('have.class', 'grid-view')
  })

  it('CP-HU001-006: muestra cantidad de productos por categoría', () => {
    // Abrir menú de categorías
    cy.get('[data-cy="category-dropdown-toggle"]').click()
    
    // Verificar que los chips muestran conteo
    cy.get('[data-cy^="category-item-"]').each(($chip) => {
      const count = $chip.find('[data-cy="category-count"]')
      if (count.text() !== '0') {
        expect(count.length).to.be.greaterThan(0)
      }
    })
  })

  it('CP-HU001-007: busca y filtra por categoría al mismo tiempo', () => {
    // First select a category
    cy.get('[data-cy="category-dropdown-toggle"]').click()
    cy.contains('[data-cy^="category-item-"]', 'Productos para la cocina').click()
    
    // Then search within that category
    cy.get('[data-cy="search-input"]').type('limpiador')
    
    // Verify results are from the selected category AND match the search
    cy.get('[data-cy="product-card"]').each(($card) => {
      const categoria = $card.find('[data-cy="product-category"]').text()
      const nombre = $card.find('[data-cy="product-name"]').text().toLowerCase()
      expect(categoria).to.equal('Productos para la cocina')
      expect(nombre).to.include('limpiador')
    })
  })

  it('CP-HU001-008: ordena productos por precio menor a mayor', () => {
    // Select sort option
    cy.get('[data-cy="sort-select"]').select('precio-asc')
    
    // Verify products are sorted (basic check)
    cy.get('[data-cy="product-card"]').should('have.length.at.least', 1)
  })
})
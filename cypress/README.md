# Pruebas de Aceptación Cypress - CColcas

## 📋 Documentación del Laboratorio

Este proyecto incluye pruebas de aceptación con **Cypress** conforme al laboratorio de "Pruebas y Calidad de Software".

### 🎯 Objetivos del Laboratorio

- Explicar qué es Cypress y para qué sirve en pruebas de aceptación
- Instalar Cypress en un proyecto Laravel
- Reconocer la estructura básica de un proyecto Cypress
- Automatizar pruebas sobre interfaces propias del proyecto
- Automatizar pruebas sobre interfaces externas de demostración

### 📁 Estructura del Proyecto Cypress

```
cypress/
├── e2e/
│   ├── registro.cy.js              # Pruebas de registro de usuario (HU-002)
│   ├── compra.cy.js                # Pruebas de compra y carrito (HU-003)
│   ├── búsqueda.cy.js              # Pruebas de búsqueda y filtrado
│   └── interfaz_externa.cy.js      # Pruebas demostrativas (ejemplo.cypress.io)
├── fixtures/
│   └── user.json                   # Datos de usuarios de prueba
└── support/
    ├── e2e.js                      # Configuración global de pruebas
    └── commands.js                 # Comandos personalizados
```

### 🚀 Scripts NPM Disponibles

| Script | Descripción |
|--------|-------------|
| `npm run cypress:open` | Abrir Cypress en modo interactivo |
| `npm run cypress:run` | Ejecutar todas las pruebas en modo headless |
| `npm run test:all` | Ejecutar dev server + Cypress |

### 🧪 Tipos de Pruebas Implementadas

| Archivo | Tipo | Nivel | Descripción |
|---------|------|-------|-------------|
| `registro.cy.js` | E2E | Funcional | Flujo completo de registro y login |
| `compra.cy.js` | E2E | Funcional | Flujo de carrito y generación de pedidos |
| `búsqueda.cy.js` | E2E | Funcional | Búsqueda, filtrado y vistas |
| `interfaz_externa.cy.js` | E2E | Demostración | Pruebas en sitio externo para aprendizaje |

### 📌 Selectores Cypress (data-cy)

Los elementos de la interfaz han sido actualizados con atributos `data-cy` para selectores estables:

```html
<!-- Ejemplos -->
<input data-cy="input-email" type="email">
<button data-cy="btn-agregar">Agregar</button>
<span data-cy="cart-count">5</span>
```

### 🏃‍♂️ Ejecutar las Pruebas

#### 1. Asegurar que el servidor Laravel está corriendo:
```bash
php artisan serve
```

#### 2. Abrir Cypress en modo interactivo:
```bash
npm run cypress:open
```

#### 3. O ejecutar en terminal (modo headless):
```bash
npm run cypress:run
```

### ✅ Buenas Prácticas Implementadas

1. **Selectores estables**: Uso de `data-cy` en lugar de selectores CSS frágiles
2. **Datos únicos**: Generación de emails únicos con timestamp
3. **Organización**: Tests agrupados por funcionalidad
4. **Documentación**: Comentarios explicativos en cada test
5. **Código único de orden**: Validación del formato `ORD-YYYYMMDD-XXXXX`

### 📚 Referencias

- [Documentación Cypress](https://docs.cypress.io/)
- [Testing Library - Guía de selectores](https://testing-library.com/docs/queries/byrole/)
- Laboratorio: "Pruebas de aceptación con Cypress" - Universidad Continental
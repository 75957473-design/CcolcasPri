# MATRIZ DE PRUEBAS DE REGRESIÓN - AUTOMATIZADAS (REG)

## Proyecto CColcas - E-commerce de Productos de Limpieza

---

### **Formato de columnas (PÁGINA 13-20 del material)**
| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |

---

## **REG-001: Validación de Registro de Usuario**

| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |
|----|--------|-------------------|----------|----------------|-----------|-------|---------------------|------------------------|
| REG-001 | Autenticación | Sistema Automatizado | Verificar flujo de registro | Base de datos tests limpia | Registro exitoso con datos válidos | 1. Visitar `/register`<br>2. Ingresar nombre, email único y password válido<br>3. Hacer clic en "Crear Cuenta"<br>4. Verificar respuesta HTTP | HTTP 302 redirect a `/`<br>Base de datos contiene nuevo usuario<br>Session contiene usuario autenticado | Registro exitoso crea usuario y establece sesión |

---

## **REG-002: Filtros del Catálogo por Categoría**

| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |
|----|--------|-------------------|----------|----------------|-----------|-------|---------------------|------------------------|
| REG-002 | Catálogo | Sistema Automatizado | Verificar filtrado por categoría | Productos en BD distribuidos en 4 categorías | Filtrado por categoría válida | 1. Acceder a `/`<br>2. Click en dropdown categorías<br>3. Seleccionar "Productos para la casa"<br>4. Esperar respuesta | URL contiene `?categoria=Productos+para+la+casa`<br>Productos visibles pertenecen solo a esa categoría | Filtrado devuelve solo productos de categoría seleccionada |

---

## **REG-003: Agregar al Carrito**

| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |
|----|--------|-------------------|----------|----------------|-----------|-------|---------------------|------------------------|
| REG-003 | Carrito | Sistema Automatizado | Agregar producto al carrito | Usuario autenticado<br>Productos visibles en home | Agregar primer producto disponible | 1. Visitar `/`<br>2. Localizar primer producto con stock > 0<br>3. Click en botón "Agregar al carrito"<br>4. Verificar contador carrito | Toast "Producto agregado al carrito" visible<br>Contador carrito incrementado en 1<br>localStorage actualizado | Producto agregado exitosamente al carrito |

---

## **REG-004: Creación de Pedido (Sin Pasarela)**

| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |
|----|--------|-------------------|----------|----------------|-----------|-------|---------------------|------------------------|
| REG-004 | Compra/Pedido | Sistema Automatizado | Crear pedido sin pago | Usuario con carrito con al menos 1 ítem | Crear pedido desde carrito | 1. Visitar `/cart`<br>2. Verificar ítem en carrito<br>3. Click en botón "Comprar"<br>4. Confirmar compra<br>5. Verificar redirección | Mensaje "Pedido registrado" visible<br>Código de orden en formato `ORD-XXXXXXXX-XXXXX`<br>Base de datos muestra nuevo pedido | Pedido creado con estado "pendiente" |

---

## **REG-005: Panel Vendedor - Pedidos Pendientes**

| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |
|----|--------|-------------------|----------|----------------|-----------|-------|---------------------|------------------------|
| REG-005 | Panel Vendedor | Sistema Automatizado | Acceso a panel de pedidos pendientes | Usuario con rol "vendedor" autenticado | Vendedor accede a su panel | 1. Iniciar sesión como vendedor<br>2. Acceder a `/vendedor/pedidos-pendientes`<br>3. Verificar respuesta HTTP<br>4. Verificar elementos de la vista | HTTP 200 OK<br>Vista "pedidos-pendientes" renderizada<br>Lista de pedidos visible con tabla | Vendedor puede acceder al panel sin errores |

---

## **Resumen REG**

| Tipo de prueba | Cantidad | Descripción |
|----------------|----------|-------------|
| Regresión funcional | 5 | Cobertura de flujos críticos del usuario |
| **TOTAL** | **5** | Casos de regresión validados automáticamente |

---

### **Ubicación de tests automatizados**

| Archivo | Tests contenidos |
|---------|------------------|
| `cypress/e2e/registro.cy.js` | REG-001 (registro usuario) |
| `cypress/e2e/compra.cy.js` | REG-002, REG-003, REG-004 (carrito y compra) |
| `cypress/e2e/pedido.cy.js` | REG-005 (panel vendedor) |

---

**Comando de ejecución:**
```bash
# Ejecutar todas las pruebas de regresión
npx cypress run --spec "cypress/e2e/*.cy.js"

# Ejecutar por archivo
npx cypress run --spec "cypress/e2e/registro.cy.js"
npx cypress run --spec "cypress/e2e/compra.cy.js"
npx cypress run --spec "cypress/e2e/pedido.cy.js"
npx cypress run --spec "cypress/e2e/entrega.cy.js"
```

---

**Fecha de creación:** 2026-11-29  
**Versión:** 1.0  
**Formato:** Matriz de Pruebas de Regresión REG-XX
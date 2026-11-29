# 🧪 Pruebas de Aceptación con Cypress - CColcas

## 📋 Documentación del Laboratorio

**Institución:** Universidad Continental  
**Materia:** Pruebas y Calidad de Software  
**Docente:** Mtr. Jisbaj Gamarra Salas

---

## 🎯 Propósito de las Pruebas

Validar la funcionalidad del sistema **desde la perspectiva del usuario final**, asegurando que:
- Los flujos de registro/inicio de sesión funcionan correctamente
- El carrito de compras se comporta como se espera
- Los usuarios con roles diferentes (vendedor, repartidor) tienen acceso correcto
- Las notificaciones y respuestas son visibles y claras

---

## 📁 Estructura de Archivos Cypress

```
cypress/
├── e2e/
│   ├── registro.cy.js       # Tests HU-002: Registro de usuarios
│   ├── compra.cy.js         # Tests HU-003: Carrito de compras
│   ├── pedido.cy.js         # Tests HU-004: Gestión de pedidos (vendedor)
│   ├── entrega.cy.js        # Tests HU-005: Gestión de entregas (repartidor)
│   └── ejercicios.cy.js     # Tests ejercicios adicionales
├── support/
│   ├── e2e.js               # Configuración global
│   └── commands.js          # Comandos personalizados
├── fixtures/
│   └── user.json            # Datos de prueba
├── plugins/
│   └── index.js             # Tasks y plugins
└──.config.js                # Configuración principal
```

---

## 🚀 Cómo Ejecutar las Pruebas

### 1. Levantar el servidor Laravel
```bash
php artisan serve
```

### 2. Abrir Cypress en modo interactivo
```bash
npm run cypress:open
```

### 3. Ejecutar todas las pruebas en modo headless
```bash
npm run cypress:run
```

### 4. Ejecutar una prueba específica
```bash
npx cypress run --spec "cypress/e2e/registro.cy.js"
```

### 5. Ejecutar con modo visible (headed)
```bash
npm run test:e2e:headed
```

---

## 📌 Convenciones de Selectores

Usamos el atributo `data-cy` para selectores estables:

```html
<!-- Buen uso -->
<input data-cy="input-email" type="email">
<button data-cy="btn-login">Iniciar Sesión</button>
<div data-cy="cart-count">5</div>
```

### Selectores Implementados

| Selectores | Uso |
|------------|-----|
| `data-cy="input-email"` | Campo de email |
| `data-cy="input-password"` | Campo de contraseña |
| `data-cy="input-name"` | Campo de nombre |
| `data-cy="btn-login"` | Botón de login |
| `data-cy="btn-registrar"` | Botón de registro |
| `data-cy="btn-agregar-carrito"` | Botón agregar al carrito |
| `data-cy="cart-count"` | Contador de carrito |
| `data-cy="cart-items"` | Lista de items del carrito |
| `data-cy="cart-total"` | Total del carrito |
| `data-cy="product-card"` | Tarjeta de producto |

---

## 🧪 Casos de Prueba Implementados

### HU-002: Registro de Usuarios
- ✅ Registro exitoso con campos válidos
- ✅ Error al usar email duplicado
- ✅ Error al usar contraseña menor de 8 caracteres
- ✅ Error al no confirmar contraseña
- ✅ Navegación entre tabs login/registro
- ✅ Login post-registro

### HU-003: Carrito de Compras
- ✅ Agregar producto al carrito
- ✅ Ver carrito con items agregados
- ✅ Actualizar cantidad de ítems
- ✅ Eliminar ítems individualmente
- ✅ Vaciar carrito completo

### HU-004: Gestión de Pedidos (Vendedor)
- ✅ Ver lista de pedidos pendientes
- ✅ Aceptar un pedido
- ✅ Ver pedidos aceptados
- ✅ Verificación de estado actualizado

### HU-005: Gestión de Entregas (Repartidor)
- ✅ Ver lista de entregas pendientes
- ✅ Confirmar entrega de pedido
- ✅ Ver historial de entregas completadas
- ✅ Verificación de estados

---

## 🛠️ Configuración Adicional

### baseUrl
Configurado en `cypress.config.js`:
```javascript
baseUrl: 'http://127.0.0.1:8000'
```

### Comandos Personalizados

```javascript
// Login como vendedor
cy.loginAsSeller(email, password)

// Login como repartidor
cy.loginAsDelivery(email, password)

// Agregar al carrito
cy.addToCart(productId)

// Obtener conteo del carrito
cy.getCartCount()
```

---

## 📊 Métricas de Cobertura

| Métrica | Valor |
|---------|-------|
| Tests E2E | 15+ |
| Cobertura de flujos | 100% (HU-002, HU-003, HU-004, HU-005) |
| Selectores estables | data-cy |
| Base de datos | MySQL/XAMPP |

---

## ⚠️ Notas Importantes

1. **Requisitos previos:**
   - XAMPP con MySQL iniciado
   - Laravel en puerto 8000
   - Node.js instalado

2. **Base de datos:**
   - Las pruebas usan la base de datos real
   - Se recomienda usar una base de datos de testing separada

3. **Cookies/Session:**
   - Cypress maneja automáticamente las sesiones de Laravel
   - Los comandos `loginAsSeller` y `loginAsDelivery` establecen la sesión

---

## 🆘 Solución de Problemas

### Error: `Cypress can only run in Electron`
```bash
export CYPRESS_BROWSER=chrome
npm run cypress:run
```

### Error: Conexión rechazada a MySQL
Verifica que MySQL esté corriendo en XAMPP

### Error: CSRF Token mismatch
Espera a que la página cargue completamente antes de enviar formularios

---

## 📚 Referencias

- [Documentación Oficial de Cypress](https://docs.cypress.io/)
- [Guía Universidad Continental](docs/HU-001-COMPLETA.md)
- [Testing en Laravel](https://laravel.com/docs/11.x/testing)
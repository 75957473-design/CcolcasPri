# MATRIZ DE PRUEBAS DE ACEPTACIÓN - USUARIO FINAL (UAT)
## Proyecto CColcas - E-commerce de Productos de Limpieza

---

### **Formato de columnas (PÁGINA 13-20 del material)**
| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |

---

## **UAT-001: Registro de Nuevo Usuario Comprador**

| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |
|----|--------|-------------------|----------|----------------|-----------|-------|---------------------|------------------------|
| UAT-001 | Autenticación | Comprador | Registrar nueva cuenta | N/A | Usuario nuevo accede a formulario de registro | 1. Visitar URL `/register`<br>2. Completar campo Nombre con texto válido<br>3. Completar campo Email con email único<br>4. Completar campo Contraseña con mínimo 8 caracteres<br>5. Confirmar contraseña igual<br>6. Hacer clic en botón "Crear Cuenta" | Redirección a página principal `/`<br>Mensaje de bienvenida visible<br>Botón "Cerrar Sesión" visible | Usuario creado exitosamente y autenticado |

---

## **UAT-002: Navegación por Categorías**

| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |
|----|--------|-------------------|----------|----------------|-----------|-------|---------------------|------------------------|
| UAT-002 | Catálogo | Comprador | Filtrar productos por categoría | Usuario autenticado<br>Productos en BD en 4 categorías oficiales | Usuario filtra por "Productos para la cocina" | 1. Acceder a página principal `/`<br>2. Hacer clic en dropdown de categorías<br>3. Seleccionar "Productos para la cocina"<br>4. Esperar carga de productos | URL conparámetro `?categoria=Productos+para+la+cocina`<br>Mostrar solo productos de cocina<br>No mostrar productos de otras categorías | Solo productos de cocina visibles, filtro funcional |

---

## **UAT-003: Agregar al Carrito y Crear Pedido**

| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |
|----|--------|-------------------|----------|----------------|-----------|-------|---------------------|------------------------|
| UAT-003 | Carrito/Compra | Comprador | Comprar un producto sin pasarela de pago | Usuario autenticado<br>Al menos 1 producto disponible<br>Stock > 0 | Usuario crea pedido exitosamente | 1. Visitar home `/`<br>2. Agregar producto al carrito con botón "Agregar"<br>3. Visitar `/cart`<br>4. Verificar ítem en carrito<br>5. Hacer clic en "Comprar"<br>6. Confirmar pedido | Mensaje "Pedido registrado" visible<br>Código único de orden (formato ORD-XXXXXXXX-XXXXX) visible<br>Botón "Ver Historial de Pedidos" visible | Pedido creado con código único |

---

## **UAT-004: Panel de Ventas del Vendedor**

| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |
|----|--------|-------------------|----------|----------------|-----------|-------|---------------------|------------------------|
| UAT-004 | Panel Vendedor | Vendedor | Ver pedidos pendientes de envío | Usuario con rol "vendedor" autenticado<br>Pedidos en estado "pendiente" | Vendedor visualiza lista de pedidos | 1. Iniciar sesión como vendedor<br>2. Acceder a `/vendedor/pedidos-pendientes`<br>3. Revisar lista de pedidos con estado "pendiente"<br>4. Ver detalle de un pedido | Listado de pedidos con información: código, cliente, productos, total<br>Botón "Actualizar estado" visible | Vendedor puede identificar y gestionar pedidos pendientes |

---

## **UAT-005: Panel de Entregas del Repartidor**

| ID | Módulo | Usuario evaluador | Objetivo | Precondiciones | Escenario | Pasos | Resultado esperado | Criterio de aceptación |
|----|--------|-------------------|----------|----------------|-----------|-------|---------------------|------------------------|
| UAT-005 | Panel Repartidor | Repartidor | Ver entregas pendientes | Usuario con rol "repartidor" autenticado<br>Entregas pendientes asignadas | Repartidor visualiza y gestiona entregas | 1. Iniciar sesión como repartidor<br>2. Acceder a `/repartidor/entregas-pendientes`<br>3. Ver lista de entregas con dirección y cliente<br>4. Seleccionar entrega para marcar como completada | Listado de entregas con: código, dirección de entrega, cliente<br>Botón "Marcar como entregado" visible | Repartidor puede identificar y confirmar entregas |

---

## **Resumen UAT**

| Usuario | Cantidad de casos | Descripción |
|---------|-------------------|-------------|
| Comprador | 3 | Registro, navegación, compra |
| Vendedor | 1 | Gestión de pedidos pendientes |
| Repartidor | 1 | Gestión de entregas pendientes |
| **TOTAL** | **5** | Casos de aceptación validados |

---

**Fecha de creación:** 2026-11-29  
**Versión:** 1.0  
**Formato:** Matriz de Pruebas de Aceptación UAT-XX
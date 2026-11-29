# MATRIZ DE PRUEBAS DE REGRESIÓN - PROYECTO CColcas
## Formato: Páginas 18-20 del material de estudio

---

## REG-01: Verificar registro de usuario después de corrección de validaciones

**Caso de prueba REG-01:** Registro de usuario comprador después de validaciones
**Módulo:** Registro/Autenticación
**Cambio realizado:** Se corrigió la validación de contraseña mínima a 8 caracteres y se agregó verificación de email único.

**Campo Ejemplo**
---|---
ID | REG-01
Objetivo | Verificar que la corrección no afectó el flujo de registro de usuarios nuevos.
Precondiciones | Usuario sin sesión anteriormente activa y con datos válidos.
Datos de prueba | Email único, contraseña con 8 caracteres o más.
Pasos | 1. Acceder a página de registro. 2. Completar formulario con datos válidos. 3. Hacer clic en registrar. 4. Verificar redirección al homepage.
Resultado esperado | El usuario se crea correctamente, se inicia sesión automáticamente y recibe mensaje de bienvenida.

**Campo Ejemplo**
---|---
Resultado obtenido | Pendiente de ejecución.
Estado | Pendiente / Aprobado / Fallido
Evidencia | Captura de pantalla del registro exitoso, query a tabla users, verificación del contador del carrito.

---

## REG-02: Verificar carrito después de refactorización de CartService

**Caso de prueba REG-02:** Agregar y modificar productos en carrito
**Módulo:** Carrito de compras
**Cambio realizado:** Se refactorizó CartService.php separando lógica de agregar, actualizar y eliminar ítems.

**Campo Ejemplo**
---|---
ID | REG-02
Objetivo | Verificar que la refactorización no afectó las operaciones del carrito.
Precondiciones | Usuario autenticado con al menos un producto activo en catálogo.
Datos de prueba | Producto con ID=1, stock>=10, usuario con sesión activa.
Pasos | 1. Agregar producto al carrito vía POST /cart/add. 2. Incrementar cantidad con POST /cart/increment. 3. Verificar contador actualizado. 4. Eliminar ítem con DELETE /cart/remove.
Resultado esperado | El carrito refleja todos los cambios correctamente, contador actualizado en cada operación.

**Campo Ejemplo**
---|---
Resultado obtenido | Pendiente de ejecución.
Estado | Pendiente / Aprobado / Fallido
Evidencia | Capturas del carrito en cada paso, queries a tabla cart_items, respuesta JSON de cada endpoint.

---

## REG-03: Verificar creación de pedidos después de corrección de descuento de stock

**Caso de prueba REG-03:** Crear pedido pre-pago con descuento automático de stock
**Módulo:** Proceso de compra
**Cambio realizado:** Se corrigió el bloqueo de stock para evitar ventas concurrentes y se actualizó el método decreaseStock.

**Campo Ejemplo**
---|---
ID | REG-03
Objetivo | Verificar que la corrección no afectó el flujo de creación de pedidos ni el descuento de stock.
Precondiciones | Producto con stock >= cantidad en carrito, usuario con carrito poblado.
Datos de prueba | Producto ID=1, stock inicial=10, carrito con qty=2.
Pasos | 1. Verificar stock inicial del producto. 2. Crear pedido vía POST /orders/create. 3. Verificar stock después de creación del pedido.
Resultado esperado | El stock disminuye correctamente y el nuevo pedido tiene estado "pendiente_pago" con código único ORD-YYYYMMDD-XXXXX.

**Campo Ejemplo**
---|---
Resultado obtenido | Pendiente de ejecución.
Estado | Pendiente / Aprobado / Fallido
Evidencia | Query a tabla orders, query a tabla products (verificación de stock), captura de confirmación del pedido.

---

## REG-04: Verificar panel vendedor después de actualización de middleware

**Caso de prueba REG-04:** Acceso a panel de vendedor
**Módulo:** Gestión de pedidos - Panel vendedor
**Cambio realizado:** Se actualizó EnsureUserIsSeller.php para manejar correctamente el rol is_seller.

**Campo Ejemplo**
---|---
ID | REG-04
Objetivo | Verificar que la actualización del middleware no afectó el acceso al panel de vendedor.
Precondiciones | Usuario con is_seller=true, al menos un pedido en estado "pendiente_pago".
Datos de prueba | Usuario vendedor con email registrado, pedido pendiente con código ORD-XXXXX.
Pasos | 1. Iniciar sesión como usuario vendedor. 2. Acceder a /vendedor/pedidos-pendientes. 3. Verificar que el usuario puede ver la lista de pedidos pendientes. 4. Aceptar un pedido. 5. Verificar el pedido en lista de aceptados.
Resultado esperado | El usuario vendedor accede correctamente al panel, ve y gestiona pedidos pendientes.

**Campo Ejemplo**
---|---
Resultado obtenido | Pendiente de ejecución.
Estado | Pendiente / Aprobado / Fallido
Evidencia | Captura del panel vendedor, query a tabla orders (verificación de estados), captura del cambio de estado.

---

## REG-05: Verificar confirmación de entrega después de actualización de modelo Order

**Caso de prueba REG-05:** Confirmar entrega de pedido por repartidor
**Módulo:** Gestión de entregas - Panel repartidor
**Cambio realizado:** Se agregaron campos delivery_driver_id y delivered_at al modelo Order.

**Campo Ejemplo**
---|---
ID | REG-05
Objetivo | Verificar que la actualización del modelo no afectó el flujo de confirmación de entregas.
Precondiciones | Pedido en estado "aceptado", usuario con is_delivery=true.
Datos de prueba | Pedido con ID=1, estado="aceptado", repartidor con email registrado.
Pasos | 1. Iniciar sesión como repartidor. 2. Acceder a /repartidor/entregas-pendientes. 3. Verificar el pedido en la lista. 4. Confirmar entrega. 5. Verificar estado cambiado a "entregado".
Resultado esperado | El pedido cambia a estado "entregado", se registra el ID del repartidor y la fecha de entrega.

**Campo Ejemplo**
---|---
Resultado obtenido | Pendiente de ejecución.
Estado | Pendiente / Aprobado / Fallido
Evidencia | Captura del historial de entregas, query a tabla orders (verificación de delivered_at y delivery_driver_id).

---

## ENFOQUES DE REGRESIÓN (Página 20)

| Enfoque | Cuándo conviene | Riesgo / Alcance |
|---------|-----------------|------------------|
| Retest-all | Antes de una versión final o sistema crítico. | Alto costo. |
| Selectiva | Cuando se conoce el componente modificado. | Puede omitir impactos indirectos. |
| Priorización | Cuando el tiempo es limitado. | Requiere evaluar criticidad. |
| Automatizada | Para pruebas repetitivas y frecuentes. | Requiere mantenimiento. |
| Smoke / sanidad | Como filtro rápido inicial. | Superficial a funciones críticas. No reemplaza regresión profunda. |
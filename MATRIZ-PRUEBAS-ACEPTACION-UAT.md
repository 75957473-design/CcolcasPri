# MATRIZ DE PRUEBAS DE ACEPTACIÓN - PROYECTO CColcas
## Formato: Páginas 13-15 del material de estudio

---

## UAT-01: Registro de usuario comprador

**ID:** UAT-01
**Módulo:** Registro/Autenticación
**Usuario evaluador:** Usuario nuevo/no autenticado

**Campo Descripción**
---|---
Objetivo | Validar que un nuevo usuario puede registrarse correctamente con sus datos personales.
Precondiciones | Ningún usuario previo con el mismo email.
Escenario | Usuario nuevo completa formulario de registro con email, contraseña e información personal.
Pasos | 1. Acceder a página de registro. 2. Completar campos nombre, email, contraseña y confirmación. 3. Hacer clic en registrar. 4. Ser redirigido al homepage.
Resultado esperado | El usuario se crea en la base de datos y se inicia sesión automáticamente.
Criterio de aceptación | Mensaje de bienvenida visible y contador de carrito actualizado con el nuevo usuario.

**Campo Descripción**
---|---
Resultado obtenido | Pendiente de ejecución.
Estado | Pendiente de ejecución.
Evidencia | Captura de pantalla del registro exitoso y query a tabla users.
Observaciones | Verificar que contraseña esté hasheada con bcrypt.
Fecha | Por registrar.

**DECISIÓN:** ☐ Acepta el caso ☐ No acepta el caso
**Responsable de aceptación:** QA Tester / Jefe de Calidad

---

## UAT-02: Agregar producto al carrito

**ID:** UAT-02
**Módulo:** Carrito de compras
**Usuario evaluador:** Usuario comprador autenticado

**Campo Descripción**
---|---
Objetivo | Validar que el usuario puede agregar productos al carrito desde la página principal.
Precondiciones | Usuario autenticado y producto activo con stock disponible.
Escenario | Usuario agrega un producto al carrito desde la tarjeta de producto.
Pasos | 1. Ingresar como usuario autenticado. 2. Navegar a página de inicio. 3. Ver producto disponible. 4. Hacer clic en "Agregar al carrito".
Resultado esperado | Mensaje visible de "Producto agregado al carrito" y contador del carrito actualizado.
Criterio de aceptación | El producto aparece en el carrito con cantidad correcta y precio unitario actualizado.

**Campo Descripción**
---|---
Resultado obtenido | Pendiente de ejecución.
Estado | Pendiente de ejecución.
Evidencia | Captura del carrito actualizado y query a tabla cart_items.
Observaciones | Verificar stock no negativo en producto.
Fecha | Por registrar.

**DECISIÓN:** ☐ Acepta el caso ☐ No acepta el caso
**Responsable de aceptación:** QA Tester / Jefe de Calidad

---

## UAT-03: Crear pedido pre-pago

**ID:** UAT-03
**Módulo:** Proceso de compra
**Usuario evaluador:** Usuario con productos en carrito

**Campo Descripción**
---|---
Objetivo | Validar que el usuario puede crear un orden de compra pre-pago.
Precondiciones | Usuario autenticado con al menos un producto en carrito y stock suficiente.
Escenario | Usuario confirma compra desde el carrito y genera un nuevo pedido.
Pasos | 1. Tener productos en carrito. 2. Verificar total y cantidad. 3. Hacer clic en "Comprar". 4. Confirmar creación del pedido.
Resultado esperado | Se genera un nuevo pedido con código único ORD-YYYYMMDD-XXXXX y estado "pendiente_pago".
Criterio de aceptación | El carrito queda vacío y se muestra página de confirmación del pedido.

**Campo Descripción**
---|---
Resultado obtenido | Pendiente de ejecución.
Estado | Pendiente de ejecución.
Evidencia | Captura del código de pedido y query a tabla orders.
Observaciones | Verificar que el stock se haya descantado.
Fecha | Por registrar.

**DECISIÓN:** ☐ Acepta el caso ☐ No acepta el caso
**Responsable de aceptación:** QA Tester / Jefe de Calidad

---

## UAT-04: Aceptar pedido por parte del vendedor

**ID:** UAT-04
**Módulo:** Gestión de pedidos - Panel vendedor
**Usuario evaluador:** Vendedor (usuario con rol is_seller=true)

**Campo Descripción**
---|---
Objetivo | Validar que el vendedor puede aceptar pedidos pendientes de pago.
Precondiciones | Usuario vendedor autenticado y pedido pendiente en su panel.
Escenario | Vendedor visualiza pedidos pendientes y los acepta manualmente.
Pasos | 1. Acceder a panel de vendedor. 2. Ver lista de pedidos pendientes. 3. Seleccionar un pedido específico. 4. Hacer clic en "Aceptar".
Resultado esperado | El pedido cambia a estado "aceptado" y se actualiza accepted_at.
Criterio de aceptación | El pedido aparece en la lista de pedidos aceptados con fecha actual.

**Campo Descripción**
---|---
Resultado obtenido | Pendiente de ejecución.
Estado | Pendiente de ejecución.
Evidencia | Captura de pantalla del pedido aceptado y query a tabla orders.
Observaciones | Verificar que el timestamp accepted_at sea actualizado.
Fecha | Por registrar.

**DECISIÓN:** ☐ Acepta el caso ☐ No acepta el caso
**Responsable de aceptación:** QA Tester / Jefe de Calidad

---

## UAT-05: Confirmar entrega por parte del repartidor

**ID:** UAT-005
**Módulo:** Gestión de entregas - Panel repartidor
**Usuario evaluador:** Repartidor (usuario con rol is_delivery=true)

**Campo Descripción**
---|---
Objetivo | Validar que el repartidor puede confirmar la entrega de pedidos aceptados.
Precondiciones | Repartidor autenticado y pedido con estado "aceptado" en su panel.
Escenario | Repartidor confirma la entrega de un pedido al cliente.
Pasos | 1. Acceder a panel de repartidor. 2. Ver pedidos pendientes de entrega. 3. Seleccionar un pedido. 4. Hacer clic en "Confirmar entrega".
Resultado esperado | El pedido cambia a estado "entregado" y se actualiza delivered_at y delivery_driver_id.
Criterio de aceptación | El pedido aparece en historial de entregas con fecha y repartidor asignado.

**Campo Descripción**
---|---
Resultado obtenido | Pendiente de ejecución.
Estado | Pendiente de ejecución.
Evidencia | Captura del historial de entregas y query a tabla orders.
Observaciones | Verificar que delivery_driver_id coincida con el ID del repartidor.
Fecha | Por registrar.

**DECISIÓN:** ☐ Acepta el caso ☐ No acepta el caso
**Responsable de aceptación:** QA Tester / Jefe de Calidad

---

## TIPOS DE PRUEBAS DE ACEPTACIÓN (Página 15)

| Tipo | Qué valida | Ejemplo breve CColcas |
|------|------------|------------------------|
| Usuario | Necesidades del usuario final o área solicitante. | Cliente final agrega y compra productos |
| Operacional | Operación real, soporte, datos y recuperación | Sistema procesa carrito y genera pedido |
| Contractual | Condiciones pactadas formalmente | Precio final incluye impuestos y envío |
| Regulatoria | Normas, roles o políticas externas | Datos del cliente se almacenan según normativa |
| Alfa / beta | Retroalimentación antes de liberar | Prueba interna del equipo antes de lanzamiento |
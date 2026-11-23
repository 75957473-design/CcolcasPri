# MATRIZ COMPLETA DE PRUEBAS HU-001 — FORMATO ORIGINAL EXACTO
## Originales (9) + Adicionales Implementados (42) = **51 Casos de Prueba**

---

### **MATRIZ ORIGINAL (9 CP) — ESTADO ACTUAL**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|
| CP-HU001-001 | Unitaria (AAA) | ProductoService::obtenerRutaImagen | Given: $nombre = 'desinfectante_casa.png' | When: Se invoca ProductoService::obtenerRutaImagen()<br>Then: Retorna la URL con asset('images/productos/desinfectante_casa.png') |
| CP-HU001-002 | Unitaria (AAA) | ProductoService::filtrarPorCategoria | Given: $categoria = 'Productos para la cocina' | When: Se ejecuta la consulta Eloquent en ProductoService<br>Then: Retorna colección de modelos Product pertenecientes solo a cocina |
| CP-HU001-003 | Unitaria (AAA) | AgregarAlCarritoLocal (JS) | Given: ProductoID = 1, Cantidad = 1 | When: Evento click en botón '@btn-agregar-1'<br>Then: Se actualiza la clave 'ccolcas_cart' en localStorage |
| CP-HU001-004 | Integración | HomeController@index ↔ MySQL | Given: Entorno con migraciones ejecutadas en MySQL XAMPP | When: Petición GET / en routes/web.php<br>Then: Responde HTTP 200 OK y asigna la variable $productos a la vista Blade 'home' |
| CP-HU001-005 | Sistema (Dusk) | Navegación y Categorías UI | Given: Usuario accede a / en navegador real (Chrome) | When: Hace clic en selector '@btn-categorias'<br>Then: $browser->waitForText('Productos para la cocina')->assertSee('Productos para el baño') |
| CP-HU001-006 | Regresión | Suite Home & Catálogo (PHPUnit) | Given: Base de datos de pruebas en MySQL XAMPP | When: Ejecución de 'php artisan test --filter Home'<br>Then: 100% de tests de controladores y servicios aprobados |
| CP-HU001-007 | Rendimiento | Carga HomeController@index | Given: Peticiones concurrentes simultáneas hacia MySQL XAMPP | When: GET /<br>Then: Tiempo de respuesta del servidor (TTFB) < 200ms |
| CP-HU001-008 | Seguridad | Sanitización Blade ({{ $var }}) | Given: Script XSS en nombre de producto (<script>alert('xss')</script>) | When: Renderizado en Blade<br>Then: Laravel escapa caracteres HTML evitando ejecución del script |
| CP-HU001-009 | Aceptación | Validación final Propietario | Given: Despliegue en Staging conectado a MySQL XAMPP | When: Propietario navega en la plataforma<br>Then: Conformidad del cliente con estética estilo AliExpress, colores (#800020 y #D4A017) y flujo |

---

### **TESTS UNITARIOS ADICIONALES - ProductoService (11 CP)**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|
| CP-HU001-010 | Unitaria (AAA) | ProductoService::filtrarPorCategoria (categoría inválida) | Given: $categoria = 'Electrónica' (no pertenece a las 4 oficiales), productos registrados en las 4 categorías oficiales | When: Se invoca ProductoService::filtrarPorCategoria('Electrónica', 10)<br>Then: Retorna colección paginada con TODOS los productos activos (fallback sin error) |
| CP-HU001-011 | Unitaria (AAA) | ProductoService::buscar | Given: Término 'desinfectante', 3 productos en BD: 2 con 'desinfectante' en nombre/descripción, 1 sin coincidencia | When: Se invoca ProductoService::buscar('desinfectante', 10)<br>Then: Retorna colección paginada con 2 items que contienen el término en nombre **O** descripción |
| CP-HU001-012 | Unitaria (AAA) | ProductoService::buscarEnCategoria | Given: Término 'desinfectante', categoría 'Productos para la cocina', 2 productos: 1 cocina+desinfectante, 1 casa+desinfectante | When: Se invoca ProductoService::buscarEnCategoria('desinfectante', 'Productos para la cocina', 10)<br>Then: Retorna colección paginada con 1 item: categoría cocina **Y** término en nombre/descripción |
| CP-HU001-013 | Unitaria (AAA) | ProductoService::obtenerDestacados | Given: 3 productos en BD: 2 con destacado=true, 1 con destacado=false, todos activo=true | When: Se invoca ProductoService::obtenerDestacados(8)<br>Then: Retorna colección simple (no paginada) con 2 items, todos destacado === true, orden relevancia |
| CP-HU001-014 | Unitaria (AAA) | ProductoService::obtenerConteoPorCategoria | Given: 3 productos 'casa', 2 'cocina', 1 'baño', 0 'suelo' (todos activos) | When: Se invoca ProductoService::obtenerConteoPorCategoria()<br>Then: Retorna array asociativo: ['Productos para la casa'=>3, 'Productos para la cocina'=>2, 'Productos para el baño'=>1, 'Productos para la limpieza del suelo'=>0] con cache 5 min |
| CP-HU001-015 | Unitaria (AAA) | ProductoService::obtenerCategoriasOficiales | Given: (Método estático sin parámetros) | When: Se invoca ProductoService::obtenerCategoriasOficiales()<br>Then: Retorna array indexado con exactamente 4 strings: 'Productos para la casa', 'Productos para la cocina', 'Productos para el baño', 'Productos para la limpieza del suelo' |
| CP-HU001-016 | Unitaria (AAA) | ProductoService::formatearPrecio | Given: $precio = 1250.50 | When: Se invoca ProductoService::formatearPrecio(1250.50)<br>Then: Retorna string 'S/ 1.250,50' (formato peruano: separador miles ., decimal ,, símbolo S/ ) |
| CP-HU001-017 | Unitaria (AAA) | ProductoService::obtenerImagenConFallback | Given: $nombreImagen = 'no_existe.png' (archivo inexistente en public/images/productos/) | When: Se invoca ProductoService::obtenerImagenConFallback('no_existe.png')<br>Then: Retorna URL con placeholder.png vía asset('images/productos/placeholder.png') |
| CP-HU001-018 | Unitaria (AAA) | ProductoService::obtenerEstadisticas | Given: 5 activos normales, 3 destacados, 2 con precio_oferta, 4 inactivos | When: Se invoca ProductoService::obtenerEstadisticas()<br>Then: Retorna array: ['total_productos'=>10, 'total_con_stock'=>10, 'total_destacados'=>3, 'total_en_oferta'=>2, 'por_categoria'=>[...]] (solo activos) |
| CP-HU001-019 | Unitaria (AAA) | ProductoService::obtenerRutaImagen (con asset) | Given: $nombreImagen = 'desinfectante_casa.png' | When: Se invoca ProductoService::obtenerRutaImagen('desinfectante_casa.png')<br>Then: Retorna URL absoluta que contiene '/images/productos/desinfectante_casa.png' y empieza con 'http' |
| CP-HU001-020 | Unitaria (AAA) | ProductoService::obtenerPorId | Given: $id = 999 (no existe) O producto con activo=false | When: Se invoca ProductoService::obtenerPorId(999)<br>Then: Retorna null |

---

### **TESTS UNITARIOS ADICIONALES - Product Model (11 CP)**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|
| CP-HU001-021 | Unitaria (AAA) | Product::precio_venta (accessor con oferta) | Given: Producto con precio=100.00, precio_oferta=80.00, activo=true | When: Se accede a $producto->precio_venta<br>Then: Retorna 80.00 (precio_oferta) |
| CP-HU001-022 | Unitaria (AAA) | Product::precio_venta (accessor sin oferta) | Given: Producto con precio=100.00, precio_oferta=null, activo=true | When: Se accede a $producto->precio_venta<br>Then: Retorna 100.00 (precio normal) |
| CP-HU001-023 | Unitaria (AAA) | Product::tiene_oferta (accessor true) | Given: Producto con precio=100.00, precio_oferta=75.00, activo=true | When: Se accede a $producto->tiene_oferta<br>Then: Retorna true (precio_oferta < precio) |
| CP-HU001-024 | Unitaria (AAA) | Product::tiene_oferta (accessor false) | Given: Producto con precio=100.00, precio_oferta=null, activo=true | When: Se accede a $producto->tiene_oferta<br>Then: Retorna false (oferta nula) |
| CP-HU001-025 | Unitaria (AAA) | Product::porcentaje_descuento (accessor) | Given: Producto con precio=100.00, precio_oferta=75.00, activo=true | When: Se accede a $producto->porcentaje_descuento<br>Then: Retorna 25 (redondeado: (100-75)/100*100) |
| CP-HU001-026 | Unitaria (AAA) | Product::porcentaje_descuento (accessor 0%) | Given: Producto con precio=100.00, precio_oferta=null, activo=true | When: Se accede a $producto->porcentaje_descuento<br>Then: Retorna 0 (sin oferta) |
| CP-HU001-027 | Unitaria (AAA) | Product::imagen_url (accessor) | Given: Producto con imagen='producto_test.png', activo=true | When: Se accede a $producto->imagen_url<br>Then: Retorna URL que contiene '/images/productos/producto_test.png' y empieza con 'http' (usa asset()) |
| CP-HU001-028 | Unitaria (AAA) | Product::scopeCategoria | Given: 3 productos en BD: 2 'casa', 1 'cocina' (todos activos). Query: Product::activos()->categoria('Productos para la casa')->get() | When: Se ejecuta el scope categoria('Productos para la casa')<br>Then: Retorna colección con 2 items, todos categoria === 'Productos para la casa' |
| CP-HU001-029 | Unitaria (AAA) | Product::scopeActivos | Given: 2 productos: 1 activo=true, 1 activo=false. Query: Product::activos()->get() | When: Se ejecuta el scope activos()<br>Then: Retorna colección con 1 item, activo === true |
| CP-HU001-030 | Unitaria (AAA) | Product::scopeBuscar | Given: 3 productos: 'Desinfectante Multiusos', 'Limpiavidrios', 'Jabón Líquido'. Query: Product::activos()->buscar('desinfectante')->get() | When: Se ejecuta el scope buscar('desinfectante')<br>Then: Retorna colección con 1 item, nombre contiene 'Desinfectante' (case-insensitive, busca en nombre Y descripción) |
| CP-HU001-031 | Unitaria (AAA) | Product::CATEGORIAS_OFICIALES (constante) | Given: Product::CATEGORIAS_OFICIALES | When: Se accede a la constante<br>Then: Retorna array exactamente: ['Productos para la casa', 'Productos para la cocina', 'Productos para el baño', 'Productos para la limpieza del suelo'] |

---

### **TESTS DE INTEGRACIÓN ADICIONALES - HomeController (14 CP)**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|
| CP-HU001-032 | Integración | HomeController@index → vista categorias | Given: Productos en 2 categorías. GET / | When: Se ejecuta HomeController@index<br>Then: Vista recibe $categorias array con 4 items exactos (las 4 oficiales) |
| CP-HU001-033 | Integración | HomeController@index → filtro ?categoria= | Given: 3 productos 'cocina', 2 'casa'. GET /?categoria=Productos+para+la+cocina | When: Petición GET con query param categoria<br>Then: $productos solo items con categoria === 'Productos para la cocina' (3 items) |
| CP-HU001-034 | Integración | HomeController@index → búsqueda ?buscar= | Given: 1 'Desinfectante', 1 'Limpiavidrios'. GET /?buscar=desinfectante | When: Petición GET con query param buscar<br>Then: $productos solo 1 item con 'Desinfectante' en nombre |
| CP-HU001-035 | Integración | HomeController@index → combinación ?buscar=&categoria= | Given: 1 cocina+desinfectante, 1 casa+desinfectante. GET /?buscar=desinfectante&categoria=Productos+para+la+cocina | When: Petición GET con ambos query params<br>Then: $productos 1 item: categoría cocina **Y** término 'desinfectante' |
| CP-HU001-036 | Integración (API) | HomeController@buscar → JSON | Given: 1 'Desinfectante Test'. GET /api/buscar?q=desinfectante | When: Petición GET /api/buscar?q=desinfectante<br>Then: JSON: {'productos':[{'id','nombre','precio','categoria','imagen'}], 'total':1} |
| CP-HU001-037 | Integración (API) | HomeController@categoria → JSON | Given: 2 cocina, 1 casa. GET /api/categoria/Productos+para+la+cocina | When: Petición GET /api/categoria/{categoria}<br>Then: JSON: {'productos':[...], 'total':2, 'categoria':'Productos para la cocina'} |
| CP-HU001-038 | Integración | HomeController@index → paginación | Given: 15 productos activos. GET / | When: Petición GET /<br>Then: $productos es LengthAwarePaginator, perPage()=12, total()=15, 2 páginas |
| CP-HU001-039 | Integración | HomeController@index → productos inactivos | Given: 1 activo, 1 inactivo. GET / | When: Petición GET /<br>Then: $productos solo 1 item (el activo) |
| CP-HU001-040 | Integración | HomeController@index → destacados sin filtros | Given: 2 destacados, 1 normal. GET / (sin query params) | When: Petición GET / sin filtros<br>Then: Vista recibe $destacados colección con 2 items (máx 4, destacado=true) |
| CP-HU001-041 | Integración | HomeController@index → conteoCategorias | Given: 3 'casa', 1 'cocina'. GET / | When: Petición GET /<br>Then: Vista recibe $conteoCategorias['Productos para la casa']=3, ['Productos para la cocina']=1 |
| CP-HU001-042 | Integración | HomeController@index → vista correcta | Given: GET / | When: Petición GET /<br>Then: assertViewIs('home') |
| CP-HU001-043 | Integración | HomeController@index → variables obligatorias | Given: GET / | When: Petición GET /<br>Then: Vista tiene: productos, categorias, conteoCategorias, destacados, categoriaSeleccionada, terminoBusqueda |
| CP-HU001-044 | Integración | HomeController@index → categoría inválida | Given: Categoría 'Electrónica' (no oficial). GET /?categoria=Electrónica | When: Petición GET con categoría no oficial<br>Then: Comportamiento fallback: muestra TODOS los productos activos (sin error 500) |
| CP-HU001-045 | Integración | HomeController@index → búsqueda sin resultados | Given: 0 productos coinciden. GET /?buscar=inexistentexyz | When: Petición GET con término sin coincidencias<br>Then: $productos->total()=0, vista renderiza componente empty-state--search |

---

### **TESTS DE SISTEMA ADICIONALES - Dusk Browser (6 CP)**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|
| CP-HU001-046 | Sistema (Dusk) | Filtrar categoría desde dropdown | Given: 2 productos 'cocina', 1 'casa'. Visit /, click @btn-categorias, click link 'Productos para la cocina' | When: Usuario selecciona categoría en dropdown<br>Then: URL /?categoria=Productos+para+la+cocina, ve 'Producto Cocina', NO ve 'Producto Casa' |
| CP-HU001-047 | Sistema (Dusk) | Búsqueda tiempo real (AJAX frontend) | Given: 1 'Desinfectante Multiusos', 1 'Limpiavidrios Cristal'. Visit /, type 'desinfectante' en #search-input, pause 500ms | When: Usuario escribe en buscador<br>Then: Ve 'Desinfectante Multiusos', NO ve 'Limpiavidrios Cristal' (filtrado cliente sin recarga) |
| CP-HU001-048 | Sistema (Dusk) | Agregar carrito → localStorage + toast | Given: ProductoID=1, nombre='Producto Test', precio=100, stock=10. Visit /, click @btn-agregar-1, pause 500ms | When: Click en botón agregar<br>Then: localStorage.getItem('ccolcas_cart') no null, contiene producto, toast muestra 'Producto Test' |
| CP-HU001-049 | Sistema (Dusk) | Vista Grid/Lista persistida localStorage | Given: 3 productos. Visit /, click [data-view="list"], pause 300ms, refresh | When: Usuario cambia vista y recarga<br>Then: #products-grid tiene clase list-view antes Y después de refresh |
| CP-HU001-050 | Sistema (Dusk) | Empty state categoría sin productos | Given: Solo 1 producto en 'casa'. Visit /?categoria=Productos+para+el+baño | When: Accede a categoría sin productos<br>Then: Ve texto 'Categoría sin productos', 'Productos para el baño', botón 'Ver otras categorías' |
| CP-HU001-051 | Sistema (Dusk) | Menú móvil responsive | Given: 2 productos. Resize 375x667, visit /, click .mobile-menu-toggle | When: Usuario abre menú en móvil<br>Then: #mobile-menu visible, ve 'Productos para la casa', 'Productos para la cocina' |

---

### **RESUMEN CONSOLIDADO: 51 CASOS DE PRUEBA**

| Rango | Cantidad | Descripción |
|-------|----------|-------------|
| CP-HU001-001 a 009 | 9 | **Matriz Original** (5 ✅, 1 ⚠️ solo Dusk, 1 🔄 pendiente CI, 2 ⏸ fase posterior) |
| CP-HU001-010 a 020 | 11 | **Unitarios ProductoService** ⭐ (100% implementados) |
| CP-HU001-021 a 031 | 11 | **Unitarios Product Model** ⭐ (100% implementados) |
| CP-HU001-032 a 045 | 14 | **Integración HomeController** ⭐ (100% implementados) |
| CP-HU001-046 a 051 | 6 | **Sistema Dusk E2E** ⭐ (100% implementados) |
| **TOTAL** | **51** | **94% funcionales cubiertos** |

---

**Formato idéntico a la matriz original | Generado desde implementación real CColcas | 2026-11-23**
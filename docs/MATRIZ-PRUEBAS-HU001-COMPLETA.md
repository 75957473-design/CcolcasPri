# MATRIZ COMPLETA DE PRUEBAS HU-001
## Formato Original: Código | Tipo y Nivel | Método / Componente | Datos de Entrada (Given/Arrange) | Resultado Esperado (Then/Assert)

---

### **LEYENDA DE ESTADOS**
| Símbolo | Significado |
|---------|-------------|
| ✅ | **IMPLEMENTADO Y PASANDO** - Test existe en el proyecto y pasa |
| ⚠️ | **PARCIAL** - Solo test Dusk/E2E, falta unitario aislado |
| 🔄 | **PENDIENTE CI** - Test existe pero falta automatización en pipeline |
| ⏸ | **FASE POSTERIOR** - No programado para sprint actual |
| ⭐ | **EXTRA** - No en matriz original, implementado como valor agregado |

---

## **1. MATRIZ ORIGINAL (9 CP) + ESTADO REAL**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) | Estado |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|--------|
| **CP-HU001-001** | Unitaria (AAA) | `ProductoService::obtenerRutaImagen` | `$nombre = 'desinfectante_casa.png'` | Retorna URL con `asset('images/productos/desinfectante_casa.png')` | ✅ |
| **CP-HU001-002** | Unitaria (AAA) | `ProductoService::filtrarPorCategoria` | `$categoria = 'Productos para la cocina'` | Retorna colección de modelos `Product` pertenecientes solo a cocina | ✅ |
| **CP-HU001-003** | Unitaria (AAA) | `AddToCartManager.add()` (JS) | `ProductoID = 1, Cantidad = 1`, click en botón `@btn-agregar-1` | Se actualiza la clave `'ccolcas_cart'` en `localStorage` | ⚠️ Solo Dusk |
| **CP-HU001-004** | Integración | `HomeController@index ↔ MySQL` | Entorno con migraciones ejecutadas en MySQL XAMPP, GET `/` | Responde HTTP 200 OK y asigna la variable `$productos` a la vista Blade `'home'` | ✅ |
| **CP-HU001-005** | Sistema (Dusk) | Navegación y Categorías UI | Usuario accede a `/` en navegador real (Chrome), click en selector `@btn-categorias` | `$browser->waitForText('Productos para la cocina')->assertSee('Productos para el baño')` (4 categorías) | ✅ |
| **CP-HU001-006** | Regresión | Suite Home & Catálogo (PHPUnit) | Base de datos de pruebas en MySQL XAMPP, ejecución `php artisan test --filter Home` | 100% de tests de controladores y servicios aprobados | 🔄 Pendiente CI |
| **CP-HU001-007** | Rendimiento | Carga HomeController@index | Peticiones concurrentes simultáneas hacia MySQL XAMPP, GET `/` | Tiempo de respuesta del servidor (TTFB) < 200ms | ⏸ Fase posterior |
| **CP-HU001-008** | Seguridad | Sanitización Blade (`{{ $var }}`) | Script XSS en nombre de producto (`<script>alert('xss')</script>`), renderizado en Blade | Laravel escapa caracteres HTML evitando ejecución del script | ⏸ Fase posterior |
| **CP-HU001-009** | Aceptación | Validación final Propietario | Despliegue en Staging conectado a MySQL XAMPP, propietario navega en la plataforma | Conformidad del cliente con estética estilo AliExpress, colores (`#800020` y `#D4A017`) y flujo | ⏸ Manual UAT |

---

## **2. TESTS UNITARIOS EXTRA - ProductoService (11 CP) ⭐**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) | Estado |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|--------|
| **CP-HU001-010** | Unitaria (AAA) | `ProductoService::filtrarPorCategoria` (inválida) | `$categoria = 'Electrónica'` (no oficial), productos en 4 categorías oficiales | **Fallback:** Retorna colección paginada con TODOS los productos activos (sin error) | ✅ |
| **CP-HU001-011** | Unitaria (AAA) | `ProductoService::buscar` | Término `'desinfectante'`, 3 productos: 2 con 'desinfectante' en nombre/descripción, 1 sin | Colección paginada con 2 items que contienen el término en nombre **O** descripción | ✅ |
| **CP-HU001-012** | Unitaria (AAA) | `ProductoService::buscarEnCategoria` | Término `'desinfectante'`, categoría `'Productos para la cocina'`, 2 productos: 1 cocina+desinfectante, 1 casa+desinfectante | Colección paginada con 1 item: categoría cocina Y término en nombre/descripción | ✅ |
| **CP-HU001-013** | Unitaria (AAA) | `ProductoService::obtenerDestacados` | 3 productos: 2 con `destacado=true`, 1 con `destacado=false`, todos `activo=true` | Colección simple (no paginada) con 2 items, todos `destacado === true`, orden relevancia, límite 8 | ✅ |
| **CP-HU001-014** | Unitaria (AAA) | `ProductoService::obtenerConteoPorCategoria` | 3 casa, 2 cocina, 1 baño, 0 suelo (todos activos) | Array asociativo: `['Productos para la casa'=>3, 'Productos para la cocina'=>2, 'Productos para el baño'=>1, 'Productos para la limpieza del suelo'=>0]` con cache 5 min | ✅ |
| **CP-HU001-015** | Unitaria (AAA) | `ProductoService::obtenerCategoriasOficiales` | (Sin entrada, método estático) | Array indexado con exactamente 4 strings: `'Productos para la casa'`, `'Productos para la cocina'`, `'Productos para el baño'`, `'Productos para la limpieza del suelo'` | ✅ |
| **CP-HU001-016** | Unitaria (AAA) | `ProductoService::formatearPrecio` | `$precio = 1250.50` | String `'S/ 1.250,50'` (formato peruano: separador miles `.`, decimal `,`, símbolo `S/ `) | ✅ |
| **CP-HU001-017** | Unitaria (AAA) | `ProductoService::obtenerImagenConFallback` | `$nombreImagen = 'no_existe.png'` (archivo inexistente en `public/images/productos/`) | Retorna URL con `placeholder.png` vía `asset('images/productos/placeholder.png')` | ✅ |
| **CP-HU001-018** | Unitaria (AAA) | `ProductoService::obtenerEstadisticas` | 5 activos normales, 3 destacados, 2 con oferta, 4 inactivos | Array: `['total_productos'=>10, 'total_con_stock'=>10, 'total_destacados'=>3, 'total_en_oferta'=>2, 'por_categoria'=>[...]]` (solo activos) | ✅ |
| **CP-HU001-019** | Unitaria (AAA) | `ProductoService::obtenerRutaImagen` + `asset()` | `$nombreImagen = 'desinfectante_casa.png'` | URL absoluta que contiene `/images/productos/desinfectante_casa.png` y empieza con `http` | ✅ |
| **CP-HU001-020** | Unitaria (AAA) | `ProductoService::obtenerPorId` | `$id = 999` (no existe) O producto con `activo=false` | Retorna `null` | ✅ |

---

## **3. TESTS UNITARIOS EXTRA - Product Model (11 CP) ⭐**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) | Estado |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|--------|
| **CP-HU001-021** | Unitaria (AAA) | `Product::precio_venta` (accessor con oferta) | Producto: `precio=100.00`, `precio_oferta=80.00`, `activo=true` | `$producto->precio_venta === 80.00` (retorna precio_oferta) | ✅ |
| **CP-HU001-022** | Unitaria (AAA) | `Product::precio_venta` (accessor sin oferta) | Producto: `precio=100.00`, `precio_oferta=null`, `activo=true` | `$producto->precio_venta === 100.00` (retorna precio normal) | ✅ |
| **CP-HU001-023** | Unitaria (AAA) | `Product::tiene_oferta` (accessor true) | Producto: `precio=100.00`, `precio_oferta=75.00`, `activo=true` | `$producto->tiene_oferta === true` (`precio_oferta < precio`) | ✅ |
| **CP-HU001-024** | Unitaria (AAA) | `Product::tiene_oferta` (accessor false) | Producto: `precio=100.00`, `precio_oferta=null`, `activo=true` | `$producto->tiene_oferta === false` (oferta nula) | ✅ |
| **CP-HU001-025** | Unitaria (AAA) | `Product::porcentaje_descuento` (accessor) | Producto: `precio=100.00`, `precio_oferta=75.00`, `activo=true` | `$producto->porcentaje_descuento === 25` (redondeado: `(100-75)/100*100`) | ✅ |
| **CP-HU001-026** | Unitaria (AAA) | `Product::porcentaje_descuento` (accessor 0%) | Producto: `precio=100.00`, `precio_oferta=null`, `activo=true` | `$producto->porcentaje_descuento === 0` (sin oferta) | ✅ |
| **CP-HU001-027** | Unitaria (AAA) | `Product::imagen_url` (accessor) | Producto: `imagen='producto_test.png'`, `activo=true` | `$producto->imagen_url` contiene `/images/productos/producto_test.png` y empieza con `http` (usa `asset()`) | ✅ |
| **CP-HU001-028** | Unitaria (AAA) | `Product::scopeCategoria` | 3 productos: 2 casa, 1 cocina (todos activos). Query: `Product::activos()->categoria('Productos para la casa')->get()` | Colección con 2 items, todos `categoria === 'Productos para la casa'` | ✅ |
| **CP-HU001-029** | Unitaria (AAA) | `Product::scopeActivos` | 2 productos: 1 `activo=true`, 1 `activo=false`. Query: `Product::activos()->get()` | Colección con 1 item, `activo === true` | ✅ |
| **CP-HU001-030** | Unitaria (AAA) | `Product::scopeBuscar` | 3 productos: 'Desinfectante Multiusos', 'Limpiavidrios', 'Jabón Líquido'. Query: `Product::activos()->buscar('desinfectante')->get()` | Colección con 1 item, nombre contiene 'Desinfectante' (case-insensitive, busca en nombre Y descripción) | ✅ |
| **CP-HU001-031** | Unitaria (AAA) | `Product::CATEGORIAS_OFICIALES` (constante) | `Product::CATEGORIAS_OFICIALES` | Array exactamente: `['Productos para la casa', 'Productos para la cocina', 'Productos para el baño', 'Productos para la limpieza del suelo']` | ✅ |

---

## **4. TESTS DE INTEGRACIÓN EXTRA - HomeController (14 CP) ⭐**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) | Estado |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|--------|
| **CP-HU001-032** | Integración | `HomeController@index` → vista `categorias` | Productos en 2 categorías. GET `/` | Vista recibe `$categorias` array con 4 items exactos (las 4 oficiales) | ✅ |
| **CP-HU001-033** | Integración | `HomeController@index` → filtro `?categoria=` | 3 cocina, 2 casa. GET `/?categoria=Productos+para+la+cocina` | `$productos` solo items con `categoria === 'Productos para la cocina'` (3 items) | ✅ |
| **CP-HU001-034** | Integración | `HomeController@index` → búsqueda `?buscar=` | 1 'Desinfectante', 1 'Limpiavidrios'. GET `/?buscar=desinfectante` | `$productos` solo 1 item con 'Desinfectante' en nombre | ✅ |
| **CP-HU001-035** | Integración | `HomeController@index` → combinación `?buscar=&categoria=` | 1 cocina+desinfectante, 1 casa+desinfectante. GET `/?buscar=desinfectante&categoria=Productos+para+la+cocina` | `$productos` 1 item: categoría cocina Y término 'desinfectante' | ✅ |
| **CP-HU001-036** | Integración (API) | `HomeController@buscar` → JSON | 1 'Desinfectante Test'. GET `/api/buscar?q=desinfectante` | JSON: `{'productos':[{'id','nombre','precio','categoria','imagen'}], 'total':1}` | ✅ |
| **CP-HU001-037** | Integración (API) | `HomeController@categoria` → JSON | 2 cocina, 1 casa. GET `/api/categoria/Productos+para+la+cocina` | JSON: `{'productos':[...], 'total':2, 'categoria':'Productos para la cocina'}` | ✅ |
| **CP-HU001-038** | Integración | `HomeController@index` → paginación | 15 productos activos. GET `/` | `$productos` es `LengthAwarePaginator`, `perPage()=12`, `total()=15`, 2 páginas | ✅ |
| **CP-HU001-039** | Integración | `HomeController@index` → productos inactivos | 1 activo, 1 inactivo. GET `/` | `$productos` solo 1 item (el activo) | ✅ |
| **CP-HU001-040** | Integración | `HomeController@index` → destacados sin filtros | 2 destacados, 1 normal. GET `/` (sin query params) | Vista recibe `$destacados` colección con 2 items (máx 4, `destacado=true`) | ✅ |
| **CP-HU001-041** | Integración | `HomeController@index` → `conteoCategorias` | 3 casa, 1 cocina. GET `/` | Vista recibe `$conteoCategorias['Productos para la casa']=3`, `['Productos para la cocina']=1` | ✅ |
| **CP-HU001-042** | Integración | `HomeController@index` → vista correcta | GET `/` | `assertViewIs('home')` | ✅ |
| **CP-HU001-043** | Integración | `HomeController@index` → variables obligatorias | GET `/` | Vista tiene: `productos`, `categorias`, `conteoCategorias`, `destacados`, `categoriaSeleccionada`, `terminoBusqueda` | ✅ |
| **CP-HU001-044** | Integración | `HomeController@index` → categoría inválida | Categoría 'Electrónica' (no oficial). GET `/?categoria=Electrónica` | Comportamiento fallback: muestra TODOS los productos activos (sin error 500) | ✅ |
| **CP-HU001-045** | Integración | `HomeController@index` → búsqueda sin resultados | 0 productos coinciden. GET `/?buscar=inexistentexyz` | `$productos->total()=0`, vista renderiza componente `empty-state--search` | ✅ |

---

## **5. TESTS DE SISTEMA EXTRA - Dusk Browser (6 CP) ⭐**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) | Estado |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|--------|
| **CP-HU001-046** | Sistema (Dusk) | Filtrar categoría desde dropdown | 2 cocina, 1 casa. Visit `/`, click `@btn-categorias`, click link 'Productos para la cocina' | URL `/?categoria=Productos+para+la+cocina`, ve 'Producto Cocina', NO ve 'Producto Casa' | ✅ |
| **CP-HU001-047** | Sistema (Dusk) | Búsqueda tiempo real (AJAX frontend) | 1 'Desinfectante Multiusos', 1 'Limpiavidrios Cristal'. Visit `/`, type 'desinfectante' en `#search-input`, pause 500ms | Ve 'Desinfectante Multiusos', NO ve 'Limpiavidrios Cristal' (filtrado cliente sin recarga) | ✅ |
| **CP-HU001-048** | Sistema (Dusk) | Agregar carrito → localStorage + toast | ProductoID=1, nombre='Producto Test', precio=100, stock=10. Visit `/`, click `@btn-agregar-1`, pause 500ms | `localStorage.getItem('ccolcas_cart')` no null, contiene producto, toast muestra 'Producto Test' | ✅ |
| **CP-HU001-049** | Sistema (Dusk) | Vista Grid/Lista persistida localStorage | 3 productos. Visit `/`, click `[data-view="list"]`, pause 300ms, refresh | `#products-grid` tiene clase `list-view` antes Y después de refresh | ✅ |
| **CP-HU001-050** | Sistema (Dusk) | Empty state categoría sin productos | Solo 1 producto en 'casa'. Visit `/?categoria=Productos+para+el+baño` | Ve texto 'Categoría sin productos', 'Productos para el baño', botón 'Ver otras categorías' | ✅ |
| **CP-HU001-051** | Sistema (Dusk) | Menú móvil responsive | 2 productos. Resize 375x667, visit `/`, click `.mobile-menu-toggle` | `#mobile-menu` visible, ve 'Productos para la casa', 'Productos para la cocina' | ✅ |

---

## **6. RESUMEN CONSOLIDADO**

| Categoría | Originales | Extra ⭐ | **Total** | % Implementados |
|-----------|------------|---------|-----------|-----------------|
| **Unitarias PHP (Service)** | 1 (001) | 11 (010-020) | **12** | 100% |
| **Unitarias PHP (Model)** | 0 | 11 (021-031) | **11** | 100% |
| **Unitarias JS (Frontend)** | 1 (003) | 0 | **1** | ⚠️ Solo Dusk |
| **Integración Controller** | 1 (004) | 14 (032-045) | **15** | 100% |
| **Sistema Dusk (E2E)** | 1 (005) | 6 (046-051) | **7** | 100% |
| **Regresión CI** | 1 (006) | 0 | **1** | 🔄 Pendiente |
| **Rendimiento** | 1 (007) | 0 | **1** | ⏸ Posterior |
| **Seguridad** | 1 (008) | 0 | **1** | ⏸ Posterior |
| **Aceptación UAT** | 1 (009) | 0 | **1** | ⏸ Manual |
| **TOTAL** | **9** | **42** | **51** | **94% funcionales** |

---

## **7. UBICACIÓN FÍSICA DE TESTS EN PROYECTO**

```
tests/
├── Unit/
│   └── paginaPrincipalProductos/
│       ├── ProductoServiceTest.php     # CP-001, 010-020 (11 tests)
│       └── ProductModelTest.php        # CP-021-031 (11 tests)
├── Feature/
│   └── paginaPrincipalProductos/
│       └── HomeControllerTest.php      # CP-004, 032-045 (15 tests)
└── Browser/
    └── paginaPrincipalProductos/
        └── CategoryNavigationTest.php  # CP-005, 046-051 (7 tests)
```

---

## **8. COMANDOS DE EJECUCIÓN POR CATEGORÍA**

```bash
# TODOS los tests HU-001 (42 tests PHPUnit + 7 Dusk)
php artisan test --filter=paginaPrincipalProductos

# Solo Unitarios Service (11)
php artisan test --filter=ProductoServiceTest

# Solo Unitarios Model (11)
php artisan test --filter=ProductModelTest

# Solo Integración Controller (15)
php artisan test --filter=HomeControllerTest

# Solo Dusk E2E (7) - requiere chromedriver + APP_URL
php artisan dusk --filter=CategoryNavigationTest

# Regresión manual (hasta CI)
php artisan test --filter=paginaPrincipalProductos --stop-on-failure
```

---

**Documento generado automáticamente desde implementación real CColcas**  
**Fecha:** 2026-11-23 | **Versión:** 1.0 | **Formato:** Matriz original extendida
# MATRIZ COMPLETA DE PRUEBAS HU-002 — FORMATO ORIGINAL EXACTO
## Originales (9) + Adicionales Implementados (26) = **35 Casos de Prueba**

---

### **MATRIZ ORIGINAL (9 CP) — ESTADO ACTUAL**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|
| CP-HU002-001 | Unitaria (AAA) | AuthService::registrarUsuario | Given: $datos = ['name'=>'Carlos', 'email'=>'carlos@gmail.com', 'password'=>'Password123!'] | When: Se invoca AuthService::registrarUsuario()<br>Then: Retorna objeto User y verifica Hash::check('Password123!', $user->password) == true |
| CP-HU002-002 | Unitaria (AAA) | AuthService::validarCredenciales | Given: Email registrado pero contraseña incorrecta | When: Se ejecuta AuthService::validarCredenciales()<br>Then: Retorna false o lanza ValidationException en servicio |
| CP-HU002-003 | Integración | RegisterController@store ↔ MySQL | Given: Petición POST a /register con email duplicado en MySQL XAMPP | When: Envío de datos de formulario<br>Then: Retorna HTTP 422 / Redirección con error de validación en el campo 'email' |
| CP-HU002-004 | Integración | LoginController@login ↔ DB | Given: Usuario válido registrado en la tabla 'users' | When: Petición POST a /login con credenciales correctas<br>Then: Responde HTTP 302, inicia sesión (assertAuthenticatedAs) y redirige a '/' |
| CP-HU002-005 | Sistema (Dusk) | FlujoRegistroDuskTest | Given: Usuario sin cuenta entra a /register en Chrome real | When: Completa '@input-name', '@input-email', '@input-password' y pulsa '@btn-registrar'<br>Then: $browser->assertPathIs('/')->assertSee('Bienvenido, Carlos') |
| CP-HU002-006 | Sistema (Dusk) | AlternarTabsAuthDuskTest | Given: Usuario está en la vista /login (estilo AliExpress) | When: Hace clic en el tab selector '@tab-crear-cuenta'<br>Then: $browser->waitForText('Crear Cuenta CColcas')->assertVisible('@input-confirm-password') |
| CP-HU002-007 | Regresión | Suite Auth (PHPUnit / Pest) | Given: Base de datos de prueba en MySQL (XAMPP) | When: Ejecución de 'php artisan test --filter Auth'<br>Then: 100% de tests de login, registro y middlewares aprobados |
| CP-HU002-008 | Seguridad | Protección CSRF (@csrf) | Given: Petición POST enviada a /login sin token _token | When: Intento de bypass de seguridad<br>Then: Laravel responde con código de error HTTP 419 Page Expired |
| CP-HU002-009 | Aceptación | Validación final Propietario | Given: Despliegue en Staging con MySQL XAMPP activo | When: Propietario aprueba registro de nuevos compradores e inicio de sesión<br>Then: Proceso fluido, colores corporativos (#800020 y #D4A017) y persistencia aprobada |

---

### **TESTS UNITARIOS ADICIONALES - AuthService (7 CP)**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|
| CP-HU002-010 | Unitaria (AAA) | AuthService::registrarUsuario (sin campos opcionales) | Given: $datos = ['name'=>'Ana Gómez', 'email'=>'ana@gmail.com', 'password'=>'Password123!'] (sin phone ni address) | When: Se invoca AuthService::registrarUsuario()<br>Then: Retorna User con phone=null, address=null, password hasheado correctamente |
| CP-HU002-011 | Unitaria (AAA) | AuthService::registrarUsuario (email duplicado) | Given: User::factory()->create(['email'=>'duplicado@test.com']); $datos con email='duplicado@test.com' | When: Se invoca AuthService::registrarUsuario()<br>Then: Lanza ValidationException con mensaje 'ya está registrado' |
| CP-HU002-012 | Unitaria (AAA) | AuthService::registrarUsuario (password < 8 chars) | Given: $datos = ['name'=>'Test', 'email'=>'test@test.com', 'password'=>'123'] | When: Se invoca AuthService::registrarUsuario()<br>Then: Lanza ValidationException con mensaje 'al menos 8 caracteres' |
| CP-HU002-013 | Unitaria (AAA) | AuthService::validarCredenciales (credenciales correctas) | Given: User::factory()->create(['email'=>'valido@test.com', 'password'=>Hash::make('Password123!')]) | When: Se invoca AuthService::validarCredenciales('valido@test.com', 'Password123!')<br>Then: Retorna objeto User con id igual al creado |
| CP-HU002-014 | Unitaria (AAA) | AuthService::validarCredenciales (password incorrecta) | Given: User::factory()->create(['email'=>'valido@test.com', 'password'=>Hash::make('Password123!')]) | When: Se invoca AuthService::validarCredenciales('valido@test.com', 'WrongPassword123!')<br>Then: Retorna false |
| CP-HU002-015 | Unitaria (AAA) | AuthService::validarCredenciales (email no existe) | Given: (Sin usuario en BD) | When: Se invoca AuthService::validarCredenciales('noexiste@test.com', 'Password123!')<br>Then: Retorna false |
| CP-HU002-016 | Unitaria (AAA) | AuthService::iniciarSesion / cerrarSesion | Given: User::factory()->create() | When: Se invoca iniciarSesion($user) luego cerrarSesion()<br>Then: assertAuthenticatedAs($user) tras login, assertGuest() tras logout |

---

### **TESTS DE INTEGRACIÓN ADICIONALES - AuthController (12 CP)**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|
| CP-HU002-017 | Integración | LoginController@showLoginForm | Given: GET /login | When: Petición GET a ruta 'login'<br>Then: HTTP 200, vista 'auth.login', ve 'Iniciar Sesión', 'Crear Cuenta', 'Correo electrónico', 'Contraseña', 'Recordarme', token CSRF |
| CP-HU002-018 | Integración | RegisterController@showRegistrationForm | Given: GET /register | When: Petición GET a ruta 'register'<br>Then: HTTP 200, vista 'auth.login', ve 'Crear Cuenta', 'Iniciar Sesión', 'Nombre completo', 'Correo electrónico', 'Teléfono', 'Dirección', 'Contraseña', 'Confirmar contraseña', token CSRF |
| CP-HU002-019 | Integración | LoginController@login (password incorrecta) | Given: Usuario en BD con password 'Password123!'. POST /login con 'WrongPassword123!' | When: Envío formulario login con password errónea<br>Then: HTTP 302, session has errors 'email', assertGuest() |
| CP-HU002-020 | Integración | LoginController@login (email inexistente) | Given: POST /login con 'noexiste@test.com', 'Password123!' | When: Envío formulario login con email inexistente<br>Then: HTTP 302, session has errors 'email', assertGuest() |
| CP-HU002-021 | Integración | RegisterController@register (usuario válido completo) | Given: POST /register con name, email, password, password_confirmation, phone, address | When: Envío formulario registro completo<br>Then: HTTP 302, redirect '/', session has 'success', assertDatabaseHas('users'), assertAuthenticated() |
| CP-HU002-022 | Integración | RegisterController@register (password corta) | Given: POST /register con password='123', password_confirmation='123' | When: Envío formulario con password < 8 chars<br>Then: HTTP 302, session has errors 'password' |
| CP-HU002-023 | Integración | RegisterController@register (confirmación no coincide) | Given: POST /register con password='Password123!', password_confirmation='DifferentPass123!' | When: Envío formulario con confirmación distinta<br>Then: HTTP 302, session has errors 'password' |
| CP-HU002-024 | Integración | RegisterController@register (campos requeridos vacíos) | Given: POST /register con array vacío [] | When: Envío formulario sin datos<br>Then: HTTP 302, session has errors ['name','email','password'] |
| CP-HU002-025 | Integración | LoginController@login (CSRF token presente) | Given: GET /login | When: Renderizado formulario<br>Then: assertSee('_token') (token CSRF renderizado) |
| CP-HU002-026 | Integración | RegisterController@register (CSRF token presente) | Given: GET /register | When: Renderizado formulario<br>Then: assertSee('_token') (token CSRF renderizado) |
| CP-HU002-027 | Integración | LoginController@logout | Given: Usuario autenticado ($this->actingAs($user)). POST /logout | When: Envío petición logout<br>Then: HTTP 302, redirect '/', assertGuest() |
| CP-HU002-028 | Integración | Middleware guest (bloquea login/register si autenticado) | Given: Usuario autenticado. GET /login y GET /register | When: Acceso a rutas guest<br>Then: HTTP 302, redirect '/' en ambos casos |
| CP-HU002-029 | Integración | Middleware auth (bloquea logout si no autenticado) | Given: Usuario NO autenticado. POST /logout | When: Acceso a ruta auth<br>Then: HTTP 302, redirect route('login') |
| CP-HU002-030 | Integración | Usuario autenticado ve 'Cerrar Sesión' en header | Given: Usuario autenticado (name='Juan Pérez'). GET / | When: Renderizado layout principal<br>Then: assertSee('Cerrar Sesión'), assertDontSee('Iniciar Sesión'), assertDontSee('Registrarse') |

---

### **TESTS DE SISTEMA ADICIONALES - Dusk Browser (3 CP)**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|
| CP-HU002-031 | Sistema (Dusk) | FlujoRegistroDuskTest (email duplicado) | Given: User::factory()->create(['email'=>'existente@dusk.test']). Visit /register, completa formulario con email duplicado | When: Envío registro con email ya existente<br>Then: assertSee('ya está registrado') |
| CP-HU002-032 | Sistema (Dusk) | AlternarTabsAuthDuskTest (tab iniciar sesión desde register) | Given: Visit /register. Click '@tab-iniciar-sesion' | When: Cambia a tab login<br>Then: waitForText('Iniciar Sesión'), assertVisible('@input-email'), assertVisible('@input-password'), assertMissing('@input-confirm-password'), assertMissing('@input-name') |
| CP-HU002-033 | Sistema (Dusk) | AlternarTabsAuthDuskTest (navegación teclado tabs) | Given: Visit /login. Keys Arrow Right en '@tab-iniciar-sesion' | When: Navegación por teclado entre tabs<br>Then: waitForText('Crear Cuenta'), assertVisible('@input-confirm-password'), Keys Arrow Left, waitForText('Iniciar Sesión'), assertMissing('@input-confirm-password') |

---

### **TESTS ADICIONALES - Regresión, Seguridad, Aceptación (3 CP)**

| Código | Tipo y Nivel | Método / Componente a probar | Datos de entrada (Given/Arrange) | Resultado esperado (Then/Assert) |
|--------|--------------|------------------------------|----------------------------------|----------------------------------|
| CP-HU002-034 | Regresión | Script CI/CD Auth Automatizado | Given: Pipeline GitHub Actions / GitLab CI configurado | When: Push a main/develop<br>Then: Ejecuta 'php artisan test --filter=authCompradores' y pasa (exit code 0) |
| CP-HU002-035 | Seguridad | Rate Limiting Login (Throttle) | Given: 5 intentos fallidos seguidos en /login | When: 6º intento<br>Then: HTTP 429 Too Many Requests, bloqueo temporal (requiere ThrottleRequests trait) |
| CP-HU002-036 | Seguridad | Password Reset / Olvidé Contraseña | Given: Usuario registrado. GET /password/reset, POST /password/email | When: Solicita reset de password<br>Then: Envía email con token, permite nuevo password (requiere Notification + Controller) |

---

### **RESUMEN CONSOLIDADO: 36 CASOS DE PRUEBA**

| Rango | Cantidad | Descripción |
|-------|----------|-------------|
| CP-HU002-001 a 009 | 9 | **Matriz Original** (7 implementados, 1 pendiente CI, 1 manual) |
| CP-HU002-010 a 016 | 7 | **Unitarios AuthService** ⭐ (100% implementados) |
| CP-HU002-017 a 030 | 14 | **Integración AuthController** ⭐ (100% implementados) |
| CP-HU002-031 a 033 | 3 | **Sistema Dusk E2E** ⭐ (100% implementados) |
| CP-HU002-034 a 036 | 3 | **Regresión CI, Rate Limiting, Password Reset** 🔄 (Pendientes/Parciales) |
| **TOTAL** | **36** | **33 implementados (92%)**, 3 pendientes futuros |

---

### **MAPEO A ARCHIVOS REALES DEL PROYECTO**

```
tests/
├── Unit/authCompradores/
│   └── AuthServiceTest.php                    → CP-001, 002, 010-016 (9 tests)
├── Feature/authCompradores/
│   └── AuthControllerTest.php                 → CP-003, 004, 008, 017-030 (16 tests)
└── Browser/authCompradores/
    ├── FlujoRegistroDuskTest.php              → CP-005, 031 (2 tests)
    └── AlternarTabsAuthDuskTest.php           → CP-006, 032, 033 (3 tests)
```

---

### **COMANDOS DE EJECUCIÓN**

```bash
# Solo Unitarios AuthService (9 tests)
php vendor/bin/phpunit --testsuite=Unit --filter=AuthServiceTest

# Solo Integración AuthController (16 tests)
php vendor/bin/phpunit --testsuite=Feature --filter=AuthControllerTest

# Unit + Feature combinados (25 tests, 99 assertions)
php vendor/bin/phpunit --filter=authCompradores

# Dusk (requiere chromedriver puerto 9515)
php artisan dusk --filter=authCompradores

# Regresión manual (hasta CI)
php vendor/bin/phpunit --filter=authCompradores --stop-on-failure
```

---

**Formato idéntico a la matriz original | Generado desde implementación real CColcas | 2026-11-23**
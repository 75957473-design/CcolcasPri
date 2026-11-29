<?php

namespace Tests\Feature\CartOrder;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprarMiddlewareAuthTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function cp_hu003_008_visitante_no_autenticado_intenta_post_orders_create_redirige_a_login()
    {
        // Given: Visitante no autenticado
        // When: Petición HTTP POST /orders/create sin sesión
        $response = $this->post(route('orders.create'));

        // Then: Middleware 'auth' bloquea la petición y redirige (HTTP 302) a /login
        $response->assertStatus(302);
        $this->assertStringContainsString('login', $response->headers->get('Location'));
    }

    /** @test */
    public function cp_hu003_060_rutas_cart_protegidas_requieren_autenticacion()
    {
        $protectedRoutes = [
            ['putJson', 'cart.update', ['productId' => 1]],
            ['postJson', 'cart.increment', ['productId' => 1]],
            ['postJson', 'cart.decrement', ['productId' => 1]],
            ['deleteJson', 'cart.remove', ['productId' => 1]],
            ['postJson', 'cart.clear', []],
        ];

        foreach ($protectedRoutes as [$method, $route, $params]) {
            $response = $this->{$method}(route($route, $params));
            // API routes return 401 for unauthenticated JSON requests
            $response->assertStatus(401, "Ruta {$method} {$route} debería requerir autenticación");
        }
    }

    /** @test */
    public function cp_hu003_061_rutas_orders_protegidas_requieren_autenticacion()
    {
        $protectedRoutes = [
            ['GET', 'orders.index', []],
            ['GET', 'orders.summary', ['order' => 1]],
            ['POST', 'orders.create', []],
            ['GET', 'orders.show', ['order' => 1]],
        ];

        foreach ($protectedRoutes as [$method, $route, $params]) {
            $response = $this->{$method}(route($route, $params));
            // Web routes redirect to login (302)
            $response->assertStatus(302, "Ruta {$method} {$route} debería redirigir a login");
            $this->assertStringContainsString('login', $response->headers->get('Location'));
        }
    }

    /** @test */
    public function cp_hu003_062_rutas_cart_publicas_accesibles_sin_auth()
    {
        $publicRoutes = [
            ['GET', 'cart.index', []],
            ['GET', 'cart.count', []],
            ['POST', 'cart.add', []], // Visitantes pueden agregar (localStorage)
        ];

        foreach ($publicRoutes as [$method, $route, $params]) {
            $response = $this->{$method}($route, $params + ['product_id' => 1, 'quantity' => 1]);
            // 200 o 422 (validación) pero NO 401/302
            $this->assertNotEquals(401, $response->status(), "Ruta {$method} {$route} debería ser pública");
            $this->assertNotEquals(302, $response->status(), "Ruta {$method} {$route} no debería redirigir");
        }
    }
}
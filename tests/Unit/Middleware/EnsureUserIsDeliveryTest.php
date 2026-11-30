<?php

/**
 * HU-005: Panel Repartidor
 * Pruebas unitarias PURAS del middleware EnsureUserIsDelivery (sin BD, con Mockery)
 */

namespace Tests\Unit\Middleware;

use App\Http\Middleware\EnsureUserIsDelivery;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Mockery;
use Tests\Unit\UnitTestCase;

class EnsureUserIsDeliveryTest extends UnitTestCase
{
    protected EnsureUserIsDelivery $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new EnsureUserIsDelivery();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test
     * CP-HU005-005
     * Permitir acceso a usuario con rol de repartidor (EnsureUserIsDelivery::handle)
     * Unit
     * Given: Se simula una petición de un usuario autenticado con rol 'repartidor'.
     * When: Se evalúa el acceso a través del filtro de seguridad del repartidor.
     * Then: El sistema permite continuar el flujo devolviendo una respuesta exitosa (200).
     */
    public function test_handle_rol_repartidor_pasa_al_siguiente(): void
    {
        // Given: Se simula una petición de un usuario autenticado con rol 'repartidor'.
        $user = new User();
        $user->role = 'repartidor';
        $user->name = 'Delivery';

        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn($user);

        $next = fn($request) => new Response('success', 200);

        // When: Se evalúa el acceso a través del filtro de seguridad del repartidor.
        $result = $this->middleware->handle($mockRequest, $next);

        // Then: El sistema permite continuar el flujo devolviendo una respuesta exitosa (200).
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
    }

    /** @test
     * CP-HU005-006
     * Permitir acceso a usuario con rol de administrador (EnsureUserIsDelivery::handle)
     * Unit
     * Given: Se simula una petición de un usuario autenticado con rol 'admin'.
     * When: Se evalúa el acceso a través del filtro de seguridad del repartidor.
     * Then: El sistema permite continuar el flujo devolviendo una respuesta exitosa (200).
     */
    public function test_handle_rol_admin_tambien_tiene_acceso(): void
    {
        // Given: Se simula una petición de un usuario autenticado con rol 'admin'.
        $user = new User();
        $user->role = 'admin';
        $user->name = 'Admin';

        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn($user);

        $next = fn($request) => new Response('success', 200);

        // When: Se evalúa el acceso a través del filtro de seguridad del repartidor.
        $result = $this->middleware->handle($mockRequest, $next);

        // Then: El sistema permite continuar el flujo devolviendo una respuesta exitosa (200).
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
    }

    /** @test
     * CP-HU005-007
     * Denegar acceso a usuario comprador en panel repartidor (EnsureUserIsDelivery::handle)
     * Unit
     * Given: Se simula una petición de un usuario autenticado con rol 'comprador'.
     * When: Se evalúa el acceso a través del filtro de seguridad del repartidor.
     * Then: El sistema bloquea la petición lanzando un error de acceso prohibido (403) indicando 'Se requiere rol de repartidor'.
     */
    public function test_handle_rol_comprador_lanza_403(): void
    {
        // Given: Se simula una petición de un usuario autenticado con rol 'comprador'.
        $user = new User();
        $user->role = 'comprador';
        $user->name = 'Buyer';

        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn($user);

        $next = fn($request) => new Response('success', 200);

        // When / Then: Se evalúa el acceso a través del filtro de seguridad del repartidor.
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Acceso denegado. Se requiere rol de repartidor.');

        $this->middleware->handle($mockRequest, $next);
    }

    /** @test
     * CP-HU005-008
     * Denegar acceso a usuario no autenticado en panel repartidor (EnsureUserIsDelivery::handle)
     * Unit
     * Given: Se simula una petición sin ningún usuario autenticado en la sesión.
     * When: Se evalúa el acceso a través del filtro de seguridad del repartidor.
     * Then: El sistema bloquea la petición lanzando un error de acceso prohibido (403) indicando 'Se requiere rol de repartidor'.
     */
    public function test_handle_sin_usuario_autenticado_lanza_403(): void
    {
        // Given: Se simula una petición sin ningún usuario autenticado en la sesión.
        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn(null);

        $next = fn($request) => new Response('success', 200);

        // When / Then: Se evalúa el acceso a través del filtro de seguridad del repartidor.
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Acceso denegado. Se requiere rol de repartidor.');

        $this->middleware->handle($mockRequest, $next);
    }
}
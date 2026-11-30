<?php

/**
 * HU-004: Panel Vendedor
 * Pruebas unitarias PURAS del middleware EnsureUserIsSeller (sin BD, con Mockery)
 */

namespace Tests\Unit\Middleware;

use App\Http\Middleware\EnsureUserIsSeller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Mockery;
use Tests\Unit\UnitTestCase;

class EnsureUserIsSellerTest extends UnitTestCase
{
    protected EnsureUserIsSeller $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new EnsureUserIsSeller();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test
     * CP-HU004-005
     * Permitir acceso a usuario con rol de vendedor (EnsureUserIsSeller::handle)
     * Unit
     * Given: Se simula una petición de un usuario autenticado con permisos de vendedor activos.
     * When: Se evalúa el acceso a través del filtro de seguridad del vendedor.
     * Then: El sistema permite continuar el flujo devolviendo una respuesta exitosa (200).
     */
    public function test_handle_usuario_es_vendedor_pasa_al_siguiente(): void
    {
        // Given: Se simula una petición de un usuario autenticado con permisos de vendedor activos.
        $user = new User();
        $user->is_seller = true;
        $user->name = 'Seller';

        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn($user);

        $next = fn($request) => new Response('success', 200);

        // When: Se evalúa el acceso a través del filtro de seguridad del vendedor.
        $result = $this->middleware->handle($mockRequest, $next);

        // Then: El sistema permite continuar el flujo devolviendo una respuesta exitosa (200).
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
    }

    /** @test
     * CP-HU004-006
     * Denegar acceso a usuario sin rol de vendedor (EnsureUserIsSeller::handle)
     * Unit
     * Given: Se simula una petición de un usuario autenticado que no posee permisos de vendedor.
     * When: Se evalúa el acceso a través del filtro de seguridad del vendedor.
     * Then: El sistema bloquea la petición lanzando un error de acceso prohibido (403) indicando 'Se requiere rol de vendedor'.
     */
    public function test_handle_usuario_no_es_vendedor_lanza_403(): void
    {
        // Given: Se simula una petición de un usuario autenticado que no posee permisos de vendedor.
        $user = new User();
        $user->is_seller = false;
        $user->name = 'Buyer';

        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn($user);

        $next = fn($request) => new Response('success', 200);

        // When / Then: Se evalúa el acceso a través del filtro de seguridad del vendedor.
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Acceso denegado. Se requiere rol de vendedor.');

        $this->middleware->handle($mockRequest, $next);
    }

    /** @test
     * CP-HU004-007
     * Denegar acceso a usuario no autenticado en panel vendedor (EnsureUserIsSeller::handle)
     * Unit
     * Given: Se simula una petición sin ningún usuario autenticado en la sesión.
     * When: Se evalúa el acceso a través del filtro de seguridad del vendedor.
     * Then: El sistema bloquea la petición lanzando un error de acceso prohibido (403) indicando 'Se requiere rol de vendedor'.
     */
    public function test_handle_sin_usuario_autenticado_lanza_403(): void
    {
        // Given: Se simula una petición sin ningún usuario autenticado en la sesión.
        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn(null);

        $next = fn($request) => new Response('success', 200);

        // When / Then: Se evalúa el acceso a través del filtro de seguridad del vendedor.
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Acceso denegado. Se requiere rol de vendedor.');

        $this->middleware->handle($mockRequest, $next);
    }
}
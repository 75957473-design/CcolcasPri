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

    /** @test */
    public function test_handle_rol_repartidor_pasa_al_siguiente(): void
    {
        // Given - User real con role = repartidor
        $user = new User();
        $user->role = 'repartidor';
        $user->name = 'Delivery';

        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn($user);

        $next = fn($request) => new Response('success', 200);

        // When
        $result = $this->middleware->handle($mockRequest, $next);

        // Then
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
    }

    /** @test */
    public function test_handle_rol_admin_tambien_tiene_acceso(): void
    {
        // Given - User real con role = admin
        $user = new User();
        $user->role = 'admin';
        $user->name = 'Admin';

        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn($user);

        $next = fn($request) => new Response('success', 200);

        // When
        $result = $this->middleware->handle($mockRequest, $next);

        // Then
        $this->assertInstanceOf(Response::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
    }

    /** @test */
    public function test_handle_rol_comprador_lanza_403(): void
    {
        // Given - User real con role = comprador
        $user = new User();
        $user->role = 'comprador';
        $user->name = 'Buyer';

        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn($user);

        $next = fn($request) => new Response('success', 200);

        // When / Then
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Acceso denegado. Se requiere rol de repartidor.');

        $this->middleware->handle($mockRequest, $next);
    }

    /** @test */
    public function test_handle_sin_usuario_autenticado_lanza_403(): void
    {
        // Given
        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn(null);

        $next = fn($request) => new Response('success', 200);

        // When / Then
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Acceso denegado. Se requiere rol de repartidor.');

        $this->middleware->handle($mockRequest, $next);
    }
}
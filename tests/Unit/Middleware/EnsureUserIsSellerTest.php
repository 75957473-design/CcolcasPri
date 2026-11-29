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

    /** @test */
    public function test_handle_usuario_es_vendedor_pasa_al_siguiente(): void
    {
        // Given - User real con atributo is_seller = true
        $user = new User();
        $user->is_seller = true;
        $user->name = 'Seller';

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
    public function test_handle_usuario_no_es_vendedor_lanza_403(): void
    {
        // Given - User real con is_seller = false
        $user = new User();
        $user->is_seller = false;
        $user->name = 'Buyer';

        $mockRequest = Mockery::mock(Request::class);
        $mockRequest->shouldReceive('user')
            ->zeroOrMoreTimes()
            ->andReturn($user);

        $next = fn($request) => new Response('success', 200);

        // When / Then
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Acceso denegado. Se requiere rol de vendedor.');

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
        $this->expectExceptionMessage('Acceso denegado. Se requiere rol de vendedor.');

        $this->middleware->handle($mockRequest, $next);
    }
}
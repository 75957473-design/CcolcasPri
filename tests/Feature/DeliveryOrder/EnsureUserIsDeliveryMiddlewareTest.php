<?php

namespace Tests\Feature\DeliveryOrder;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnsureUserIsDeliveryMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected User $comprador;
    protected User $vendedor;
    protected User $repartidor;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->comprador = User::factory()->create(['role' => 'comprador', 'is_seller' => false]);
        $this->vendedor = User::factory()->create(['role' => 'vendedor', 'is_seller' => true]);
        $this->repartidor = User::factory()->create(['role' => 'repartidor', 'is_seller' => false]);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_seller' => false]);
    }

    /** @test */
    public function comprador_no_puede_acceder_get_entregas_pendientes(): void
    {
        $response = $this->actingAs($this->comprador)
            ->get(route('repartidor.entregas.pendientes'));

        $response->assertStatus(403);
    }

    /** @test */
    public function comprador_no_puede_acceder_get_entregas_completadas(): void
    {
        $response = $this->actingAs($this->comprador)
            ->get(route('repartidor.entregas.completadas'));

        $response->assertStatus(403);
    }

    /** @test */
    public function comprador_no_puede_confirmar_entrega_patch(): void
    {
        $order = \App\Models\Order::factory()->create([
            'status' => \App\Models\Order::STATUS_ACEPTADO,
        ]);

        $response = $this->actingAs($this->comprador)
            ->patch(route('repartidor.entregas.confirmar', $order));

        $response->assertStatus(403);
    }

    /** @test */
    public function vendedor_no_puede_acceder_rutas_repartidor(): void
    {
        $response = $this->actingAs($this->vendedor)
            ->get(route('repartidor.entregas.pendientes'));

        $response->assertStatus(403);
    }

    /** @test */
    public function repartidor_puede_acceder_get_entregas_pendientes(): void
    {
        $response = $this->actingAs($this->repartidor)
            ->get(route('repartidor.entregas.pendientes'));

        $response->assertStatus(200);
    }

    /** @test */
    public function repartidor_puede_acceder_get_entregas_completadas(): void
    {
        $response = $this->actingAs($this->repartidor)
            ->get(route('repartidor.entregas.completadas'));

        $response->assertStatus(200);
    }

    /** @test */
    public function repartidor_puede_confirmar_entrega(): void
    {
        // Damos un order válido para que no falle por 404 antes del middleware
        $order = \App\Models\Order::factory()->create([
            'status' => \App\Models\Order::STATUS_ACEPTADO,
        ]);

        $response = $this->actingAs($this->repartidor)
            ->patch(route('repartidor.entregas.confirmar', $order));

        // El middleware pasa (200 o 302 o 500 por lógica de negocio, NO 403)
        $this->assertNotEquals(403, $response->status());
    }

    /** @test */
    public function admin_puede_acceder_rutas_repartidor(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('repartidor.entregas.pendientes'));

        $response->assertStatus(200);
    }

    /** @test */
    public function usuario_no_autenticado_redirige_a_login(): void
    {
        $response = $this->get(route('repartidor.entregas.pendientes'));

        $response->assertRedirect(route('login'));
    }
}
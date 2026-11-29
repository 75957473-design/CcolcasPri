<?php

namespace Tests\Feature\SellerOrder;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EnsureUserIsSellerMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function cp_hu004_009_comprador_no_puede_acceder_a_pedidos_pendientes()
    {
        $buyer = User::factory()->create([
            'password' => Hash::make('password'),
            'is_seller' => false,
            'role' => 'comprador',
        ]);

        $response = $this->actingAs($buyer)->get(route('vendedor.pedidos.pendientes'));

        $response->assertStatus(403);
    }

    /** @test */
    public function cp_hu004_010_comprador_no_puede_acceder_a_pedidos_aceptados()
    {
        $buyer = User::factory()->create([
            'password' => Hash::make('password'),
            'is_seller' => false,
            'role' => 'comprador',
        ]);

        $response = $this->actingAs($buyer)->get(route('vendedor.pedidos.aceptados'));

        $response->assertStatus(403);
    }

    /** @test */
    public function cp_hu004_011_comprador_no_puede_aceptar_pedido()
    {
        $buyer = User::factory()->create([
            'password' => Hash::make('password'),
            'is_seller' => false,
            'role' => 'comprador',
        ]);

        $buyer2 = User::factory()->create([
            'password' => Hash::make('password'),
            'address' => 'Av. Test 123',
        ]);

        $order = \App\Models\Order::create([
            'order_code' => 'ORD-TEST-005',
            'user_id' => $buyer2->id,
            'total_amount' => 15.00,
            'status' => \App\Models\Order::STATUS_PENDIENTE_PAGO,
            'shipping_address' => 'Av. Test 123',
        ]);

        $response = $this->actingAs($buyer)
            ->patch(route('vendedor.pedidos.aceptar', $order));

        $response->assertStatus(403);
    }

    /** @test */
    public function cp_hu004_012_vendedor_puede_acceder_a_todas_las_rutas()
    {
        $seller = User::factory()->create([
            'password' => Hash::make('password'),
            'is_seller' => true,
            'role' => 'vendedor',
        ]);

        $response1 = $this->actingAs($seller)->get(route('vendedor.pedidos.pendientes'));
        $response2 = $this->actingAs($seller)->get(route('vendedor.pedidos.aceptados'));

        $response1->assertStatus(200);
        $response2->assertStatus(200);
    }
}
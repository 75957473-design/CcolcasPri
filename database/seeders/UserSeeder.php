<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Usuario de prueba principal (comprador normal)
        User::create([
            'name' => 'Carlos Pérez',
            'email' => 'carlos@gmail.com',
            'phone' => '+51 999 888 777',
            'address' => 'Av. Principal 123, Cusco',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => now(),
            'role' => 'comprador',
            'is_seller' => false,
            'is_delivery' => false,
        ]);

        // Usuario administrador (para futuro panel admin)
        User::create([
            'name' => 'Admin CColcas',
            'email' => 'admin@ccolcas.com',
            'phone' => '+51 987 654 321',
            'address' => 'Av. El Sol 456, Cusco',
            'password' => Hash::make('AdminPass123!'),
            'email_verified_at' => now(),
            'role' => 'admin',
            'is_seller' => false,
            'is_delivery' => false,
        ]);

        // Usuario vendedor (para HU-004)
        User::create([
            'name' => 'María Vendedora',
            'email' => 'vendedora@ccolcas.com',
            'phone' => '+51 911 222 333',
            'address' => 'Jr. Comercio 789, Arequipa',
            'password' => Hash::make('SellerPass123!'),
            'email_verified_at' => now(),
            'role' => 'vendedor',
            'is_seller' => true,
            'is_delivery' => false,
        ]);

        // Usuario repartidor (para HU-005)
        User::create([
            'name' => 'Juan Repartidor',
            'email' => 'repartidor@ccolcas.com',
            'phone' => '+51 944 555 666',
            'address' => 'Av. Transporte 321, Lima',
            'password' => Hash::make('DriverPass123!'),
            'email_verified_at' => now(),
            'role' => 'repartidor',
            'is_seller' => false,
            'is_delivery' => true,
        ]);

        // Usuarios adicionales aleatorios (5 usuarios compradores)
        User::factory()->count(5)->create();

        $this->command->info('✅ Se crearon 9 usuarios de prueba (4 fijos + 5 aleatorios).');
    }
}
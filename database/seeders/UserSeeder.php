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
        // ==========================================
        // USUARIOS CON ROLES ESPECÍFICOS
        // ==========================================

        // ADMIN - Acceso total (panel admin, vendedor, repartidor)
        User::create([
            'name' => 'Admin CColcas',
            'email' => 'admin@ccolcas.com',
            'phone' => '+51 987 654 321',
            'address' => 'Av. El Sol 456, Cusco',
            'password' => Hash::make('AdminPass123!'),
            'email_verified_at' => now(),
            'role' => 'admin',
            'is_seller' => false,
        ]);

        // VENDEDOR - Acceso a /vendedor/*
        User::create([
            'name' => 'Vendedor Principal',
            'email' => 'vendedor@ccolcas.com',
            'phone' => '+51 999 111 222',
            'address' => 'Av. Comercio 789, Cusco',
            'password' => Hash::make('VendedorPass123!'),
            'email_verified_at' => now(),
            'role' => 'vendedor',
            'is_seller' => true,
        ]);

        // REPARTIDOR - Acceso a /repartidor/*
        User::create([
            'name' => 'Repartidor Principal',
            'email' => 'repartidor@ccolcas.com',
            'phone' => '+51 999 333 444',
            'address' => 'Av. Entrega 321, Cusco',
            'password' => Hash::make('RepartidorPass123!'),
            'email_verified_at' => now(),
            'role' => 'repartidor',
            'is_seller' => false,
        ]);

        // ==========================================
        // USUARIOS CLIENTES (compradores)
        // ==========================================

        // Cliente principal (para tests y desarrollo)
        User::create([
            'name' => 'Carlos Pérez',
            'email' => 'carlos@gmail.com',
            'phone' => '+51 999 888 777',
            'address' => 'Av. Principal 123, Cusco',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => now(),
            'role' => 'comprador',
            'is_seller' => false,
        ]);

        // Cliente adicional
        User::create([
            'name' => 'María González',
            'email' => 'maria@gmail.com',
            'phone' => '+51 988 777 666',
            'address' => 'Jr. Los Olivos 456, Cusco',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => now(),
            'role' => 'comprador',
            'is_seller' => false,
        ]);

        // Usuarios adicionales aleatorios (5 usuarios)
        User::factory()->count(5)->create([
            'role' => 'comprador',
            'is_seller' => false,
        ]);

        $this->command->info('✅ Se crearon 10 usuarios de prueba:');
        $this->command->info('   - 1 Admin: admin@ccolcas.com / AdminPass123!');
        $this->command->info('   - 1 Vendedor: vendedor@ccolcas.com / VendedorPass123!');
        $this->command->info('   - 1 Repartidor: repartidor@ccolcas.com / RepartidorPass123!');
        $this->command->info('   - 2 Clientes fijos + 5 aleatorios (password: Password123!)');
    }
}
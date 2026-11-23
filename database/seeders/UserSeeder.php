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
        // Usuario de prueba principal (para tests y desarrollo)
        User::create([
            'name' => 'Carlos Pérez',
            'email' => 'carlos@gmail.com',
            'phone' => '+51 999 888 777',
            'address' => 'Av. Principal 123, Cusco',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => now(),
        ]);

        // Usuario administrador (para futuro panel admin)
        User::create([
            'name' => 'Admin CColcas',
            'email' => 'admin@ccolcas.com',
            'phone' => '+51 987 654 321',
            'address' => 'Av. El Sol 456, Cusco',
            'password' => Hash::make('AdminPass123!'),
            'email_verified_at' => now(),
        ]);

        // Usuarios adicionales aleatorios (5 usuarios)
        User::factory()->count(5)->create();

        $this->command->info('✅ Se crearon 7 usuarios de prueba (2 fijos + 5 aleatorios).');
    }
}
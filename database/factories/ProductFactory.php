<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $categorias = Product::CATEGORIAS_OFICIALES;
        $categoria = $this->faker->randomElement($categorias);

        $nombres = [
            'Productos para la casa' => [
                'Desinfectante Multiusos',
                'Limpiador de Ventanas',
                'Desengrasante Cocina',
                'Limpiador Suelos Madera',
                'Ambientador Hogar',
            ],
            'Productos para la cocina' => [
                'Desinfectante Cocina',
                'Limpiador Campana Extractora',
                'Desengrasante Profesional',
                'Limpiador Acero Inoxidable',
                'Pastillas Lavavajillas',
            ],
            'Productos para el baño' => [
                'Desinfectante Baño',
                'Limpiador Azulejos',
                'Antical Profesional',
                'Limpiador Inodoros',
                'Desincrustante Baño',
            ],
            'Productos para la limpieza del suelo' => [
                'Limpiador Suelos Universal',
                'Fregasuelos Concentrado',
                'Limpiador Parquet',
                'Abrillantador Suelos',
                'Limpiador Exterior',
            ],
        ];

        $nombre = $this->faker->randomElement($nombres[$categoria] ?? ['Producto Genérico']);

        return [
            'nombre' => $nombre . ' ' . $this->faker->unique()->numberBetween(1, 100),
            'descripcion' => $this->faker->sentence(10),
            'precio' => $this->faker->randomFloat(2, 2.99, 29.99),
            'precio_oferta' => $this->faker->optional(0.3)->randomFloat(2, 1.99, 19.99),
            'categoria' => $categoria,
            'imagen' => $this->faker->imageUrl(400, 400, 'product', true),
            'stock' => $this->faker->numberBetween(0, 100),
            'destacado' => $this->faker->boolean(20),
            'activo' => true,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn() => ['activo' => false]);
    }

    public function agotado(): static
    {
        return $this->state(fn() => ['stock' => 0]);
    }

    public function enOferta(): static
    {
        return $this->state(fn() => [
            'precio_oferta' => $this->faker->randomFloat(2, 1.99, 19.99),
        ]);
    }

    public function categoria(string $categoria): static
    {
        return $this->state(fn() => ['categoria' => $categoria]);
    }
}
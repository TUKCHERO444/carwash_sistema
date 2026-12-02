<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Factories\Factory;

class VentaFactory extends Factory
{
    protected $model = Venta::class;

    public function definition(): array
    {
        return [
            'correlativo' => 'V'.fake()->unique()->numerify('#####'),
            'observacion' => fake()->optional()->sentence(),
            'subtotal' => fake()->randomFloat(2, 10, 500),
            'total' => function (array $attributes) {
                return $attributes['subtotal'];
            },
            'user_id' => User::factory(),
            'cliente_id' => Cliente::factory(),
            'caja_id' => null,
        ];
    }
}

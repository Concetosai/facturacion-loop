<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Producto;
use App\Models\ProductoAduana;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductoAduana> */
final class ProductoAduanaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'producto_id' => Producto::factory(),
            'fraccion_arancelaria_code' => '01011001',
            'unidad_aduana_clave' => '01',
            'conversion_factor' => '1.000000',
            'marca' => fake()->company(),
            'modelo' => fake()->bothify('MOD-####'),
            'submodelo' => null,
            'notas' => null,
        ];
    }
}

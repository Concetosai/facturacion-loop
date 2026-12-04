<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Currency>
 */
final class CurrencyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clave' => mb_strtoupper($this->faker->unique()->lexify('???')),
            'descripcion' => $this->faker->words(asText: true),
            'decimals' => 2,
            'porcentaje_variacion' => 500.00,
            'vigencia_inicio' => '2022-01-01',
            'vigencia_fin' => null,
        ];
    }
}

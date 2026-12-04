<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Emisor;
use App\Models\InvoiceSerie;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InvoiceSerie> */
final class InvoiceSerieFactory extends Factory
{
    public function definition(): array
    {
        return [
            'emisor_id' => Emisor::factory(),
            'codigo' => fake()->randomElement(['A', 'B', 'F']).fake()->numberBetween(10, 99),
            'siguiente_folio' => 1,
            'activo' => true,
        ];
    }
}

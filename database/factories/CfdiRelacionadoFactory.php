<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Cfdi;
use App\Models\CfdiRelacionado;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CfdiRelacionado> */
final class CfdiRelacionadoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cfdi_id' => Cfdi::factory(),
            'tipo_relacion_clave' => '01',
            'uuid_relacionado' => fake()->uuid(),
        ];
    }
}

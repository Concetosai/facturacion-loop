<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Cfdi;
use App\Models\CfdiConcepto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CfdiConcepto> */
final class CfdiConceptoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cfdi_id' => Cfdi::factory(),
            'producto_id' => null,
            'clave_prod_serv' => '01010101',
            'clave_unidad' => 'E48',
            'no_identificacion' => null,
            'descripcion' => fake()->sentence(4),
            'cantidad' => '1.000000',
            'valor_unitario' => '100.000000',
            'importe' => '100.00',
            'descuento' => '0.00',
            'objeto_imp_clave' => '02',
            'orden' => 0,
        ];
    }
}

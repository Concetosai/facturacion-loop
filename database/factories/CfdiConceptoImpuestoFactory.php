<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CfdiConcepto;
use App\Models\CfdiConceptoImpuesto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CfdiConceptoImpuesto> */
final class CfdiConceptoImpuestoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cfdi_concepto_id' => CfdiConcepto::factory(),
            'tipo' => 'traslado',
            'impuesto_clave' => '002',
            'tipo_factor' => 'Tasa',
            'base' => '100.000000',
            'tasa_o_cuota' => '0.160000',
            'importe' => '16.00',
        ];
    }
}

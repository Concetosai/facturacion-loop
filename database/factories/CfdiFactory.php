<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CfdiStatus;
use App\Enums\TipoDeComprobanteEnum;
use App\Models\Cfdi;
use App\Models\Emisor;
use App\Models\Receptor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cfdi> */
final class CfdiFactory extends Factory
{
    public function definition(): array
    {
        return [
            'emisor_id' => Emisor::factory(),
            'receptor_id' => Receptor::factory(),
            'csd_id' => null,
            'invoice_serie_id' => null,
            'tipo_comprobante_clave' => TipoDeComprobanteEnum::Ingreso,
            'folio' => null,
            'fecha' => null,
            'forma_pago_clave' => null,
            'metodo_pago_clave' => null,
            'moneda_clave' => 'MXN',
            'tipo_cambio' => null,
            'lugar_expedicion' => '06600',
            'uso_cfdi_clave' => null,
            'subtotal' => '0.00',
            'descuento' => '0.00',
            'total_traslados' => '0.00',
            'total_retenciones' => '0.00',
            'total' => '0.00',
            'status' => CfdiStatus::Draft,
            'xml_pre_stamp' => null,
            'xml_stamped' => null,
            'uuid' => null,
            'no_certificado_sat' => null,
            'fecha_timbrado' => null,
            'sello_sat' => null,
            'rfc_prov_certif' => null,
            'idempotency_hash' => null,
            'error_message' => null,
        ];
    }

    public function stamped(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => CfdiStatus::Stamped,
            'uuid' => fake()->uuid(),
            'fecha' => now(),
            'fecha_timbrado' => now(),
            'folio' => 1,
            'xml_stamped' => '<cfdi:Comprobante/>',
        ]);
    }
}

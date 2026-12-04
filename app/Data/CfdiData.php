<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class CfdiData extends Data
{
    /**
     * @param  'I'|'E'|'P'  $tipo_comprobante
     * @param  numeric-string|null  $tipo_cambio
     * @param  numeric-string  $subtotal
     * @param  numeric-string  $descuento
     * @param  numeric-string  $total_traslados
     * @param  numeric-string  $total_retenciones
     * @param  numeric-string  $total
     * @param  array<int, CfdiConceptoData>  $conceptos
     * @param  array<int, CfdiRelacionadoData>  $cfdi_relacionados
     */
    public function __construct(
        public string $tipo_comprobante,
        public ?string $serie,
        public ?string $folio,
        public ?string $fecha,
        public string $lugar_expedicion,
        public string $forma_pago_clave,
        public string $metodo_pago_clave,
        public string $moneda_clave,
        public ?string $tipo_cambio,
        public string $uso_cfdi_clave,
        public string $emisor_rfc,
        public string $emisor_nombre,
        public string $emisor_regimen_fiscal,
        public string $receptor_rfc,
        public string $receptor_nombre,
        public string $receptor_domicilio_cp,
        public string $receptor_regimen_fiscal,
        public string $receptor_uso_cfdi,
        // TODO(phase-05): replace hardcoded '01' (No aplica) with a real column once
        // export CFDIs (exportacion=02/03) are in scope. Kept hardcoded for MVP.
        public string $exportacion = '01',
        public string $subtotal = '0.00',
        public string $descuento = '0.00',
        public string $total_traslados = '0.00',
        public string $total_retenciones = '0.00',
        public string $total = '0.00',
        public array $conceptos = [],
        public ?string $cfdi_relacionados_tipo = null,
        public array $cfdi_relacionados = [],
        public ?CfdiTimbreData $timbre = null,
    ) {}
}

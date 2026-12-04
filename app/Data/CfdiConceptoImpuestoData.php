<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class CfdiConceptoImpuestoData extends Data
{
    /**
     * @param  'traslado'|'retencion'  $tipo
     * @param  numeric-string  $base
     * @param  numeric-string|null  $tasa_o_cuota
     * @param  numeric-string  $importe
     */
    public function __construct(
        public string $tipo,
        public string $impuesto_clave,
        public string $tipo_factor,
        public string $base,
        public ?string $tasa_o_cuota,
        public string $importe,
    ) {}
}

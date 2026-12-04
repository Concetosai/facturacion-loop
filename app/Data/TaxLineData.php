<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class TaxLineData extends Data
{
    /**
     * @param  numeric-string  $tasa_o_cuota
     */
    public function __construct(
        public string $impuesto,
        public string $tasa_o_cuota,
        public bool $es_retencion = false,
    ) {}
}

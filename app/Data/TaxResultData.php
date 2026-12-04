<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class TaxResultData extends Data
{
    /**
     * @param  numeric-string  $total_traslados
     * @param  numeric-string  $total_retenciones
     */
    public function __construct(
        public string $total_traslados,
        public string $total_retenciones,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class TotalResultData extends Data
{
    public function __construct(
        public string $subtotal,
        public string $total_traslados,
        public string $total_retenciones,
        public string $total,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class ReceptorData extends Data
{
    public function __construct(
        public string $rfc,
        public string $nombre_fiscal,
        public string $domicilio_fiscal_cp,
        public ?string $regimen_fiscal_clave,
        public ?string $uso_cfdi_clave,
    ) {}
}

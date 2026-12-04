<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class EmisorData extends Data
{
    /**
     * @param  array<int, string>  $regimenes
     */
    public function __construct(
        public string $rfc,
        public string $razon_social,
        public string $domicilio_fiscal_cp,
        public ?string $logo_path,
        public array $regimenes,
    ) {}
}

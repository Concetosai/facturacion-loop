<?php

declare(strict_types=1);

namespace App\Data\Pac;

use Spatie\LaravelData\Data;

final class PacStampResult extends Data
{
    public function __construct(
        public string $uuid,
        public string $noCertificadoSat,
        public string $fechaTimbrado,
        public string $selloSat,
        public string $rfcProvCertif,
        public string $xmlTimbrado,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Data\Pac;

use Spatie\LaravelData\Data;

final class PacStatus extends Data
{
    public function __construct(
        public string $uuid,
        public string $estado,
        public string $detalle,
    ) {}
}

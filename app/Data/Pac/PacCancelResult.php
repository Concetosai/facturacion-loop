<?php

declare(strict_types=1);

namespace App\Data\Pac;

use Spatie\LaravelData\Data;

final class PacCancelResult extends Data
{
    public function __construct(
        public string $uuid,
        public string $estatus,
        public string $mensaje,
    ) {}
}

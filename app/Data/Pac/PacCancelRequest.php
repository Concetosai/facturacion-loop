<?php

declare(strict_types=1);

namespace App\Data\Pac;

use Spatie\LaravelData\Data;

final class PacCancelRequest extends Data
{
    public function __construct(
        public string $uuid,
        public string $motivo,
        public ?string $folioSustitucion = null,
    ) {}
}

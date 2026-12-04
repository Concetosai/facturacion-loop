<?php

declare(strict_types=1);

namespace App\Data\Pac;

use Spatie\LaravelData\Data;

final class PacStampRequest extends Data
{
    public function __construct(
        public string $xmlPreSellado,
        public string $idempotencyHash,
        public int $cfdiId,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class CfdiRelacionadoData extends Data
{
    public function __construct(
        public string $tipo_relacion_clave,
        public string $uuid_relacionado,
    ) {}
}

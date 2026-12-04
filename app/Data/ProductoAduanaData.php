<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class ProductoAduanaData extends Data
{
    public function __construct(
        public int $producto_id,
        public string $fraccion_arancelaria_code,
        public string $unidad_aduana_clave,
        public string $conversion_factor,
        public ?string $marca = null,
        public ?string $modelo = null,
        public ?string $submodelo = null,
        public ?string $notas = null,
    ) {}
}

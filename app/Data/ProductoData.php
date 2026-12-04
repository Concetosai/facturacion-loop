<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class ProductoData extends Data
{
    public function __construct(
        public string $clave_prod_serv,
        public string $clave_unidad,
        public string $descripcion,
        public string $precio_unitario,
        public string $objeto_imp_clave,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class CfdiConceptoData extends Data
{
    /**
     * @param  numeric-string  $cantidad
     * @param  numeric-string  $valor_unitario
     * @param  numeric-string  $descuento
     * @param  numeric-string  $importe
     * @param  array<int, CfdiConceptoImpuestoData>  $impuestos
     */
    public function __construct(
        public string $clave_prod_serv,
        public string $clave_unidad,
        public ?string $no_identificacion,
        public string $descripcion,
        public string $cantidad,
        public string $valor_unitario,
        public string $descuento,
        public string $importe,
        public string $objeto_imp_clave,
        public array $impuestos = [],
    ) {}
}

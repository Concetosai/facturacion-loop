<?php

declare(strict_types=1);

namespace App\Enums;

enum TipoDeComprobanteEnum: string
{
    case Ingreso = 'I';
    case Egreso = 'E';
    case Traslado = 'T';
    case Nomina = 'N';
    case Pago = 'P';
}

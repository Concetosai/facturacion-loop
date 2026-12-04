<?php

declare(strict_types=1);

namespace App\Services\Pac\Support;

use App\Models\Cfdi;

final class IdempotencyHash
{
    public function compute(Cfdi $cfdi): string
    {
        $fecha = $cfdi->fecha;
        $parts = [
            $cfdi->emisor?->rfc ?? '',
            $cfdi->receptor?->rfc ?? '',
            (string) ($cfdi->invoice_serie_id ?? ''),
            (string) ($cfdi->folio ?? ''),
            $fecha !== null ? $fecha->format('Y-m-d\TH:i:s') : '',
            (string) $cfdi->total,
            (string) $cfdi->moneda_clave,
            (string) ($cfdi->tipo_comprobante_clave?->value ?? ''),
        ];

        return hash('sha256', implode('|', $parts));
    }
}

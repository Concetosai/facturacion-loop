<?php

declare(strict_types=1);

namespace App\Actions\Calculations;

use App\Data\TaxLineData;
use App\Data\TaxResultData;

final class CalculateTaxesAction
{
    /**
     * @param  numeric-string  $amount
     * @param  array<int, TaxLineData>  $taxes
     */
    public function execute(string $amount, array $taxes): TaxResultData
    {
        if ($taxes === []) {
            return new TaxResultData(
                total_traslados: '0.00',
                total_retenciones: '0.00',
            );
        }

        $totalTraslados = '0.00';
        $totalRetenciones = '0.00';

        foreach ($taxes as $tax) {
            $importe = bcmul($amount, $tax->tasa_o_cuota, 2);

            if ($tax->es_retencion) {
                $totalRetenciones = bcadd($totalRetenciones, $importe, 2);
            } else {
                $totalTraslados = bcadd($totalTraslados, $importe, 2);
            }
        }

        return new TaxResultData(
            total_traslados: $totalTraslados,
            total_retenciones: $totalRetenciones,
        );
    }
}

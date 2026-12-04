<?php

declare(strict_types=1);

namespace App\Actions\Calculations;

use App\Data\TaxLineData;
use App\Data\TotalResultData;

final readonly class CalculateTotalAction
{
    public function __construct(
        private CalculateTaxesAction $calculateTaxesAction,
    ) {}

    /**
     * @param  numeric-string  $amount
     * @param  array<int, TaxLineData>  $taxes
     */
    public function execute(string $amount, array $taxes): TotalResultData
    {
        $taxResult = $this->calculateTaxesAction->execute($amount, $taxes);

        $total = bcadd($amount, $taxResult->total_traslados, 2);
        $total = bcsub($total, $taxResult->total_retenciones, 2);

        return new TotalResultData(
            subtotal: $amount,
            total_traslados: $taxResult->total_traslados,
            total_retenciones: $taxResult->total_retenciones,
            total: $total,
        );
    }
}

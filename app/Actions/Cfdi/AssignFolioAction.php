<?php

declare(strict_types=1);

namespace App\Actions\Cfdi;

use App\Models\InvoiceSerie;
use Illuminate\Support\Facades\DB;

final readonly class AssignFolioAction
{
    public function execute(int $invoiceSerieId): int
    {
        return DB::transaction(function () use ($invoiceSerieId): int {
            /** @var InvoiceSerie $serie */
            $serie = InvoiceSerie::query()
                ->whereKey($invoiceSerieId)
                ->where('activo', true)
                ->lockForUpdate()
                ->firstOrFail();

            $folio = (int) $serie->siguiente_folio;
            $serie->siguiente_folio = $folio + 1;
            $serie->save();

            return $folio;
        });
    }
}

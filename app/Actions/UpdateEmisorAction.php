<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\EmisorData;
use App\Models\Emisor;
use Illuminate\Support\Facades\DB;

final class UpdateEmisorAction
{
    public function __invoke(EmisorData $data): Emisor
    {
        return DB::transaction(function () use ($data): Emisor {
            $emisor = Emisor::query()->firstOrFail();

            $emisor->update([
                'rfc' => $data->rfc,
                'razon_social' => $data->razon_social,
                'domicilio_fiscal_cp' => $data->domicilio_fiscal_cp,
                'logo_path' => $data->logo_path,
            ]);

            $emisor->regimenesFiscales()->sync($data->regimenes);

            return $emisor->refresh();
        });
    }
}

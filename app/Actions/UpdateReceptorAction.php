<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\ReceptorData;
use App\Models\Receptor;

final class UpdateReceptorAction
{
    public function __invoke(Receptor $receptor, ReceptorData $data): Receptor
    {
        $receptor->update([
            'rfc' => $data->rfc,
            'nombre_fiscal' => $data->nombre_fiscal,
            'domicilio_fiscal_cp' => $data->domicilio_fiscal_cp,
            'regimen_fiscal_clave' => $data->regimen_fiscal_clave,
            'uso_cfdi_clave' => $data->uso_cfdi_clave,
        ]);

        return $receptor->refresh();
    }
}

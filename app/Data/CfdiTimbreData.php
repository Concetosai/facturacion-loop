<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class CfdiTimbreData extends Data
{
    public function __construct(
        public string $uuid,
        public string $no_certificado_sat,
        public string $fecha_timbrado,
        public string $sello_sat,
        public string $rfc_prov_certif,
        public string $sello_cfd,
    ) {}
}

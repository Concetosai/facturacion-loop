<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EmisorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'rfc',
    'razon_social',
    'domicilio_fiscal_cp',
    'logo_path',
])]
#[Table(name: 'emisores')]
final class Emisor extends Model
{
    /** @use HasFactory<EmisorFactory> */
    use HasFactory;

    /** @return BelongsToMany<RegimenFiscal, $this> */
    public function regimenesFiscales(): BelongsToMany
    {
        return $this->belongsToMany(
            RegimenFiscal::class,
            'emisor_regimen_fiscal',
            'emisor_id',
            'regimen_fiscal_clave',
            'id',
            'clave',
        );
    }
}

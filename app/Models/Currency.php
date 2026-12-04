<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CurrencyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'clave',
    'descripcion',
    'decimals',
    'porcentaje_variacion',
    'vigencia_inicio',
    'vigencia_fin',
])]
#[Table(key: 'clave', keyType: 'string')]
final class Currency extends Model
{
    /** @use HasFactory<CurrencyFactory> */
    use HasFactory;

    #[Override]
    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decimals' => 'integer',
            'porcentaje_variacion' => 'decimal:2',
            'vigencia_inicio' => 'date',
            'vigencia_fin' => 'date',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TipoDeComprobanteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'clave',
    'descripcion',
    'vigencia_inicio',
    'vigencia_fin',
])]
#[Table(name: 'tipos_comprobante', key: 'clave', keyType: 'string')]
final class TipoDeComprobante extends Model
{
    /** @use HasFactory<TipoDeComprobanteFactory> */
    use HasFactory;

    #[Override]
    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vigencia_inicio' => 'date',
            'vigencia_fin' => 'date',
        ];
    }
}

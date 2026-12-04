<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\RegimenFiscalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'clave',
    'descripcion',
    'aplica_fisica',
    'aplica_moral',
    'vigencia_inicio',
    'vigencia_fin',
])]
#[Table(name: 'regimenes_fiscales', key: 'clave', keyType: 'string')]
final class RegimenFiscal extends Model
{
    /** @use HasFactory<RegimenFiscalFactory> */
    use HasFactory;

    #[Override]
    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aplica_fisica' => 'boolean',
            'aplica_moral' => 'boolean',
            'vigencia_inicio' => 'date',
            'vigencia_fin' => 'date',
        ];
    }
}

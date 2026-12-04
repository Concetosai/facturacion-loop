<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UsoCfdiFactory;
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
#[Table(name: 'usos_cfdi', key: 'clave', keyType: 'string')]
final class UsoCfdi extends Model
{
    /** @use HasFactory<UsoCfdiFactory> */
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

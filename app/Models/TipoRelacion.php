<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TipoRelacionFactory;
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
#[Table(name: 'tipos_relacion', key: 'clave', keyType: 'string')]
final class TipoRelacion extends Model
{
    /** @use HasFactory<TipoRelacionFactory> */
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

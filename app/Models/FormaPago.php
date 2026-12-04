<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\FormaPagoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'clave',
    'descripcion',
    'bancarizado',
    'vigencia_inicio',
    'vigencia_fin',
])]
#[Table(name: 'formas_pago', key: 'clave', keyType: 'string')]
final class FormaPago extends Model
{
    /** @use HasFactory<FormaPagoFactory> */
    use HasFactory;

    #[Override]
    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bancarizado' => 'boolean',
            'vigencia_inicio' => 'date',
            'vigencia_fin' => 'date',
        ];
    }
}

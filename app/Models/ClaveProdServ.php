<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ClaveProdServFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;
use Override;

/**
 * @property string $clave
 * @property string $descripcion
 * @property string|null $incluye_iva
 * @property string|null $incluye_ieps
 * @property string|null $complemento
 * @property Carbon|null $vigencia_inicio
 * @property Carbon|null $vigencia_fin
 * @property bool $estimulo_franja
 * @property string|null $palabras_similares
 */
#[Fillable([
    'clave',
    'descripcion',
    'incluye_iva',
    'incluye_ieps',
    'complemento',
    'vigencia_inicio',
    'vigencia_fin',
    'estimulo_franja',
    'palabras_similares',
])]
#[Table(name: 'claves_prod_serv', key: 'clave', keyType: 'string')]
final class ClaveProdServ extends Model
{
    /** @use HasFactory<ClaveProdServFactory> */
    use HasFactory;

    use Searchable;

    #[Override]
    public $incrementing = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimulo_franja' => 'boolean',
            'vigencia_inicio' => 'date',
            'vigencia_fin' => 'date',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->clave,
            'clave' => $this->clave,
            'descripcion' => $this->descripcion ?? '',
            'palabras_similares' => $this->palabras_similares ?? '',
        ];
    }

    public function getScoutKey(): string
    {
        return $this->clave;
    }

    public function getScoutKeyName(): string
    {
        return 'clave';
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ClaveUnidadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;
use Override;

/**
 * @property string $clave
 * @property string $nombre
 * @property string|null $descripcion
 * @property string|null $nota
 * @property Carbon|null $vigencia_inicio
 * @property Carbon|null $vigencia_fin
 * @property string|null $simbolo
 */
#[Fillable([
    'clave',
    'nombre',
    'descripcion',
    'nota',
    'vigencia_inicio',
    'vigencia_fin',
    'simbolo',
])]
#[Table(name: 'claves_unidad', key: 'clave', keyType: 'string')]
final class ClaveUnidad extends Model
{
    /** @use HasFactory<ClaveUnidadFactory> */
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
            'nombre' => $this->nombre ?? '',
            'descripcion' => $this->descripcion ?? '',
            'simbolo' => $this->simbolo ?? '',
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

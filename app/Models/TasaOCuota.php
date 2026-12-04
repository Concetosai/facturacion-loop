<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TasaOCuotaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $tipo
 * @property string $valor_minimo
 * @property string $valor_maximo
 * @property string $impuesto
 * @property string $factor
 * @property bool $traslado
 * @property bool $retencion
 * @property Carbon|null $vigencia_inicio
 * @property Carbon|null $vigencia_fin
 */
#[Fillable([
    'tipo',
    'valor_minimo',
    'valor_maximo',
    'impuesto',
    'factor',
    'traslado',
    'retencion',
    'vigencia_inicio',
    'vigencia_fin',
])]
#[Table(name: 'tasas_o_cuotas')]
final class TasaOCuota extends Model
{
    /** @use HasFactory<TasaOCuotaFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'traslado' => 'boolean',
            'retencion' => 'boolean',
            'vigencia_inicio' => 'date',
            'vigencia_fin' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Impuesto, $this>
     */
    public function impuesto(): BelongsTo
    {
        return $this->belongsTo(Impuesto::class, 'impuesto', 'clave');
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProductoAduanaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'producto_id',
    'fraccion_arancelaria_code',
    'unidad_aduana_clave',
    'conversion_factor',
    'marca',
    'modelo',
    'submodelo',
    'notas',
])]
#[Table(name: 'producto_aduanas')]
final class ProductoAduana extends Model
{
    /** @use HasFactory<ProductoAduanaFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:6',
        ];
    }

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /** @return BelongsTo<TariffClassification, $this> */
    public function fraccionArancelaria(): BelongsTo
    {
        return $this->belongsTo(TariffClassification::class, 'fraccion_arancelaria_code', 'code');
    }

    /** @return BelongsTo<CustomUnit, $this> */
    public function unidadAduana(): BelongsTo
    {
        return $this->belongsTo(CustomUnit::class, 'unidad_aduana_clave', 'code');
    }
}

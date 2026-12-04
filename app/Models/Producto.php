<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProductoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

#[Fillable([
    'clave_prod_serv',
    'clave_unidad',
    'descripcion',
    'precio_unitario',
    'objeto_imp_clave',
])]
#[Table(name: 'productos')]
final class Producto extends Model
{
    /** @use HasFactory<ProductoFactory> */
    use HasFactory;

    use Searchable;
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio_unitario' => 'decimal:6',
        ];
    }

    /** @return BelongsTo<ClaveProdServ, $this> */
    public function claveProdServ(): BelongsTo
    {
        return $this->belongsTo(ClaveProdServ::class, 'clave_prod_serv', 'clave');
    }

    /** @return BelongsTo<ClaveUnidad, $this> */
    public function claveUnidad(): BelongsTo
    {
        return $this->belongsTo(ClaveUnidad::class, 'clave_unidad', 'clave');
    }

    /** @return BelongsTo<ObjetoImp, $this> */
    public function objetoImp(): BelongsTo
    {
        return $this->belongsTo(ObjetoImp::class, 'objeto_imp_clave', 'clave');
    }

    /** @return HasMany<ProductoImpuesto, $this> */
    public function impuestos(): HasMany
    {
        return $this->hasMany(ProductoImpuesto::class, 'producto_id');
    }

    /** @return HasOne<ProductoAduana, $this> */
    public function productoAduana(): HasOne
    {
        return $this->hasOne(ProductoAduana::class, 'producto_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        /** @var int|string|null $key */
        $key = $this->getKey();

        return [
            'id' => (string) ($key ?? ''),
            'descripcion' => $this->descripcion ?? '',
            'clave_prod_serv' => $this->clave_prod_serv ?? '',
            'clave_prod_serv_descripcion' => $this->claveProdServ->descripcion ?? '',
            'clave_unidad' => $this->clave_unidad ?? '',
            'clave_unidad_nombre' => $this->claveUnidad->nombre ?? '',
            'created_at' => $this->created_at?->getTimestamp(),
        ];
    }

    protected static function booted(): void
    {
        self::deleted(function (Producto $producto): void {
            if (! $producto->isForceDeleting()) {
                $producto->productoAduana?->delete();
            }
        });

        self::restored(function (Producto $producto): void {
            $producto->productoAduana()->withTrashed()->restore();
        });
    }
}

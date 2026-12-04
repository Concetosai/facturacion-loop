<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CfdiConceptoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'cfdi_id',
    'producto_id',
    'clave_prod_serv',
    'clave_unidad',
    'no_identificacion',
    'descripcion',
    'cantidad',
    'valor_unitario',
    'importe',
    'descuento',
    'objeto_imp_clave',
    'orden',
])]
#[Table(name: 'cfdi_conceptos')]
final class CfdiConcepto extends Model
{
    /** @use HasFactory<CfdiConceptoFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:6',
            'valor_unitario' => 'decimal:6',
            'importe' => 'decimal:2',
            'descuento' => 'decimal:2',
            'orden' => 'integer',
        ];
    }

    /** @return BelongsTo<Cfdi, $this> */
    public function cfdi(): BelongsTo
    {
        return $this->belongsTo(Cfdi::class);
    }

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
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

    /** @return HasMany<CfdiConceptoImpuesto, $this> */
    public function impuestos(): HasMany
    {
        return $this->hasMany(CfdiConceptoImpuesto::class);
    }
}

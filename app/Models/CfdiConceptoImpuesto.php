<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CfdiConceptoImpuestoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'cfdi_concepto_id',
    'tipo',
    'impuesto_clave',
    'tipo_factor',
    'base',
    'tasa_o_cuota',
    'importe',
])]
#[Table(name: 'cfdi_concepto_impuestos')]
final class CfdiConceptoImpuesto extends Model
{
    /** @use HasFactory<CfdiConceptoImpuestoFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base' => 'decimal:6',
            'tasa_o_cuota' => 'decimal:6',
            'importe' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<CfdiConcepto, $this> */
    public function concepto(): BelongsTo
    {
        return $this->belongsTo(CfdiConcepto::class, 'cfdi_concepto_id');
    }

    /** @return BelongsTo<Impuesto, $this> */
    public function impuesto(): BelongsTo
    {
        return $this->belongsTo(Impuesto::class, 'impuesto_clave', 'clave');
    }

    /** @return BelongsTo<TipoFactor, $this> */
    public function tipoFactor(): BelongsTo
    {
        return $this->belongsTo(TipoFactor::class, 'tipo_factor', 'clave');
    }
}

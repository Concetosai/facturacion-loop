<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CfdiRelacionadoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'cfdi_id',
    'tipo_relacion_clave',
    'uuid_relacionado',
])]
#[Table(name: 'cfdi_relacionados')]
final class CfdiRelacionado extends Model
{
    /** @use HasFactory<CfdiRelacionadoFactory> */
    use HasFactory;

    /** @return BelongsTo<Cfdi, $this> */
    public function cfdi(): BelongsTo
    {
        return $this->belongsTo(Cfdi::class);
    }

    /** @return BelongsTo<TipoRelacion, $this> */
    public function tipoRelacion(): BelongsTo
    {
        return $this->belongsTo(TipoRelacion::class, 'tipo_relacion_clave', 'clave');
    }
}

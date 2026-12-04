<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InvoiceSerieFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'emisor_id',
    'codigo',
    'siguiente_folio',
    'activo',
])]
#[Table(name: 'invoice_series')]
final class InvoiceSerie extends Model
{
    /** @use HasFactory<InvoiceSerieFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'siguiente_folio' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /** @return BelongsTo<Emisor, $this> */
    public function emisor(): BelongsTo
    {
        return $this->belongsTo(Emisor::class);
    }

    /** @return HasMany<Cfdi, $this> */
    public function cfdis(): HasMany
    {
        return $this->hasMany(Cfdi::class, 'invoice_serie_id');
    }
}

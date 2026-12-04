<?php

declare(strict_types=1);

namespace App\Models;

use App\Builders\CfdiBuilder;
use App\Enums\CfdiStatus;
use App\Enums\TipoDeComprobanteEnum;
use Database\Factories\CfdiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $fecha
 * @property Carbon|null $fecha_timbrado
 * @property CfdiStatus $status
 * @property TipoDeComprobanteEnum $tipo_comprobante_clave
 */
#[UseEloquentBuilder(CfdiBuilder::class)]
#[Fillable([
    'emisor_id',
    'receptor_id',
    'csd_id',
    'invoice_serie_id',
    'tipo_comprobante_clave',
    'folio',
    'fecha',
    'forma_pago_clave',
    'metodo_pago_clave',
    'moneda_clave',
    'tipo_cambio',
    'lugar_expedicion',
    'uso_cfdi_clave',
    'subtotal',
    'descuento',
    'total_traslados',
    'total_retenciones',
    'total',
    'status',
    'xml_pre_stamp',
    'xml_stamped',
    'uuid',
    'no_certificado_sat',
    'fecha_timbrado',
    'sello_sat',
    'rfc_prov_certif',
    'idempotency_hash',
    'error_message',
])]
final class Cfdi extends Model
{
    /** @use HasFactory<CfdiFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'fecha_timbrado' => 'datetime',
            'status' => CfdiStatus::class,
            'tipo_comprobante_clave' => TipoDeComprobanteEnum::class,
        ];
    }

    /** @return BelongsTo<Emisor, $this> */
    public function emisor(): BelongsTo
    {
        return $this->belongsTo(Emisor::class);
    }

    /** @return BelongsTo<Receptor, $this> */
    public function receptor(): BelongsTo
    {
        return $this->belongsTo(Receptor::class);
    }

    /** @return BelongsTo<Csd, $this> */
    public function csd(): BelongsTo
    {
        return $this->belongsTo(Csd::class);
    }

    /** @return BelongsTo<InvoiceSerie, $this> */
    public function serie(): BelongsTo
    {
        return $this->belongsTo(InvoiceSerie::class, 'invoice_serie_id');
    }

    /** @return BelongsTo<TipoDeComprobante, $this> */
    public function tipoComprobante(): BelongsTo
    {
        return $this->belongsTo(TipoDeComprobante::class, 'tipo_comprobante_clave', 'clave');
    }

    /** @return BelongsTo<FormaPago, $this> */
    public function formaPago(): BelongsTo
    {
        return $this->belongsTo(FormaPago::class, 'forma_pago_clave', 'clave');
    }

    /** @return BelongsTo<MetodoPago, $this> */
    public function metodoPago(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_pago_clave', 'clave');
    }

    /** @return BelongsTo<Currency, $this> */
    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'moneda_clave', 'clave');
    }

    /** @return BelongsTo<UsoCfdi, $this> */
    public function usoCfdi(): BelongsTo
    {
        return $this->belongsTo(UsoCfdi::class, 'uso_cfdi_clave', 'clave');
    }

    /** @return HasMany<CfdiConcepto, $this> */
    public function conceptos(): HasMany
    {
        return $this->hasMany(CfdiConcepto::class);
    }

    /** @return HasMany<CfdiRelacionado, $this> */
    public function cfdiRelacionados(): HasMany
    {
        return $this->hasMany(CfdiRelacionado::class);
    }
}

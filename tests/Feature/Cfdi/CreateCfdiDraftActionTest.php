<?php

declare(strict_types=1);

use App\Actions\Cfdi\CreateCfdiDraftAction;
use App\Data\CfdiConceptoData;
use App\Data\CfdiConceptoImpuestoData;
use App\Data\CfdiData;
use App\Data\CfdiRelacionadoData;
use App\Enums\CfdiStatus;
use App\Models\Cfdi;
use App\Models\ClaveProdServ;
use App\Models\ClaveUnidad;
use App\Models\Emisor;
use App\Models\FormaPago;
use App\Models\Impuesto;
use App\Models\InvoiceSerie;
use App\Models\MetodoPago;
use App\Models\ObjetoImp;
use App\Models\Receptor;
use App\Models\TipoDeComprobante;
use App\Models\TipoFactor;
use App\Models\TipoRelacion;
use App\Models\UsoCfdi;

beforeEach(function (): void {
    TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
    TipoDeComprobante::factory()->create(['clave' => 'E', 'descripcion' => 'Egreso']);
    FormaPago::factory()->create(['clave' => '01', 'descripcion' => 'Efectivo']);
    MetodoPago::factory()->create(['clave' => 'PUE', 'descripcion' => 'Pago en una sola exhibición']);
    UsoCfdi::factory()->create(['clave' => 'G03', 'descripcion' => 'Gastos en general']);
    ClaveProdServ::factory()->create(['clave' => '01010101', 'descripcion' => 'No existe en el catálogo']);
    ClaveUnidad::factory()->create(['clave' => 'E48', 'nombre' => 'Unidad de servicio']);
    ObjetoImp::factory()->create(['clave' => '02', 'descripcion' => 'Sí objeto de impuesto']);
    Impuesto::factory()->create(['clave' => '002', 'descripcion' => 'IVA']);
    TipoFactor::factory()->create(['clave' => 'Tasa', 'descripcion' => 'Tasa']);
    TipoRelacion::factory()->create(['clave' => '01', 'descripcion' => 'Nota de crédito']);
});

/**
 * @param  array<string, mixed>  $overrides
 */
function makeDraftCfdiData(array $overrides = []): CfdiData
{
    $impuesto = new CfdiConceptoImpuestoData(
        tipo: 'traslado',
        impuesto_clave: '002',
        tipo_factor: 'Tasa',
        base: '100.00',
        tasa_o_cuota: '0.160000',
        importe: '16.00',
    );

    $concepto = new CfdiConceptoData(
        clave_prod_serv: '01010101',
        clave_unidad: 'E48',
        no_identificacion: 'SKU-001',
        descripcion: 'Servicio de prueba',
        cantidad: '1',
        valor_unitario: '100.000000',
        descuento: '0.00',
        importe: '100.00',
        objeto_imp_clave: '02',
        impuestos: [$impuesto],
    );

    $defaults = [
        'tipo_comprobante' => 'I',
        'serie' => 'A',
        'folio' => null,
        'fecha' => null,
        'lugar_expedicion' => '06600',
        'forma_pago_clave' => '01',
        'metodo_pago_clave' => 'PUE',
        'moneda_clave' => 'MXN',
        'tipo_cambio' => null,
        'uso_cfdi_clave' => 'G03',
        'emisor_rfc' => 'EKU9003173C9',
        'emisor_nombre' => 'ESCUELA KEMPER URGATE',
        'emisor_regimen_fiscal' => '601',
        'receptor_rfc' => 'URE180429TM6',
        'receptor_nombre' => 'UNIVERSIDAD ROBOTICA ESPAÑOLA',
        'receptor_domicilio_cp' => '65000',
        'receptor_regimen_fiscal' => '601',
        'receptor_uso_cfdi' => 'G03',
        'exportacion' => '01',
        'subtotal' => '0.00',
        'descuento' => '0.00',
        'total_traslados' => '0.00',
        'total_retenciones' => '0.00',
        'total' => '0.00',
        'conceptos' => [$concepto],
        'cfdi_relacionados_tipo' => null,
        'cfdi_relacionados' => [],
        'timbre' => null,
    ];

    return new CfdiData(...array_merge($defaults, $overrides));
}

function makeDraftContext(): array
{
    $emisor = Emisor::factory()->create();
    $receptor = Receptor::factory()->create();
    $serie = InvoiceSerie::factory()->for($emisor)->create(['siguiente_folio' => 1]);

    return ['emisor' => $emisor, 'receptor' => $receptor, 'serie' => $serie];
}

it('persists CFDI Draft without folio and without fecha', function (): void {
    $ctx = makeDraftContext();

    $cfdi = resolve(CreateCfdiDraftAction::class)->execute(
        makeDraftCfdiData(),
        emisorId: $ctx['emisor']->id,
        receptorId: $ctx['receptor']->id,
        invoiceSerieId: $ctx['serie']->id,
    );

    expect($cfdi)->toBeInstanceOf(Cfdi::class)
        ->and($cfdi->status)->toBe(CfdiStatus::Draft)
        ->and($cfdi->folio)->toBeNull()
        ->and($cfdi->fecha)->toBeNull()
        ->and($cfdi->uuid)->toBeNull()
        ->and($cfdi->conceptos)->toHaveCount(1)
        ->and($cfdi->conceptos->first()->impuestos)->toHaveCount(1);
});

it('recalculates totals using CalculateCfdiTotalsAction', function (): void {
    $ctx = makeDraftContext();

    $cfdi = resolve(CreateCfdiDraftAction::class)->execute(
        makeDraftCfdiData(['subtotal' => '0.00', 'total' => '0.00']),
        emisorId: $ctx['emisor']->id,
        receptorId: $ctx['receptor']->id,
        invoiceSerieId: $ctx['serie']->id,
    );

    // 1 x 100 + 16% IVA = 116
    expect((string) $cfdi->subtotal)->toBe('100.00')
        ->and((string) $cfdi->total_traslados)->toBe('16.00')
        ->and((string) $cfdi->total)->toBe('116.00');
});

it('creates cfdi_relacionados when present', function (): void {
    $ctx = makeDraftContext();

    $relacionado = new CfdiRelacionadoData(
        tipo_relacion_clave: '01',
        uuid_relacionado: 'A1B2C3D4-E5F6-7890-ABCD-EF1234567890',
    );

    $cfdi = resolve(CreateCfdiDraftAction::class)->execute(
        makeDraftCfdiData([
            'tipo_comprobante' => 'E',
            'cfdi_relacionados_tipo' => '01',
            'cfdi_relacionados' => [$relacionado],
        ]),
        emisorId: $ctx['emisor']->id,
        receptorId: $ctx['receptor']->id,
        invoiceSerieId: $ctx['serie']->id,
    );

    expect($cfdi->cfdiRelacionados)->toHaveCount(1)
        ->and($cfdi->cfdiRelacionados->first()->tipo_relacion_clave)->toBe('01');
});

it('throws when conceptos empty', function (): void {
    $ctx = makeDraftContext();

    resolve(CreateCfdiDraftAction::class)->execute(
        makeDraftCfdiData(['conceptos' => []]),
        emisorId: $ctx['emisor']->id,
        receptorId: $ctx['receptor']->id,
        invoiceSerieId: $ctx['serie']->id,
    );
})->throws(RuntimeException::class);

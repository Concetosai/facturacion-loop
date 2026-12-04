<?php

declare(strict_types=1);

use App\Actions\Cfdi\CreateCfdiDraftAction;
use App\Actions\Cfdi\UpdateCfdiDraftAction;
use App\Data\CfdiConceptoData;
use App\Data\CfdiConceptoImpuestoData;
use App\Data\CfdiData;
use App\Data\CfdiRelacionadoData;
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

const UUID_A = 'a1b2c3d4-e5f6-7890-abcd-ef1234567890';
const UUID_B = 'b2c3d4e5-f6a7-8901-bcde-f23456789012';
const UUID_C = 'c3d4e5f6-a7b8-9012-cdef-345678901234';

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
    TipoRelacion::factory()->create(['clave' => '02', 'descripcion' => 'Nota de débito']);
});

/**
 * @param  array<int, CfdiRelacionadoData>  $relacionados
 */
function makeEgresoDraftData(array $relacionados = [], ?string $tipoRelacion = '01'): CfdiData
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

    return new CfdiData(
        tipo_comprobante: 'E',
        serie: 'A',
        folio: null,
        fecha: null,
        lugar_expedicion: '06600',
        forma_pago_clave: '01',
        metodo_pago_clave: 'PUE',
        moneda_clave: 'MXN',
        tipo_cambio: null,
        uso_cfdi_clave: 'G03',
        emisor_rfc: 'EKU9003173C9',
        emisor_nombre: 'ESCUELA KEMPER URGATE',
        emisor_regimen_fiscal: '601',
        receptor_rfc: 'URE180429TM6',
        receptor_nombre: 'UNIVERSIDAD ROBOTICA ESPAÑOLA',
        receptor_domicilio_cp: '65000',
        receptor_regimen_fiscal: '601',
        receptor_uso_cfdi: 'G03',
        conceptos: [$concepto],
        cfdi_relacionados_tipo: $tipoRelacion,
        cfdi_relacionados: $relacionados,
    );
}

function makeRelacionado(string $uuid, string $tipo = '01'): CfdiRelacionadoData
{
    return new CfdiRelacionadoData(
        tipo_relacion_clave: $tipo,
        uuid_relacionado: $uuid,
    );
}

function createDraftWithRelacionados(array $uuids, string $tipo = '01'): Cfdi
{
    $emisor = Emisor::factory()->create();
    $receptor = Receptor::factory()->create();
    $serie = InvoiceSerie::factory()->for($emisor)->create(['siguiente_folio' => 1]);

    $relacionados = array_map(fn (string $u): CfdiRelacionadoData => makeRelacionado($u, $tipo), $uuids);

    return resolve(CreateCfdiDraftAction::class)->execute(
        makeEgresoDraftData($relacionados, $tipo),
        emisorId: $emisor->id,
        receptorId: $receptor->id,
        invoiceSerieId: $serie->id,
    );
}

it('preserves existing relacionados row ids when payload is unchanged', function (): void {
    $cfdi = createDraftWithRelacionados([UUID_A, UUID_B]);
    $originalIds = $cfdi->cfdiRelacionados->pluck('id', 'uuid_relacionado')->all();
    expect($originalIds)->toHaveCount(2);

    resolve(UpdateCfdiDraftAction::class)->execute(
        $cfdi->fresh(),
        makeEgresoDraftData([makeRelacionado(UUID_A), makeRelacionado(UUID_B)]),
    );

    $after = $cfdi->fresh()->cfdiRelacionados->pluck('id', 'uuid_relacionado')->all();
    expect($after)->toHaveCount(2)
        ->and($after[UUID_A])->toBe($originalIds[UUID_A])
        ->and($after[UUID_B])->toBe($originalIds[UUID_B]);
});

it('adds a new relacionado without touching existing ids', function (): void {
    $cfdi = createDraftWithRelacionados([UUID_A]);
    $originalId = $cfdi->cfdiRelacionados->firstWhere('uuid_relacionado', UUID_A)->id;

    resolve(UpdateCfdiDraftAction::class)->execute(
        $cfdi->fresh(),
        makeEgresoDraftData([makeRelacionado(UUID_A), makeRelacionado(UUID_B)]),
    );

    $after = $cfdi->fresh()->cfdiRelacionados;
    expect($after)->toHaveCount(2)
        ->and($after->firstWhere('uuid_relacionado', UUID_A)->id)->toBe($originalId)
        ->and($after->firstWhere('uuid_relacionado', UUID_B))->not->toBeNull();
});

it('removes a dropped relacionado and keeps the remaining id', function (): void {
    $cfdi = createDraftWithRelacionados([UUID_A, UUID_B]);
    $originalAId = $cfdi->cfdiRelacionados->firstWhere('uuid_relacionado', UUID_A)->id;

    resolve(UpdateCfdiDraftAction::class)->execute(
        $cfdi->fresh(),
        makeEgresoDraftData([makeRelacionado(UUID_A)]),
    );

    $after = $cfdi->fresh()->cfdiRelacionados;
    expect($after)->toHaveCount(1)
        ->and($after->first()->uuid_relacionado)->toBe(UUID_A)
        ->and($after->first()->id)->toBe($originalAId);
});

it('replaces the relacionado when uuids differ entirely', function (): void {
    $cfdi = createDraftWithRelacionados([UUID_A]);

    resolve(UpdateCfdiDraftAction::class)->execute(
        $cfdi->fresh(),
        makeEgresoDraftData([makeRelacionado(UUID_C)]),
    );

    $after = $cfdi->fresh()->cfdiRelacionados;
    expect($after)->toHaveCount(1)
        ->and($after->first()->uuid_relacionado)->toBe(UUID_C);
});

it('removes all relacionados when payload is empty', function (): void {
    $cfdi = createDraftWithRelacionados([UUID_A, UUID_B]);

    resolve(UpdateCfdiDraftAction::class)->execute(
        $cfdi->fresh(),
        makeEgresoDraftData([], tipoRelacion: null),
    );

    expect($cfdi->fresh()->cfdiRelacionados)->toHaveCount(0);
});

it('updates tipo_relacion_clave in place without destroying the row', function (): void {
    $cfdi = createDraftWithRelacionados([UUID_A], tipo: '01');
    $originalId = $cfdi->cfdiRelacionados->first()->id;

    resolve(UpdateCfdiDraftAction::class)->execute(
        $cfdi->fresh(),
        makeEgresoDraftData([makeRelacionado(UUID_A, '02')], tipoRelacion: '02'),
    );

    $after = $cfdi->fresh()->cfdiRelacionados;
    expect($after)->toHaveCount(1)
        ->and($after->first()->id)->toBe($originalId)
        ->and($after->first()->tipo_relacion_clave)->toBe('02');
});

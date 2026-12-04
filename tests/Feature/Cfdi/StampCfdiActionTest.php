<?php

declare(strict_types=1);

use App\Actions\Cfdi\BuildCfdiXmlAction;
use App\Actions\Cfdi\CreateCfdiDraftAction;
use App\Actions\Cfdi\SealCfdiAction;
use App\Actions\Cfdi\StampCfdiAction;
use App\Actions\Cfdi\ValidateCfdiXsdAction;
use App\Data\CfdiConceptoData;
use App\Data\CfdiConceptoImpuestoData;
use App\Data\CfdiData;
use App\Data\Pac\PacCancelRequest;
use App\Data\Pac\PacCancelResult;
use App\Data\Pac\PacStampRequest;
use App\Data\Pac\PacStampResult;
use App\Data\Pac\PacStatus;
use App\Enums\CfdiStatus;
use App\Enums\CsdStatus;
use App\Exceptions\Pac\CfdiAlreadyStampedException;
use App\Exceptions\Pac\PacCommunicationException;
use App\Models\Cfdi;
use App\Models\ClaveProdServ;
use App\Models\ClaveUnidad;
use App\Models\Csd;
use App\Models\Emisor;
use App\Models\FormaPago;
use App\Models\Impuesto;
use App\Models\InvoiceSerie;
use App\Models\MetodoPago;
use App\Models\ObjetoImp;
use App\Models\Receptor;
use App\Models\RegimenFiscal;
use App\Models\TipoDeComprobante;
use App\Models\TipoFactor;
use App\Models\TipoRelacion;
use App\Models\UsoCfdi;
use App\Services\Pac\Contracts\PacServiceInterface;

beforeEach(function (): void {
    TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
    FormaPago::factory()->create(['clave' => '01', 'descripcion' => 'Efectivo']);
    MetodoPago::factory()->create(['clave' => 'PUE', 'descripcion' => 'PUE']);
    UsoCfdi::factory()->create(['clave' => 'G03', 'descripcion' => 'Gastos']);
    ClaveProdServ::factory()->create(['clave' => '01010101', 'descripcion' => 'x']);
    ClaveUnidad::factory()->create(['clave' => 'E48', 'nombre' => 'Unidad']);
    ObjetoImp::factory()->create(['clave' => '02', 'descripcion' => 'Sí']);
    Impuesto::factory()->create(['clave' => '002', 'descripcion' => 'IVA']);
    TipoFactor::factory()->create(['clave' => 'Tasa', 'descripcion' => 'Tasa']);
    TipoRelacion::factory()->create(['clave' => '01', 'descripcion' => 'Rel']);
    RegimenFiscal::factory()->create(['clave' => '601', 'descripcion' => 'General']);
});

function stubXmlPipeline(): void
{
    app()->bind(BuildCfdiXmlAction::class, fn (): BuildCfdiXmlAction => new readonly class extends BuildCfdiXmlAction
    {
        public function execute(CfdiData $data): string
        {
            return '<cfdi:Comprobante Folio="'.($data->folio ?? '').'"/>';
        }
    });
    app()->bind(SealCfdiAction::class, fn (): SealCfdiAction => new readonly class extends SealCfdiAction
    {
        public function execute(string $xmlPreSello, Csd $csd): string
        {
            return $xmlPreSello.'<!-- sealed -->';
        }
    });
    app()->bind(ValidateCfdiXsdAction::class, fn (): ValidateCfdiXsdAction => new readonly class extends ValidateCfdiXsdAction
    {
        public function execute(string $xml): void {}
    });
}

/**
 * @param  array<string, mixed>  $overrides
 */
function makeStampCfdiData(array $overrides = []): CfdiData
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
        descripcion: 'Servicio',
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
        'emisor_nombre' => 'EMISOR',
        'emisor_regimen_fiscal' => '601',
        'receptor_rfc' => 'URE180429TM6',
        'receptor_nombre' => 'RECEPTOR',
        'receptor_domicilio_cp' => '65000',
        'receptor_regimen_fiscal' => '601',
        'receptor_uso_cfdi' => 'G03',
        'conceptos' => [$concepto],
    ];

    return new CfdiData(...array_merge($defaults, $overrides));
}

function makeStampContext(): Cfdi
{
    $emisor = Emisor::factory()->create(['rfc' => 'EKU9003173C9', 'razon_social' => 'EMISOR']);
    $emisor->regimenesFiscales()->attach('601');
    $receptor = Receptor::factory()->create([
        'rfc' => 'URE180429TM6',
        'nombre_fiscal' => 'RECEPTOR',
        'domicilio_fiscal_cp' => '65000',
        'regimen_fiscal_clave' => '601',
        'uso_cfdi_clave' => 'G03',
    ]);
    $serie = InvoiceSerie::factory()->for($emisor)->create(['codigo' => 'A', 'siguiente_folio' => 1]);

    Csd::factory()->active()->create(['rfc' => 'EKU9003173C9']);

    return resolve(CreateCfdiDraftAction::class)->execute(
        makeStampCfdiData(),
        emisorId: $emisor->id,
        receptorId: $receptor->id,
        invoiceSerieId: $serie->id,
    );
}

/**
 * Fake PAC service used to isolate StampCfdiAction from SOAP calls.
 */
function fakePacService(?callable $onStamp = null, ?callable $onRecover = null): PacServiceInterface
{
    return new class($onStamp, $onRecover) implements PacServiceInterface
    {
        public int $stampCalls = 0;

        public int $recoverCalls = 0;

        public ?PacStampRequest $lastStampRequest = null;

        public function __construct(
            private $onStamp,
            private $onRecover,
        ) {}

        public function stamp(PacStampRequest $request): PacStampResult
        {
            $this->stampCalls++;
            $this->lastStampRequest = $request;
            if ($this->onStamp !== null) {
                return ($this->onStamp)($request);
            }

            return new PacStampResult(
                uuid: '11111111-2222-3333-4444-555555555555',
                noCertificadoSat: '30001000000400002495',
                fechaTimbrado: '2026-04-15T12:00:00',
                selloSat: 'SELLO_SAT==',
                rfcProvCertif: 'FTA120109KP0',
                xmlTimbrado: '<cfdi:Comprobante/>',
            );
        }

        public function recoverStamped(PacStampRequest $request): PacStampResult
        {
            $this->recoverCalls++;
            if ($this->onRecover !== null) {
                return ($this->onRecover)($request);
            }

            return new PacStampResult(
                uuid: 'deadbeef-0000-4000-8000-000000000000',
                noCertificadoSat: '30001000000400002495',
                fechaTimbrado: '2026-04-15T12:00:00',
                selloSat: 'SELLO_SAT_RECOVERED==',
                rfcProvCertif: 'FTA120109KP0',
                xmlTimbrado: '<cfdi:Comprobante recovered="1"/>',
            );
        }

        public function cancel(PacCancelRequest $request): PacCancelResult
        {
            throw new RuntimeException('not used in tests');
        }

        public function queryStatus(string $uuid): PacStatus
        {
            throw new RuntimeException('not used in tests');
        }
    };
}

it('persists TFD fields on success', function (): void {
    $cfdi = makeStampContext();
    stubXmlPipeline();
    $pac = fakePacService();
    app()->instance(PacServiceInterface::class, $pac);

    $result = resolve(StampCfdiAction::class)->execute($cfdi);

    expect($result->status)->toBe(CfdiStatus::Stamped)
        ->and($result->uuid)->toBe('11111111-2222-3333-4444-555555555555')
        ->and($result->xml_stamped)->not->toBeNull()
        ->and($result->folio)->toBe(1)
        ->and($result->fecha)->not->toBeNull()
        ->and($pac->stampCalls)->toBe(1);
});

it('recovers from 307 fault by calling recoverStamped', function (): void {
    $cfdi = makeStampContext();
    stubXmlPipeline();
    $pac = fakePacService(
        onStamp: function (): PacStampResult {
            throw new CfdiAlreadyStampedException('already stamped');
        },
    );
    app()->instance(PacServiceInterface::class, $pac);

    $result = resolve(StampCfdiAction::class)->execute($cfdi);

    expect($pac->recoverCalls)->toBe(1)
        ->and($result->status)->toBe(CfdiStatus::Stamped)
        ->and($result->uuid)->toBe('deadbeef-0000-4000-8000-000000000000');
});

it('marks Cfdi Failed on PacCommunicationException', function (): void {
    $cfdi = makeStampContext();
    stubXmlPipeline();
    $pac = fakePacService(
        onStamp: function (): PacStampResult {
            throw new PacCommunicationException('timeout');
        },
    );
    app()->instance(PacServiceInterface::class, $pac);

    try {
        resolve(StampCfdiAction::class)->execute($cfdi);
        test()->fail('Expected PacCommunicationException');
    } catch (PacCommunicationException) {
        // expected
    }

    $cfdi->refresh();
    expect($cfdi->status)->toBe(CfdiStatus::Failed)
        ->and($cfdi->error_message)->toContain('timeout');
});

it('throws when no active CSD exists', function (): void {
    $cfdi = makeStampContext();
    Csd::query()->update(['status' => CsdStatus::Inactive]);

    stubXmlPipeline();
    app()->instance(PacServiceInterface::class, fakePacService());

    resolve(StampCfdiAction::class)->execute($cfdi);
})->throws(RuntimeException::class);

it('refuses to timbrar when cfdi has no serie', function (): void {
    $cfdi = makeStampContext();
    $cfdi->invoice_serie_id = null;
    $cfdi->save();

    stubXmlPipeline();
    app()->instance(PacServiceInterface::class, fakePacService());

    resolve(StampCfdiAction::class)->execute($cfdi);
})->throws(RuntimeException::class);

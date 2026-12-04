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
use Illuminate\Support\Facades\DB;

/**
 * StampCfdiPipelineIntegrationTest
 *
 * End-to-end integration coverage for CFDI-10/11/12 and PAC-01:
 *   1. Seed SAT catalogs + Emisor + active CSD + Receptor + InvoiceSerie.
 *   2. Build a Draft via CreateCfdiDraftAction.
 *   3. Stub the XML pipeline (Build/Seal/Validate) so this test focuses on
 *      orchestration, persistence and PAC interaction — the XML builders
 *      themselves are covered by their own unit tests.
 *   4. Bind a fake PacServiceInterface that emulates the three canonical
 *      outcomes: happy path, 307 already-stamped recovery, and PAC
 *      communication failure.
 *
 * Helper functions are namespaced with the `pipelineIntegration` prefix to
 * avoid colliding with the global helpers defined in StampCfdiActionTest.php.
 */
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

function pipelineIntegrationStubXml(): void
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

function pipelineIntegrationCfdiData(): CfdiData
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
        no_identificacion: 'SKU-INT-001',
        descripcion: 'Servicio integración',
        cantidad: '1',
        valor_unitario: '100.000000',
        descuento: '0.00',
        importe: '100.00',
        objeto_imp_clave: '02',
        impuestos: [$impuesto],
    );

    return new CfdiData(
        tipo_comprobante: 'I',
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
        emisor_nombre: 'EMISOR',
        emisor_regimen_fiscal: '601',
        receptor_rfc: 'URE180429TM6',
        receptor_nombre: 'RECEPTOR',
        receptor_domicilio_cp: '65000',
        receptor_regimen_fiscal: '601',
        receptor_uso_cfdi: 'G03',
        conceptos: [$concepto],
    );
}

function pipelineIntegrationSeedContext(): Cfdi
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
        pipelineIntegrationCfdiData(),
        emisorId: $emisor->id,
        receptorId: $receptor->id,
        invoiceSerieId: $serie->id,
    );
}

function pipelineIntegrationFakePac(?callable $onStamp = null, ?callable $onRecover = null): PacServiceInterface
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
            throw new RuntimeException('not used in integration test');
        }

        public function queryStatus(string $uuid): PacStatus
        {
            throw new RuntimeException('not used in integration test');
        }
    };
}

it('runs the full Draft→Stamped pipeline against a fake PAC success', function (): void {
    $cfdi = pipelineIntegrationSeedContext();
    pipelineIntegrationStubXml();

    $pac = pipelineIntegrationFakePac();
    app()->instance(PacServiceInterface::class, $pac);

    $stamped = resolve(StampCfdiAction::class)->execute($cfdi);

    expect($stamped->status)->toBe(CfdiStatus::Stamped)
        ->and($stamped->uuid)->toBe('11111111-2222-3333-4444-555555555555')
        ->and($stamped->folio)->toBe(1)
        ->and($stamped->fecha)->not->toBeNull()
        ->and($stamped->fecha_timbrado)->not->toBeNull()
        ->and($stamped->no_certificado_sat)->toBe('30001000000400002495')
        ->and($stamped->sello_sat)->toBe('SELLO_SAT==')
        ->and($stamped->rfc_prov_certif)->toBe('FTA120109KP0')
        ->and($stamped->xml_pre_stamp)->not->toBeNull()
        ->and($stamped->xml_pre_stamp)->toContain('sealed')
        ->and($stamped->xml_stamped)->toBe('<cfdi:Comprobante/>')
        ->and($stamped->idempotency_hash)->not->toBeNull()
        ->and($stamped->csd_id)->not->toBeNull()
        ->and($stamped->error_message)->toBeNull()
        ->and($pac->stampCalls)->toBe(1)
        ->and($pac->recoverCalls)->toBe(0)
        ->and($pac->lastStampRequest)->not->toBeNull()
        ->and($pac->lastStampRequest->cfdiId)->toBe($stamped->id)
        ->and($pac->lastStampRequest->idempotencyHash)->toBe($stamped->idempotency_hash);
});

it('recovers end-to-end from a 307 already-stamped response', function (): void {
    $cfdi = pipelineIntegrationSeedContext();
    pipelineIntegrationStubXml();

    $pac = pipelineIntegrationFakePac(
        onStamp: function (): void {
            throw new CfdiAlreadyStampedException('already stamped');
        },
    );
    app()->instance(PacServiceInterface::class, $pac);

    $stamped = resolve(StampCfdiAction::class)->execute($cfdi);

    expect($pac->stampCalls)->toBe(1)
        ->and($pac->recoverCalls)->toBe(1)
        ->and($stamped->status)->toBe(CfdiStatus::Stamped)
        ->and($stamped->uuid)->toBe('deadbeef-0000-4000-8000-000000000000')
        ->and($stamped->xml_stamped)->toContain('recovered="1"')
        ->and($stamped->xml_pre_stamp)->not->toBeNull()
        ->and($stamped->error_message)->toBeNull();
});

it('marks the CFDI Failed and rethrows on PAC communication failure', function (): void {
    $cfdi = pipelineIntegrationSeedContext();
    pipelineIntegrationStubXml();

    $pac = pipelineIntegrationFakePac(
        onStamp: function (): void {
            throw new PacCommunicationException('fake network error');
        },
    );
    app()->instance(PacServiceInterface::class, $pac);

    try {
        resolve(StampCfdiAction::class)->execute($cfdi);
        test()->fail('Expected PacCommunicationException to bubble up');
    } catch (PacCommunicationException $pacCommunicationException) {
        expect($pacCommunicationException->getMessage())->toContain('fake network');
    }

    $cfdi->refresh();
    expect($cfdi->status)->toBe(CfdiStatus::Failed)
        ->and($cfdi->error_message)->toContain('fake network')
        ->and($cfdi->uuid)->toBeNull()
        ->and($cfdi->xml_stamped)->toBeNull()
        ->and($pac->stampCalls)->toBe(1)
        ->and($pac->recoverCalls)->toBe(0);
});

it('invokes the PAC call OUTSIDE any StampCfdiAction DB transaction', function (): void {
    $cfdi = pipelineIntegrationSeedContext();
    pipelineIntegrationStubXml();

    // The test harness wraps every test in a RefreshDatabase transaction, so the
    // baseline level is captured first; the PAC call must happen at exactly the
    // same level (i.e. StampCfdiAction adds 0 nested transactions around it).
    $baselineLevel = DB::transactionLevel();

    $capturedLevel = null;
    $pac = pipelineIntegrationFakePac(
        onStamp: function (PacStampRequest $request) use (&$capturedLevel): PacStampResult {
            $capturedLevel = DB::transactionLevel();

            return new PacStampResult(
                uuid: '11111111-2222-3333-4444-555555555555',
                noCertificadoSat: '30001000000400002495',
                fechaTimbrado: '2026-04-15T12:00:00',
                selloSat: 'SELLO_SAT==',
                rfcProvCertif: 'FTA120109KP0',
                xmlTimbrado: '<cfdi:Comprobante/>',
            );
        },
    );
    app()->instance(PacServiceInterface::class, $pac);

    resolve(StampCfdiAction::class)->execute($cfdi);

    expect($capturedLevel)->toBe($baselineLevel);
});

it('does NOT roll back folio/fecha when Phase 4 persistence fails after PAC success', function (): void {
    $cfdi = pipelineIntegrationSeedContext();
    pipelineIntegrationStubXml();

    $pac = pipelineIntegrationFakePac();
    app()->instance(PacServiceInterface::class, $pac);

    // Force Phase 4 to fail by throwing from a `saving` event listener when the
    // model transitions to Stamped. Phase 1 (Pending) and Phase 2 (xml_pre_stamp)
    // saves must still go through.
    Cfdi::saving(function (Cfdi $model): void {
        if ($model->status === CfdiStatus::Stamped) {
            throw new RuntimeException('simulated phase 4 persistence failure');
        }
    });

    try {
        resolve(StampCfdiAction::class)->execute($cfdi);
        test()->fail('Expected Phase 4 persistence to fail');
    } catch (Throwable $throwable) {
        expect($throwable->getMessage())->toContain('phase 4 persistence');
    } finally {
        Cfdi::flushEventListeners();
    }

    $cfdi->refresh();

    // Invariants: Phase 1 writes (folio, fecha, csd_id) must survive the Phase 4
    // rollback. The CFDI is marked Failed by the catch block; UUID stays null.
    expect($cfdi->folio)->not->toBeNull()
        ->and($cfdi->fecha)->not->toBeNull()
        ->and($cfdi->uuid)->toBeNull()
        ->and($cfdi->status)->toBe(CfdiStatus::Failed);
});

it('does not reassign folio or fecha on a retry after failure', function (): void {
    $cfdi = pipelineIntegrationSeedContext();
    pipelineIntegrationStubXml();

    // First attempt: succeed so folio/fecha are persisted, then force a Failed
    // state to simulate a crashed retry entry.
    $pac = pipelineIntegrationFakePac();
    app()->instance(PacServiceInterface::class, $pac);

    $first = resolve(StampCfdiAction::class)->execute($cfdi);
    $originalFolio = $first->folio;
    $originalFecha = $first->fecha?->format('Y-m-d\TH:i:s');
    $originalHash = $first->idempotency_hash;

    // Force a Failed state and attempt retry.
    $first->status = CfdiStatus::Failed;
    $first->save();

    resolve(StampCfdiAction::class)->execute($first->fresh());

    $retried = $first->fresh();

    expect($retried->folio)->toBe($originalFolio)
        ->and($retried->fecha?->format('Y-m-d\TH:i:s'))->toBe($originalFecha)
        ->and($retried->idempotency_hash)->toBe($originalHash)
        ->and($retried->status)->toBe(CfdiStatus::Stamped);
});

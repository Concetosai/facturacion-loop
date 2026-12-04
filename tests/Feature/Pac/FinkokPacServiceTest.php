<?php

declare(strict_types=1);

use App\Data\Pac\PacStampRequest;
use App\Data\Pac\PacStampResult;
use App\Exceptions\Pac\CfdiAlreadyStampedException;
use App\Exceptions\Pac\PacCommunicationException;
use App\Services\Pac\Contracts\PacServiceInterface;
use App\Services\Pac\Finkok\FinkokFaultMapper;
use App\Services\Pac\Finkok\FinkokPacService;
use Illuminate\Support\Facades\Log;
use PhpCfdi\Finkok\FinkokEnvironment;
use PhpCfdi\Finkok\FinkokSettings;
use PhpCfdi\Finkok\Services\Stamping\StampedService;
use PhpCfdi\Finkok\Services\Stamping\StampingCommand;
use PhpCfdi\Finkok\Services\Stamping\StampingResult;
use PhpCfdi\Finkok\Services\Stamping\StampService;

/**
 * Build a StampingResult pointing at a stdClass carrying the SOAP-ish shape the
 * StampingResult constructor walks. We do this instead of SOAP envelope fixtures
 * because the value being tested is "does the adapter transform a StampingResult
 * correctly", not "can the Finkok SOAP parser decode XML".
 *
 * @param  array<string, mixed>  $fields
 * @param  array<int, array<string, string>>  $incidencias
 */
function makeStampingResult(string $container, array $fields = [], array $incidencias = []): StampingResult
{
    $inner = new stdClass;
    foreach ($fields as $key => $value) {
        $inner->{$key} = $value;
    }

    if ($incidencias !== []) {
        $incidenciasWrapper = new stdClass;
        $incidenciasWrapper->Incidencia = array_map(function (array $alert): stdClass {
            $obj = new stdClass;
            foreach ($alert as $k => $v) {
                $obj->{$k} = $v;
            }

            return $obj;
        }, $incidencias);
        $inner->Incidencias = $incidenciasWrapper;
    }

    $data = new stdClass;
    $data->{$container} = $inner;

    ray($data);

    return new StampingResult($container, $data);
}

function makeFinkokSettings(): FinkokSettings
{
    return new FinkokSettings('user', 'pass', FinkokEnvironment::makeDevelopment());
}

beforeEach(function (): void {
    config([
        'services.finkok.username' => 'user',
        'services.finkok.password' => 'pass',
        'services.finkok.environment' => 'development',
    ]);
});

it('maps a successful StampingResult to a PacStampResult', function (): void {
    $expected = makeStampingResult('stampResult', [
        'xml' => '<cfdi:Comprobante/>',
        'UUID' => 'ABCDEF01-1234-5678-90AB-CDEF01234567',
        'Fecha' => '2026-04-15T12:00:00',
        'SatSeal' => 'SELLOFAKE',
        'NoCertificadoSAT' => '00001000000500000001',
    ]);

    $fakeStamp = new class($expected) extends StampService
    {
        public function __construct(private readonly StampingResult $preset)
        {
            parent::__construct(makeFinkokSettings());
        }

        public function stamp(StampingCommand $command): StampingResult
        {
            return $this->preset;
        }
    };

    $service = new FinkokPacService(
        makeFinkokSettings(),
        new FinkokFaultMapper,
        stampServiceFactory: fn (): object => $fakeStamp,
    );

    $result = $service->stamp(new PacStampRequest('<xml/>', 'hash', 1));

    expect($result)
        ->toBeInstanceOf(PacStampResult::class)
        ->uuid->toBe('ABCDEF01-1234-5678-90AB-CDEF01234567')
        ->noCertificadoSat->toBe('00001000000500000001')
        ->fechaTimbrado->toBe('2026-04-15T12:00:00')
        ->selloSat->toBe('SELLOFAKE')
        ->xmlTimbrado->toBe('<cfdi:Comprobante/>');
});

it('throws CfdiAlreadyStampedException on fault 307', function (): void {
    $result307 = makeStampingResult('stampResult',
        ['xml' => '', 'UUID' => '', 'faultcode' => '307', 'faultstring' => 'Comprobante ya timbrado'],
        [['CodigoError' => '307', 'MensajeIncidencia' => 'ya timbrado']],
    );

    $fakeStamp = new class($result307) extends StampService
    {
        public function __construct(private readonly StampingResult $preset)
        {
            parent::__construct(makeFinkokSettings());
        }

        public function stamp(StampingCommand $command): StampingResult
        {
            return $this->preset;
        }
    };

    $service = new FinkokPacService(
        makeFinkokSettings(),
        new FinkokFaultMapper,
        stampServiceFactory: fn (): object => $fakeStamp,
    );

    $service->stamp(new PacStampRequest('<xml/>', 'hash', 1));
})->throws(CfdiAlreadyStampedException::class);

it('throws PacCommunicationException on generic fault', function (): void {
    $resultFail = makeStampingResult('stampResult', [
        'xml' => '',
        'UUID' => '',
        'faultcode' => '500',
        'faultstring' => 'internal error',
    ]);

    $fakeStamp = new class($resultFail) extends StampService
    {
        public function __construct(private readonly StampingResult $preset)
        {
            parent::__construct(makeFinkokSettings());
        }

        public function stamp(StampingCommand $command): StampingResult
        {
            return $this->preset;
        }
    };

    $service = new FinkokPacService(
        makeFinkokSettings(),
        new FinkokFaultMapper,
        stampServiceFactory: fn (): object => $fakeStamp,
    );

    $service->stamp(new PacStampRequest('<xml/>', 'hash', 1));
})->throws(PacCommunicationException::class);

it('recoverStamped uses stampedServiceFactory and returns PacStampResult', function (): void {
    $expected = makeStampingResult('stampedResult', [
        'xml' => '<cfdi:Comprobante/>',
        'UUID' => '11111111-2222-3333-4444-555555555555',
        'Fecha' => '2026-04-15T13:00:00',
        'SatSeal' => 'SELLO',
        'NoCertificadoSAT' => '00001000000500000002',
    ]);

    $fakeStamped = new class($expected) extends StampedService
    {
        public function __construct(private readonly StampingResult $preset)
        {
            parent::__construct(makeFinkokSettings());
        }

        public function stamped(StampingCommand $command): StampingResult
        {
            return $this->preset;
        }
    };

    $service = new FinkokPacService(
        makeFinkokSettings(),
        new FinkokFaultMapper,
        stampedServiceFactory: fn (): object => $fakeStamped,
    );

    $result = $service->recoverStamped(new PacStampRequest('<xml/>', 'hash', 1));

    expect($result->uuid)->toBe('11111111-2222-3333-4444-555555555555');
});

it('wraps transport exceptions as PacCommunicationException', function (): void {
    $fakeStamp = new class extends StampService
    {
        public function __construct()
        {
            parent::__construct(makeFinkokSettings());
        }

        public function stamp(StampingCommand $command): StampingResult
        {
            throw new RuntimeException('socket blew up');
        }
    };

    $service = new FinkokPacService(
        makeFinkokSettings(),
        new FinkokFaultMapper,
        stampServiceFactory: fn (): object => $fakeStamp,
    );

    $service->stamp(new PacStampRequest('<xml/>', 'hash', 1));
})->throws(PacCommunicationException::class, 'Error de comunicación con Finkok');

it('resolves FinkokPacService from the container via PacServiceInterface', function (): void {
    expect(resolve(PacServiceInterface::class))->toBeInstanceOf(FinkokPacService::class);
});

it('logs non-307 Finkok alerts as warnings without throwing', function (): void {
    Log::spy();

    $resultWithAlert = makeStampingResult('stampResult',
        [
            'xml' => '<cfdi:Comprobante/>',
            'UUID' => 'ABCDEF01-1234-5678-90AB-CDEF01234567',
            'Fecha' => '2026-04-15T12:00:00',
            'SatSeal' => 'SELLO',
            'NoCertificadoSAT' => '00001000000500000001',
        ],
        [['CodigoError' => '801', 'MensajeIncidencia' => 'CSD próximo a vencer']],
    );

    $fakeStamp = new class($resultWithAlert) extends StampService
    {
        public function __construct(private readonly StampingResult $preset)
        {
            parent::__construct(makeFinkokSettings());
        }

        public function stamp(StampingCommand $command): StampingResult
        {
            return $this->preset;
        }
    };

    $service = new FinkokPacService(
        makeFinkokSettings(),
        new FinkokFaultMapper,
        stampServiceFactory: fn (): object => $fakeStamp,
    );

    $result = $service->stamp(new PacStampRequest('<xml/>', 'hash', 1));

    expect($result)->toBeInstanceOf(PacStampResult::class)
        ->and($result->uuid)->toBe('ABCDEF01-1234-5678-90AB-CDEF01234567');

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(fn (string $message, array $context): bool => $message === 'Finkok alert'
            && ($context['code'] ?? null) === '801'
            && ($context['message'] ?? null) === 'CSD próximo a vencer');
});

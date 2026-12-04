<?php

declare(strict_types=1);

namespace App\Services\Pac\Finkok;

use App\Data\Pac\PacCancelRequest;
use App\Data\Pac\PacCancelResult;
use App\Data\Pac\PacStampRequest;
use App\Data\Pac\PacStampResult;
use App\Data\Pac\PacStatus;
use App\Exceptions\Pac\CfdiAlreadyStampedException;
use App\Exceptions\Pac\PacCommunicationException;
use App\Services\Pac\Contracts\PacServiceInterface;
use Closure;
use LogicException;
use PhpCfdi\Finkok\FinkokSettings;
use PhpCfdi\Finkok\Services\Stamping\StampedService;
use PhpCfdi\Finkok\Services\Stamping\StampingCommand;
use PhpCfdi\Finkok\Services\Stamping\StampingResult;
use PhpCfdi\Finkok\Services\Stamping\StampService;
use Throwable;

final readonly class FinkokPacService implements PacServiceInterface
{
    /**
     * Factory closures are optional and exist so tests can inject fakes without
     * touching the SOAP transport. Production resolves both factories as null
     * and the service constructs `StampService` / `StampedService` itself.
     *
     * @param  (Closure(FinkokSettings): StampService)|null  $stampServiceFactory
     * @param  (Closure(FinkokSettings): StampedService)|null  $stampedServiceFactory
     */
    public function __construct(
        private FinkokSettings $settings,
        private FinkokFaultMapper $mapper,
        private ?Closure $stampServiceFactory = null,
        private ?Closure $stampedServiceFactory = null,
    ) {}

    public function stamp(PacStampRequest $request): PacStampResult
    {
        $command = new StampingCommand($request->xmlPreSellado);

        try {
            $service = $this->stampServiceFactory instanceof Closure
                ? ($this->stampServiceFactory)($this->settings)
                : new StampService($this->settings);
            $result = $service->stamp($command);
        } catch (CfdiAlreadyStampedException|PacCommunicationException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new PacCommunicationException('Error de comunicación con Finkok: '.$e->getMessage(), $e->getCode(), previous: $e);
        }

        $this->mapper->mapOrThrow($result);

        return $this->toDomainResult($result);
    }

    public function recoverStamped(PacStampRequest $request): PacStampResult
    {
        $command = new StampingCommand($request->xmlPreSellado);

        try {
            $service = $this->stampedServiceFactory instanceof Closure
                ? ($this->stampedServiceFactory)($this->settings)
                : new StampedService($this->settings);
            $result = $service->stamped($command);
        } catch (CfdiAlreadyStampedException|PacCommunicationException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new PacCommunicationException('Error de comunicación con Finkok: '.$e->getMessage(), $e->getCode(), previous: $e);
        }

        $this->mapper->mapOrThrow($result);

        return $this->toDomainResult($result);
    }

    public function cancel(PacCancelRequest $request): PacCancelResult
    {
        throw new LogicException('Cancel will be implemented in Phase 6');
    }

    public function queryStatus(string $uuid): PacStatus
    {
        throw new LogicException('QueryStatus will be implemented in Phase 6');
    }

    private function toDomainResult(StampingResult $result): PacStampResult
    {
        return new PacStampResult(
            uuid: $result->uuid(),
            noCertificadoSat: $result->certificateSat(),
            fechaTimbrado: $result->date(),
            selloSat: $result->seal(),
            rfcProvCertif: (string) config('services.finkok.rfc_prov_certif'),
            xmlTimbrado: $result->xml(),
        );
    }
}

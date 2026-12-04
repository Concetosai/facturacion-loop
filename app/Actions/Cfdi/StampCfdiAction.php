<?php

declare(strict_types=1);

namespace App\Actions\Cfdi;

use App\Actions\ValidateCsdExpiryAction;
use App\Data\CfdiDataMapper;
use App\Data\Pac\PacStampRequest;
use App\Enums\CfdiStatus;
use App\Exceptions\Pac\CfdiAlreadyStampedException;
use App\Exceptions\Pac\PacException;
use App\Models\Cfdi;
use App\Services\Pac\Contracts\PacServiceInterface;
use App\Services\Pac\Support\IdempotencyHash;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Orchestrates the end-to-end CFDI stamping pipeline in three isolated phases so
 * the PAC SOAP round-trip is NEVER wrapped in a database transaction:
 *
 *  Phase 1 (short DB tx): validate active CSD, assign folio/fecha/csd_id if not
 *          already set, transition Draft→Pending. Fecha and folio are LOCKED at
 *          first assignment so retries after a failed stamp re-use them.
 *
 *  Phase 2 (no tx):       rebuild the sealed XML, compute the deterministic
 *          idempotency hash, persist both.
 *
 *  Phase 3 (no tx):       invoke PAC stamp; on 307 CfdiAlreadyStamped fall back
 *          to recoverStamped (reliable because the hash is stable across
 *          retries).
 *
 *  Phase 4 (short DB tx): persist TFD fields + final Stamped status.
 *
 * This guarantees that a post-PAC failure never rolls back folio/fecha, and the
 * `invoice_series.lockForUpdate` acquired in Phase 1 is released BEFORE the
 * Finkok round-trip.
 */
final readonly class StampCfdiAction
{
    public function __construct(
        private PacServiceInterface $pac,
        private BuildCfdiXmlAction $buildXml,
        private SealCfdiAction $seal,
        private ValidateCfdiXsdAction $validateXsd,
        private AssignFolioAction $assignFolio,
        private MarkCfdiFailedAction $markFailed,
        private ValidateCsdExpiryAction $validateCsdExpiry,
        private IdempotencyHash $hasher,
        private CfdiDataMapper $mapper,
    ) {}

    public function execute(Cfdi $cfdi): Cfdi
    {
        try {
            $csd = ($this->validateCsdExpiry)();

            // Phase 1: assign folio/fecha/csd_id + transition to Pending (short tx).
            DB::transaction(function () use ($cfdi, $csd): void {
                if ($cfdi->status === CfdiStatus::Stamped) {
                    return;
                }

                if ($cfdi->invoice_serie_id === null) {
                    throw new RuntimeException('El CFDI debe tener una serie asignada antes de timbrar.');
                }

                if ($cfdi->folio === null) {
                    $cfdi->folio = $this->assignFolio->execute($cfdi->invoice_serie_id);
                }

                if ($cfdi->fecha === null) {
                    $cfdi->fecha = Date::now('America/Mexico_City');
                }

                if ($cfdi->csd_id === null) {
                    $cfdi->csd_id = $csd->id;
                }

                $cfdi->status = CfdiStatus::Pending;
                $cfdi->save();
            });

            // Phase 2: build / seal / validate / compute hash (NO transaction).
            $cfdi->loadMissing([
                'emisor.regimenesFiscales',
                'receptor.regimenFiscal',
                'conceptos.impuestos',
                'serie',
                'cfdiRelacionados',
            ]);

            $cfdiData = $this->mapper->toData($cfdi);
            $xml = $this->buildXml->execute($cfdiData);
            $xmlSealed = $this->seal->execute($xml, $csd);
            $this->validateXsd->execute($xmlSealed);

            $cfdi->xml_pre_stamp = $xmlSealed;
            $cfdi->idempotency_hash = $this->hasher->compute($cfdi);
            $cfdi->save();

            // Phase 3: PAC call — MUST be outside any transaction.
            $request = new PacStampRequest(
                xmlPreSellado: $xmlSealed,
                idempotencyHash: $cfdi->idempotency_hash,
                cfdiId: $cfdi->id,
            );

            try {
                $result = $this->pac->stamp($request);
            } catch (CfdiAlreadyStampedException) {
                $result = $this->pac->recoverStamped($request);
            }

            // Phase 4: persist PAC result (short tx).
            DB::transaction(function () use ($cfdi, $result): void {
                $cfdi->uuid = $result->uuid;
                $cfdi->no_certificado_sat = $result->noCertificadoSat;
                $cfdi->fecha_timbrado = $result->fechaTimbrado;
                $cfdi->sello_sat = $result->selloSat;
                $cfdi->rfc_prov_certif = $result->rfcProvCertif;
                $cfdi->xml_stamped = $result->xmlTimbrado;
                $cfdi->status = CfdiStatus::Stamped;
                $cfdi->error_message = null;
                $cfdi->save();
            });

            return $cfdi;
        } catch (PacException $e) {
            // Discard any in-memory dirty attributes from a failed Phase 4 so that
            // markFailed does not accidentally persist uuid/sello_sat alongside
            // the Failed transition.
            if ($cfdi->exists) {
                $cfdi->refresh();
            }

            $this->markFailed->execute($cfdi, $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            // Non-PAC failures (e.g., XSD validation, Phase 4 persistence) — also
            // drop any partial in-memory mutations before recording Failed.
            if ($cfdi->exists) {
                $cfdi->refresh();
            }

            $this->markFailed->execute($cfdi, $e->getMessage());
            throw $e;
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Pac\Finkok;

use App\Exceptions\Pac\CfdiAlreadyStampedException;
use App\Exceptions\Pac\PacCommunicationException;
use Illuminate\Support\Facades\Log;
use PhpCfdi\Finkok\Services\Stamping\StampingAlert;
use PhpCfdi\Finkok\Services\Stamping\StampingResult;

final class FinkokFaultMapper
{
    public function mapOrThrow(StampingResult $result): void
    {
        $this->logNon307Alerts($result);

        if ($result->uuid() !== '') {
            return;
        }

        $alert307 = $result->alerts()->findByErrorCode('307');
        if ($alert307 instanceof StampingAlert || $result->faultCode() === '307') {
            throw new CfdiAlreadyStampedException;
        }

        $code = $result->faultCode() !== '' ? $result->faultCode() : 'unknown';
        $message = $result->faultString() !== '' ? $result->faultString() : 'sin mensaje';

        throw new PacCommunicationException(sprintf('Finkok fault %s: %s', $code, $message));
    }

    private function logNon307Alerts(StampingResult $result): void
    {
        /** @var StampingAlert $alert */
        foreach ($result->alerts() as $alert) {
            if ($alert->errorCode() === '307') {
                continue;
            }

            Log::warning('Finkok alert', [
                'code' => $alert->errorCode(),
                'message' => $alert->message(),
            ]);
        }
    }
}

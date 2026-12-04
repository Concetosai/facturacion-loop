<?php

declare(strict_types=1);

namespace App\Exceptions\Pac;

final class CfdiAlreadyStampedException extends PacException
{
    public function __construct(
        public readonly ?string $uuid = null,
        string $message = 'CFDI ya timbrado (fault 307)',
    ) {
        parent::__construct($message);
    }
}

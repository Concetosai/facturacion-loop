<?php

declare(strict_types=1);

namespace App\Enums;

enum FinkokFaultCode: string
{
    case AlreadyStamped = '307';
    case Unknown = 'unknown';

    public static function tryFromCode(string $code): self
    {
        return self::tryFrom($code) ?? self::Unknown;
    }
}

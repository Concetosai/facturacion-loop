<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CfdiStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Stamped = 'stamped';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Pending => 'warning',
            self::Stamped => 'success',
            self::Failed => 'danger',
            self::Cancelled => 'gray',
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Pending => 'Timbrando',
            self::Stamped => 'Timbrado',
            self::Failed => 'Error',
            self::Cancelled => 'Cancelado',
        };
    }
}

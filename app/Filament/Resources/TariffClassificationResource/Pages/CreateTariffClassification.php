<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffClassificationResource\Pages;

use App\Filament\Resources\TariffClassificationResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

final class CreateTariffClassification extends CreateRecord
{
    #[Override]
    protected static string $resource = TariffClassificationResource::class;
}

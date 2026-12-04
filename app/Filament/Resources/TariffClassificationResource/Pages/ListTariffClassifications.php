<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffClassificationResource\Pages;

use App\Filament\Resources\TariffClassificationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Override;

final class ListTariffClassifications extends ListRecords
{
    #[Override]
    protected static string $resource = TariffClassificationResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

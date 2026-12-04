<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomUnitResource\Pages;

use App\Filament\Resources\CustomUnitResource;
use Filament\Resources\Pages\ListRecords;
use Override;

final class ListCustomUnits extends ListRecords
{
    #[Override]
    protected static string $resource = CustomUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

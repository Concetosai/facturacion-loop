<?php

declare(strict_types=1);

namespace App\Filament\Resources\TariffClassificationResource\Pages;

use App\Filament\Resources\TariffClassificationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Override;

final class EditTariffClassification extends EditRecord
{
    #[Override]
    protected static string $resource = TariffClassificationResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

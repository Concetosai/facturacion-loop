<?php

declare(strict_types=1);

namespace App\Filament\Resources\CfdiResource\Pages;

use App\Filament\Resources\CfdiResource;
use App\Models\Cfdi;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Override;

final class ListCfdis extends ListRecords
{
    #[Override]
    protected static string $resource = CfdiResource::class;

    public function getPollingInterval(): ?string
    {
        return Cfdi::query()->wherePending()->exists() ? '5s' : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nuevo CFDI'),
        ];
    }
}

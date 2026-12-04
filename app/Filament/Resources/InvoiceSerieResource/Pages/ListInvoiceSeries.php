<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvoiceSerieResource\Pages;

use App\Filament\Resources\InvoiceSerieResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Override;

final class ListInvoiceSeries extends ListRecords
{
    #[Override]
    protected static string $resource = InvoiceSerieResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

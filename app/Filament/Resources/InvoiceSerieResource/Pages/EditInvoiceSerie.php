<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvoiceSerieResource\Pages;

use App\Filament\Resources\InvoiceSerieResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Override;

final class EditInvoiceSerie extends EditRecord
{
    #[Override]
    protected static string $resource = InvoiceSerieResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return InvoiceSerieResource::getUrl('index');
    }
}

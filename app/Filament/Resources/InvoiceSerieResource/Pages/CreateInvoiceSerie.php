<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvoiceSerieResource\Pages;

use App\Filament\Resources\InvoiceSerieResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

final class CreateInvoiceSerie extends CreateRecord
{
    #[Override]
    protected static string $resource = InvoiceSerieResource::class;

    protected function getRedirectUrl(): string
    {
        return InvoiceSerieResource::getUrl('index');
    }
}

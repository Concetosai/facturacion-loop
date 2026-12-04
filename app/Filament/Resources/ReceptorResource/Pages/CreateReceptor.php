<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReceptorResource\Pages;

use App\Actions\CreateReceptorAction;
use App\Data\ReceptorData;
use App\Filament\Resources\ReceptorResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

final class CreateReceptor extends CreateRecord
{
    #[Override]
    protected static string $resource = ReceptorResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return resolve(CreateReceptorAction::class)(
            ReceptorData::from($data),
        );
    }

    protected function getRedirectUrl(): string
    {
        return ReceptorResource::getUrl('index');
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReceptorResource\Pages;

use App\Actions\UpdateReceptorAction;
use App\Data\ReceptorData;
use App\Filament\Resources\ReceptorResource;
use App\Models\Receptor;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

final class EditReceptor extends EditRecord
{
    #[Override]
    protected static string $resource = ReceptorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Archivar'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Receptor $record */
        return resolve(UpdateReceptorAction::class)(
            $record,
            ReceptorData::from($data),
        );
    }
}

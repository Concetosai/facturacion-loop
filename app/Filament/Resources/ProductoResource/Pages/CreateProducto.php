<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductoResource\Pages;

use App\Actions\CreateProductoAction;
use App\Data\ProductoData;
use App\Filament\Resources\ProductoResource;
use App\Models\Producto;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

final class CreateProducto extends CreateRecord
{
    #[Override]
    protected static string $resource = ProductoResource::class;

    /**
     * @var array<string, mixed>|null
     */
    private ?array $productoAduanaData = null;

    private bool $isExportable = false;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->isExportable = (bool) ($data['is_exportable'] ?? false);
        /** @var array<string, mixed>|null $productoAduana */
        $productoAduana = $data['productoAduana'] ?? null;
        $this->productoAduanaData = is_array($productoAduana) ? $productoAduana : null;

        unset($data['is_exportable'], $data['productoAduana']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return resolve(CreateProductoAction::class)(
            ProductoData::from($data),
        );
    }

    protected function afterCreate(): void
    {
        if (! $this->isExportable || $this->productoAduanaData === null) {
            return;
        }

        /** @var Producto $record */
        $record = $this->record;

        $record->productoAduana()->updateOrCreate(
            ['producto_id' => $record->id],
            $this->productoAduanaData,
        );
    }
}

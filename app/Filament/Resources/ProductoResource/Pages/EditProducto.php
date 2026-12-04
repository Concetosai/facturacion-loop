<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductoResource\Pages;

use App\Actions\UpdateProductoAction;
use App\Data\ProductoData;
use App\Filament\Resources\ProductoResource;
use App\Models\Producto;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

final class EditProducto extends EditRecord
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
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Producto $record */
        $record = $this->record;
        $aduana = $record->productoAduana;

        if ($aduana !== null) {
            $data['is_exportable'] = true;
            $data['productoAduana'] = [
                'fraccion_arancelaria_code' => $aduana->fraccion_arancelaria_code,
                'unidad_aduana_clave' => $aduana->unidad_aduana_clave,
                'conversion_factor' => $aduana->conversion_factor,
                'marca' => $aduana->marca,
                'modelo' => $aduana->modelo,
                'submodelo' => $aduana->submodelo,
                'notas' => $aduana->notas,
            ];
        } else {
            $data['is_exportable'] = false;
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Archivar'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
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
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Producto $record */
        return resolve(UpdateProductoAction::class)(
            $record,
            ProductoData::from($data),
        );
    }

    protected function afterSave(): void
    {
        /** @var Producto $record */
        $record = $this->record;

        if ($this->isExportable && $this->productoAduanaData !== null) {
            $record->productoAduana()->updateOrCreate(
                ['producto_id' => $record->id],
                $this->productoAduanaData,
            );

            return;
        }

        // Toggle flipped OFF → soft-delete any existing ProductoAduana
        $record->productoAduana?->delete();
    }
}

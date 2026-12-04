<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\CustomUnitResource\Pages\ListCustomUnits;
use App\Models\CustomUnit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Override;
use UnitEnum;

final class CustomUnitResource extends Resource
{
    #[Override]
    protected static ?string $model = CustomUnit::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    #[Override]
    protected static string|UnitEnum|null $navigationGroup = 'Catálogos SAT';

    #[Override]
    protected static ?string $modelLabel = 'Unidad Aduana';

    #[Override]
    protected static ?string $pluralModelLabel = 'Unidades Aduana';

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Clave')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
            ])
            ->defaultSort('code')
            ->paginated([25, 50, 100])
            ->deferLoading();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomUnits::route('/'),
        ];
    }
}

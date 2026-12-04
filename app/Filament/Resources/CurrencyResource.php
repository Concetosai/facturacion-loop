<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\CurrencyResource\Pages\ListCurrencies;
use App\Models\Currency;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Override;
use UnitEnum;

final class CurrencyResource extends Resource
{
    #[Override]
    protected static ?string $model = Currency::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-currency-dollar';

    #[Override]
    protected static string|UnitEnum|null $navigationGroup = 'Catálogos SAT';

    #[Override]
    protected static ?string $modelLabel = 'Moneda';

    #[Override]
    protected static ?string $pluralModelLabel = 'Monedas';

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('clave')
                    ->searchable()
                    ->sortable()
                    ->label('Clave'),
                TextColumn::make('descripcion')
                    ->searchable()
                    ->label('Descripción')
                    ->wrap(),
                TextColumn::make('decimals')
                    ->sortable()
                    ->alignEnd()
                    ->label('Decimales'),
                TextColumn::make('porcentaje_variacion')
                    ->sortable()
                    ->alignEnd()
                    ->suffix('%')
                    ->label('Variación')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('vigencia_inicio')
                    ->date()
                    ->sortable()
                    ->label('Inicio vigencia')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('vigencia_fin')
                    ->date()
                    ->sortable()
                    ->label('Fin vigencia')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('clave')
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCurrencies::route('/'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\InvoiceSerieResource\Pages\CreateInvoiceSerie;
use App\Filament\Resources\InvoiceSerieResource\Pages\EditInvoiceSerie;
use App\Filament\Resources\InvoiceSerieResource\Pages\ListInvoiceSeries;
use App\Models\Emisor;
use App\Models\InvoiceSerie;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Override;
use UnitEnum;

final class InvoiceSerieResource extends Resource
{
    #[Override]
    protected static ?string $model = InvoiceSerie::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-hashtag';

    #[Override]
    protected static string|UnitEnum|null $navigationGroup = 'Facturación';

    #[Override]
    protected static ?string $modelLabel = 'Serie';

    #[Override]
    protected static ?string $pluralModelLabel = 'Series';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('emisor_id')
                    ->label('Emisor')
                    ->relationship('emisor', 'rfc')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->default(fn (): ?int => Emisor::query()->value('id')),
                TextInput::make('codigo')
                    ->label('Código')
                    ->required()
                    ->maxLength(25)
                    ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? mb_strtoupper(mb_trim($state)) : null),
                TextInput::make('siguiente_folio')
                    ->label('Siguiente folio')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1),
                Toggle::make('activo')
                    ->label('Activo')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')
                    ->label('Código')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('siguiente_folio')
                    ->label('Siguiente folio')
                    ->sortable(),
                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),
                TextColumn::make('emisor.rfc')
                    ->label('Emisor')
                    ->toggleable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('codigo');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoiceSeries::route('/'),
            'create' => CreateInvoiceSerie::route('/create'),
            'edit' => EditInvoiceSerie::route('/{record}/edit'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\TariffClassificationResource\Pages\CreateTariffClassification;
use App\Filament\Resources\TariffClassificationResource\Pages\EditTariffClassification;
use App\Filament\Resources\TariffClassificationResource\Pages\ListTariffClassifications;
use App\Models\CustomUnit;
use App\Models\TariffClassification;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;
use UnitEnum;

final class TariffClassificationResource extends Resource
{
    #[Override]
    protected static ?string $model = TariffClassification::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    #[Override]
    protected static string|UnitEnum|null $navigationGroup = 'Catálogos SAT';

    #[Override]
    protected static ?string $modelLabel = 'Fracción Arancelaria';

    #[Override]
    protected static ?string $pluralModelLabel = 'Fracciones Arancelarias';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextInput::make('code')
                    ->label('Fracción')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (?TariffClassification $record): bool => $record instanceof TariffClassification)
                    ->dehydrated(),
                TextInput::make('name')
                    ->label('Descripción')
                    ->required()
                    ->maxLength(255),
                Select::make('custom_unit_code')
                    ->label('Unidad Aduana')
                    ->required()
                    ->searchable()
                    ->getSearchResultsUsing(
                        fn (string $search): array => CustomUnit::query()
                            ->where('code', 'like', sprintf('%%%s%%', $search))
                            ->orWhere('name', 'like', sprintf('%%%s%%', $search))
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn (CustomUnit $unit): array => [
                                $unit->code => sprintf('%s — %s', $unit->code, $unit->name),
                            ])
                            ->all()
                    )
                    ->getOptionLabelUsing(function (?string $value): ?string {
                        if ($value === null) {
                            return null;
                        }

                        /** @var ?string $name */
                        $name = CustomUnit::query()
                            ->where('code', $value)
                            ->value('name');

                        return $name !== null ? sprintf('%s — %s', $value, $name) : $value;
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Fracción')
                    ->searchable(query: self::scoutSearch(...))
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Descripción')
                    ->sortable()
                    ->wrap()
                    ->limit(80),
                TextColumn::make('customUnit.name')
                    ->label('Unidad Aduana')
                    ->limit(40),
                TextColumn::make('created_at')
                    ->label('Fecha de registro')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('code')
            ->paginated([25, 50, 100])
            ->deferLoading();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTariffClassifications::route('/'),
            'create' => CreateTariffClassification::route('/create'),
            'edit' => EditTariffClassification::route('/{record}/edit'),
        ];
    }

    /**
     * Scout-powered search. Routes the Filament table search box through Typesense
     * instead of running Eloquent LIKE queries against 11,500+ tariff rows.
     *
     * @param  Builder<TariffClassification>  $query
     * @return Builder<TariffClassification>
     */
    private static function scoutSearch(Builder $query, string $search): Builder
    {
        /** @var array<int, string> $codes */
        $codes = TariffClassification::search($search)
            ->take(500)
            ->keys()
            ->all();

        if ($codes === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('code', $codes);
    }
}

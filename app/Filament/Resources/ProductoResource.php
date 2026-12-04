<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\ProductoResource\Pages\CreateProducto;
use App\Filament\Resources\ProductoResource\Pages\EditProducto;
use App\Filament\Resources\ProductoResource\Pages\ListProductos;
use App\Models\ClaveProdServ;
use App\Models\ClaveUnidad;
use App\Models\CustomUnit;
use App\Models\Impuesto;
use App\Models\ObjetoImp;
use App\Models\Producto;
use App\Models\ProductoImpuesto;
use App\Models\TariffClassification;
use App\Models\TasaOCuota;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Override;
use UnitEnum;

final class ProductoResource extends Resource
{
    protected static ?string $model = Producto::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|UnitEnum|null $navigationGroup = 'Entidades';

    protected static ?string $modelLabel = 'Producto / Servicio';

    protected static ?string $pluralModelLabel = 'Productos / Servicios';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Datos del Producto')
                    ->schema([
                        Select::make('clave_prod_serv')
                            ->label('Clave Producto/Servicio SAT')
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search): array {
                                $term = '%'.$search.'%';

                                return ClaveProdServ::query()
                                    ->select(['clave', 'descripcion'])
                                    ->where(function ($query) use ($term): void {
                                        $query->where('clave', 'like', $term)
                                            ->orWhere('descripcion', 'like', $term)
                                            ->orWhere('palabras_similares', 'like', $term);
                                    })
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(fn (ClaveProdServ $item): array => [
                                        $item->clave => $item->clave.' — '.$item->descripcion,
                                    ])
                                    ->all();
                            })
                            ->getOptionLabelUsing(function (?string $value): ?string {
                                if ($value === null) {
                                    return null;
                                }

                                /** @var ?string $descripcion */
                                $descripcion = ClaveProdServ::query()
                                    ->where('clave', $value)
                                    ->value('descripcion');

                                return $descripcion !== null ? sprintf('%s — %s', $value, $descripcion) : $value;
                            })
                            ->required(),
                        Select::make('clave_unidad')
                            ->label('Clave Unidad SAT')
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search): array {
                                $term = '%'.$search.'%';

                                return ClaveUnidad::query()
                                    ->select(['clave', 'nombre'])
                                    ->where(function ($query) use ($term): void {
                                        $query->where('clave', 'like', $term)
                                            ->orWhere('nombre', 'like', $term)
                                            ->orWhere('descripcion', 'like', $term);
                                    })
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(fn (ClaveUnidad $item): array => [
                                        $item->clave => $item->clave.' — '.$item->nombre,
                                    ])
                                    ->all();
                            })
                            ->getOptionLabelUsing(function (?string $value): ?string {
                                if ($value === null) {
                                    return null;
                                }

                                /** @var ?string $nombre */
                                $nombre = ClaveUnidad::query()
                                    ->where('clave', $value)
                                    ->value('nombre');

                                return $nombre !== null ? sprintf('%s — %s', $value, $nombre) : $value;
                            })
                            ->required(),
                        TextInput::make('descripcion')
                            ->label('Descripción')
                            ->required()
                            ->maxLength(1000),
                        TextInput::make('precio_unitario')
                            ->label('Precio Unitario')
                            ->required()
                            ->numeric()
                            ->step(0.000001)
                            ->minValue(0)
                            ->prefix('$'),
                        Select::make('objeto_imp_clave')
                            ->label('Objeto de Impuesto')
                            ->options(ObjetoImp::query()->pluck('descripcion', 'clave'))
                            ->required(),
                    ]),
                Toggle::make('is_exportable')
                    ->label('Es exportable (CCE 2.0)')
                    ->live()
                    ->afterStateHydrated(function (Toggle $component, ?Producto $record): void {
                        $component->state($record?->productoAduana()->exists() ?? false);
                    }),
                Section::make('Comercio Exterior')
                    ->description('Datos maestros para Complemento Comercio Exterior 2.0')
                    ->visible(fn (Get $get): bool => (bool) $get('is_exportable'))
                    ->schema([
                        Select::make('productoAduana.fraccion_arancelaria_code')
                            ->label('Fracción Arancelaria')
                            ->searchable()
                            ->getSearchResultsUsing(
                                fn (string $search): array => TariffClassification::search($search)
                                    ->take(50)
                                    ->get()
                                    ->mapWithKeys(fn (TariffClassification $t): array => [$t->code => $t->code.' — '.$t->name])
                                    ->all()
                            )
                            ->getOptionLabelUsing(function (?string $value): ?string {
                                if ($value === null) {
                                    return null;
                                }

                                /** @var ?string $name */
                                $name = TariffClassification::query()->where('code', $value)->value('name');

                                return $name !== null ? sprintf('%s — %s', $value, $name) : $value;
                            })
                            ->required(),
                        Select::make('productoAduana.unidad_aduana_clave')
                            ->label('Unidad Aduana')
                            ->searchable()
                            ->getSearchResultsUsing(
                                fn (string $search): array => CustomUnit::search($search)
                                    ->take(50)
                                    ->get()
                                    ->mapWithKeys(fn (CustomUnit $u): array => [$u->code => $u->code.' — '.$u->name])
                                    ->all()
                            )
                            ->getOptionLabelUsing(function (?string $value): ?string {
                                if ($value === null) {
                                    return null;
                                }

                                /** @var ?string $name */
                                $name = CustomUnit::query()->where('code', $value)->value('name');

                                return $name !== null ? sprintf('%s — %s', $value, $name) : $value;
                            })
                            ->required(),
                        TextInput::make('productoAduana.conversion_factor')
                            ->label('Factor de conversión')
                            ->numeric()
                            ->step(0.000001)
                            ->default('1.000000')
                            ->required(),
                        TextInput::make('productoAduana.marca')
                            ->label('Marca')
                            ->maxLength(255),
                        TextInput::make('productoAduana.modelo')
                            ->label('Modelo')
                            ->maxLength(255),
                        TextInput::make('productoAduana.submodelo')
                            ->label('Submodelo')
                            ->maxLength(255),
                        Textarea::make('productoAduana.notas')
                            ->label('Notas internas')
                            ->rows(3),
                    ]),
                Section::make('Configuración de Impuestos')
                    ->schema([
                        Repeater::make('impuestos')
                            ->relationship('impuestos')
                            ->schema([
                                Select::make('impuesto_clave')
                                    ->label('Impuesto')
                                    ->options(Impuesto::query()->pluck('descripcion', 'clave'))
                                    ->required()
                                    ->live(),
                                Select::make('tipo_factor')
                                    ->label('Tipo Factor')
                                    ->options([
                                        'Tasa' => 'Tasa',
                                        'Cuota' => 'Cuota',
                                        'Exento' => 'Exento',
                                    ])
                                    ->required()
                                    ->live(),
                                Select::make('tasa_o_cuota_id')
                                    ->label('Tasa o Cuota')
                                    ->options(function (Get $get): array {
                                        $query = TasaOCuota::query();

                                        if ($get('impuesto_clave')) {
                                            $query->where('impuesto', $get('impuesto_clave'));
                                        }

                                        if ($get('tipo_factor')) {
                                            $query->where('factor', $get('tipo_factor'));
                                        }

                                        return $query->get()
                                            ->mapWithKeys(fn (TasaOCuota $t): array => [
                                                $t->id => $t->valor_maximo,
                                            ])
                                            ->all();
                                    })
                                    ->required(),
                                Toggle::make('es_retencion')
                                    ->label('¿Es retención?')
                                    ->default(false),
                            ])
                            ->defaultItems(0)
                            ->addActionLabel('Agregar impuesto')
                            ->columns(4)
                            ->hintAction(
                                Action::make('plantilla')
                                    ->label('Aplicar plantilla')
                                    ->icon('heroicon-o-document-duplicate')
                                    ->form([
                                        Select::make('template')
                                            ->label('Plantilla de impuestos')
                                            ->options([
                                                'iva16' => 'Solo IVA 16%',
                                                'iva16_isr10' => 'IVA 16% + ISR 10% retención',
                                                'exento' => 'Exento',
                                                'iva0' => 'IVA 0%',
                                            ])
                                            ->required(),
                                    ])
                                    ->action(function (array $data, Set $set): void {
                                        /** @var string $template */
                                        $template = $data['template'];
                                        $set('impuestos', self::getTaxTemplate($template));
                                    })
                            ),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('clave_prod_serv')
                    ->label('Clave SAT')
                    ->sortable(),
                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->sortable()
                    ->limit(60),
                TextColumn::make('claveUnidad.nombre')
                    ->label('Unidad')
                    ->limit(30),
                TextColumn::make('precio_unitario')
                    ->label('Precio Unitario')
                    ->money('MXN')
                    ->sortable(),
                TextColumn::make('objetoImp.descripcion')
                    ->label('Objeto Imp.')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('impuestos_label')
                    ->label('Impuestos')
                    ->state(fn (Producto $record): array => $record->impuestos->map(function (ProductoImpuesto $imp): string {
                        $tasa = $imp->tasaOCuota;
                        $porcentaje = $tasa ? mb_rtrim(mb_rtrim(number_format((float) $tasa->valor_maximo * 100, 2), '0'), '.').'%' : '';
                        $nombre = $imp->impuesto->descripcion ?? $imp->impuesto_clave;
                        $sufijo = $imp->es_retencion ? ' RET' : '';

                        return sprintf('%s %s%s', $porcentaje, $nombre, $sufijo);
                    })->all())
                    ->badge(),
                IconColumn::make('exportable')
                    ->label('Exportable')
                    ->boolean()
                    ->state(fn (Producto $record): bool => $record->productoAduana()->exists()),
                TextColumn::make('created_at')
                    ->label('Fecha de registro')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->label('Archivar'),
                RestoreAction::make(),
                ForceDeleteAction::make()->label('Eliminar permanentemente'),
            ])
            ->filters([
                TrashedFilter::make(),
                TernaryFilter::make('exportable')
                    ->label('Exportable')
                    ->placeholder('Todos')
                    ->trueLabel('Solo exportables')
                    ->falseLabel('No exportables')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('productoAduana'),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('productoAduana'),
                    ),
            ])
            ->defaultSort('descripcion')
            ->paginated([10, 25, 50])
            ->searchable()
            ->searchUsing(fn (Builder $query, string $search): Builder => $query->whereKey(
                Producto::search($search)->keys()
            ));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductos::route('/'),
            'create' => CreateProducto::route('/create'),
            'edit' => EditProducto::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['impuestos.tasaOCuota', 'impuestos.impuesto', 'productoAduana'])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    /**
     * Returns tax line arrays for preset templates.
     *
     * tasa_o_cuota_id values are resolved at runtime from the database to avoid
     * hardcoding auto-increment IDs that depend on seeder order.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function getTaxTemplate(string $template): array
    {
        return match ($template) {
            'iva16' => [
                [
                    'impuesto_clave' => '002',
                    'tipo_factor' => 'Tasa',
                    'tasa_o_cuota_id' => TasaOCuota::query()
                        ->where('impuesto', '002')
                        ->where('factor', 'Tasa')
                        ->where('valor_maximo', '0.160000')
                        ->where('traslado', true)
                        ->value('id'),
                    'es_retencion' => false,
                ],
            ],
            'iva16_isr10' => [
                [
                    'impuesto_clave' => '002',
                    'tipo_factor' => 'Tasa',
                    'tasa_o_cuota_id' => TasaOCuota::query()
                        ->where('impuesto', '002')
                        ->where('factor', 'Tasa')
                        ->where('valor_maximo', '0.160000')
                        ->where('traslado', true)
                        ->value('id'),
                    'es_retencion' => false,
                ],
                [
                    'impuesto_clave' => '001',
                    'tipo_factor' => 'Tasa',
                    'tasa_o_cuota_id' => TasaOCuota::query()
                        ->where('impuesto', '001')
                        ->where('factor', 'Tasa')
                        ->where('valor_maximo', '0.100000')
                        ->where('retencion', true)
                        ->value('id'),
                    'es_retencion' => true,
                ],
            ],
            'exento' => [
                [
                    'impuesto_clave' => '002',
                    'tipo_factor' => 'Exento',
                    'tasa_o_cuota_id' => TasaOCuota::query()
                        ->where('impuesto', '002')
                        ->where('factor', 'Exento')
                        ->value('id'),
                    'es_retencion' => false,
                ],
            ],
            'iva0' => [
                [
                    'impuesto_clave' => '002',
                    'tipo_factor' => 'Tasa',
                    'tasa_o_cuota_id' => TasaOCuota::query()
                        ->where('impuesto', '002')
                        ->where('factor', 'Tasa')
                        ->where('valor_maximo', '0.000000')
                        ->where('traslado', true)
                        ->value('id'),
                    'es_retencion' => false,
                ],
            ],
            default => [],
        };
    }
}

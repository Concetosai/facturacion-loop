<?php

declare(strict_types=1);

namespace App\Filament\Resources\CfdiResource\Pages;

use App\Filament\Resources\CfdiResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Override;

final class ViewCfdi extends ViewRecord
{
    #[Override]
    protected static string $resource = CfdiResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Estado del CFDI')
                    ->schema([
                        TextEntry::make('status')
                            ->label('Estado')
                            ->badge(),
                        TextEntry::make('uuid')
                            ->label('UUID'),
                        TextEntry::make('folio')
                            ->label('Folio'),
                        TextEntry::make('fecha')
                            ->label('Fecha')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('fecha_timbrado')
                            ->label('Fecha de timbrado')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('no_certificado_sat')
                            ->label('No. certificado SAT'),
                    ])
                    ->columns(2),
                Section::make('Totales')
                    ->schema([
                        TextEntry::make('subtotal')->label('Subtotal')->money('MXN'),
                        TextEntry::make('descuento')->label('Descuento')->money('MXN'),
                        TextEntry::make('total_traslados')->label('Total traslados')->money('MXN'),
                        TextEntry::make('total_retenciones')->label('Total retenciones')->money('MXN'),
                        TextEntry::make('total')->label('Total')->money('MXN'),
                    ])
                    ->columns(3),
            ]);
    }
}

<?php

declare(strict_types=1);

use App\Filament\Resources\InvoiceSerieResource\Pages\CreateInvoiceSerie;
use App\Filament\Resources\InvoiceSerieResource\Pages\ListInvoiceSeries;
use App\Models\Emisor;
use App\Models\InvoiceSerie;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

it('admin creates a new InvoiceSerie', function (): void {
    $emisor = Emisor::factory()->create();

    Livewire::test(CreateInvoiceSerie::class)
        ->fillForm([
            'emisor_id' => $emisor->id,
            'codigo' => 'B',
            'siguiente_folio' => 1,
            'activo' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas(InvoiceSerie::class, [
        'emisor_id' => $emisor->id,
        'codigo' => 'B',
        'siguiente_folio' => 1,
        'activo' => true,
    ]);
});

it('admin lists InvoiceSeries', function (): void {
    $series = InvoiceSerie::factory()->count(3)->create();

    Livewire::test(ListInvoiceSeries::class)
        ->assertCanSeeTableRecords($series);
});

<?php

declare(strict_types=1);

use App\Filament\Resources\TariffClassificationResource\Pages\CreateTariffClassification;
use App\Filament\Resources\TariffClassificationResource\Pages\EditTariffClassification;
use App\Filament\Resources\TariffClassificationResource\Pages\ListTariffClassifications;
use App\Models\CustomUnit;
use App\Models\TariffClassification;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

it('renders the list page', function (): void {
    Livewire::test(ListTariffClassifications::class)
        ->assertSuccessful();
});

it('lists existing tariff classifications', function (): void {
    $records = TariffClassification::factory()->count(3)->create();

    Livewire::test(ListTariffClassifications::class)
        ->loadTable()
        ->assertCanSeeTableRecords($records);
});

it('can search by code', function (): void {
    $match = TariffClassification::factory()->create(['code' => '01011001']);
    $other = TariffClassification::factory()->create(['code' => '99999999']);

    Livewire::test(ListTariffClassifications::class)
        ->loadTable()
        ->searchTable('01011001')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
});

it('can search by name', function (): void {
    $match = TariffClassification::factory()->create(['name' => 'Caballos reproductores']);
    $other = TariffClassification::factory()->create(['name' => 'Bovinos en pie']);

    Livewire::test(ListTariffClassifications::class)
        ->loadTable()
        ->searchTable('Caballos')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
});

it('can create a tariff classification', function (): void {
    $unit = CustomUnit::factory()->create();

    Livewire::test(CreateTariffClassification::class)
        ->fillForm([
            'code' => '01011001',
            'name' => 'Caballos reproductores de raza pura',
            'custom_unit_code' => $unit->code,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas(TariffClassification::class, [
        'code' => '01011001',
        'name' => 'Caballos reproductores de raza pura',
        'custom_unit_code' => $unit->code,
    ]);
});

it('validates required fields on create', function (): void {
    Livewire::test(CreateTariffClassification::class)
        ->fillForm([
            'code' => null,
            'name' => null,
            'custom_unit_code' => null,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'code' => 'required',
            'name' => 'required',
            'custom_unit_code' => 'required',
        ]);
});

it('rejects duplicate code on create', function (): void {
    TariffClassification::factory()->create(['code' => '01011001']);
    $unit = CustomUnit::factory()->create();

    Livewire::test(CreateTariffClassification::class)
        ->fillForm([
            'code' => '01011001',
            'name' => 'Duplicate attempt',
            'custom_unit_code' => $unit->code,
        ])
        ->call('create')
        ->assertHasFormErrors(['code' => 'unique']);
});

it('disables code on edit', function (): void {
    $record = TariffClassification::factory()->create();

    Livewire::test(EditTariffClassification::class, ['record' => $record->getKey()])
        ->assertFormFieldIsDisabled('code');
});

it('can update name and custom_unit_code', function (): void {
    $record = TariffClassification::factory()->create();
    $newUnit = CustomUnit::factory()->create();

    Livewire::test(EditTariffClassification::class, ['record' => $record->getKey()])
        ->fillForm([
            'name' => 'Descripción actualizada',
            'custom_unit_code' => $newUnit->code,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas(TariffClassification::class, [
        'code' => $record->code,
        'name' => 'Descripción actualizada',
        'custom_unit_code' => $newUnit->code,
    ]);
});

it('can delete a tariff classification', function (): void {
    $record = TariffClassification::factory()->create();

    Livewire::test(EditTariffClassification::class, ['record' => $record->getKey()])
        ->callAction(DeleteAction::class);

    assertDatabaseMissing(TariffClassification::class, [
        'code' => $record->code,
    ]);
});

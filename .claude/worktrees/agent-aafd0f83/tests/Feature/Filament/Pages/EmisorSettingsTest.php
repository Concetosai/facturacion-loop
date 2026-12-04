<?php

declare(strict_types=1);

use App\Filament\Pages\EmisorSettings;
use App\Models\Emisor;
use App\Models\RegimenFiscal;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

it('can render the emisor settings page', function (): void {
    Emisor::factory()->create();

    Livewire::test(EmisorSettings::class)
        ->assertSuccessful();
});

it('loads existing emisor data into the form', function (): void {
    $emisor = Emisor::factory()->create([
        'rfc' => 'XAXX010101000',
        'razon_social' => 'Test Company',
        'domicilio_fiscal_cp' => '06600',
    ]);

    Livewire::test(EmisorSettings::class)
        ->assertFormSet([
            'rfc' => $emisor->rfc,
            'razon_social' => $emisor->razon_social,
            'domicilio_fiscal_cp' => $emisor->domicilio_fiscal_cp,
        ]);
});

it('can save emisor data using EmisorData DTO', function (): void {
    $emisor = Emisor::factory()->create();
    $regimen = RegimenFiscal::factory()->create();

    Livewire::test(EmisorSettings::class)
        ->fillForm([
            'rfc' => 'BBB010101BBB',
            'razon_social' => 'Nueva Empresa',
            'domicilio_fiscal_cp' => '44100',
            'regimenes' => [$regimen->clave],
        ])
        ->call('save')
        ->assertNotified();

    $emisor->refresh();
    expect($emisor->rfc)->toBe('BBB010101BBB')
        ->and($emisor->razon_social)->toBe('Nueva Empresa')
        ->and($emisor->domicilio_fiscal_cp)->toBe('44100')
        ->and($emisor->regimenesFiscales()->pluck('clave')->all())->toBe([$regimen->clave]);
});

it('validates required fields', function (): void {
    Emisor::factory()->create();

    Livewire::test(EmisorSettings::class)
        ->fillForm([
            'rfc' => null,
            'razon_social' => null,
            'domicilio_fiscal_cp' => null,
            'regimenes' => [],
        ])
        ->call('save')
        ->assertHasFormErrors([
            'rfc' => 'required',
            'razon_social' => 'required',
            'domicilio_fiscal_cp' => 'required',
            'regimenes' => 'required',
        ]);
});

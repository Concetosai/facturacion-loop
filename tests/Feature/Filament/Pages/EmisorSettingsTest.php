<?php

declare(strict_types=1);

use App\Filament\Pages\EmisorSettings;
use App\Models\Emisor;
use App\Models\RegimenFiscal;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Storage;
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

it('hydrates logo_path string state into file upload array on mount', function (): void {
    Storage::disk('local')->put('emisor/existing-logo.jpg', 'fake-image-bytes');

    Emisor::factory()->create([
        'logo_path' => 'emisor/existing-logo.jpg',
    ]);

    $component = Livewire::test(EmisorSettings::class);

    $fileUpload = $component->instance()
        ->form
        ->getComponent(fn ($component): bool => $component instanceof FileUpload);

    expect($fileUpload)->not->toBeNull();

    $rawState = $fileUpload->getRawState();

    expect($rawState)->toBeArray()
        ->and($rawState)->toContain('emisor/existing-logo.jpg');

    Storage::disk('local')->delete('emisor/existing-logo.jpg');
});

it('does not crash getUploadedFiles when logo_path is stored as a string', function (): void {
    Storage::disk('local')->put('emisor/regression-logo.jpg', 'fake-image-bytes');

    Emisor::factory()->create([
        'logo_path' => 'emisor/regression-logo.jpg',
    ]);

    $component = Livewire::test(EmisorSettings::class);

    $fileUpload = $component->instance()
        ->form
        ->getComponent(fn ($component): bool => $component instanceof FileUpload);

    expect($fileUpload)->not->toBeNull();

    $files = $component->instance()
        ->callSchemaComponentMethod($fileUpload->getKey(), 'getUploadedFiles');

    expect($files)->toBeArray()
        ->and(collect($files)->pluck('name'))->toContain('regression-logo.jpg');

    Storage::disk('local')->delete('emisor/regression-logo.jpg');
});

it('returns empty uploaded files when logo_path file is missing from disk', function (): void {
    Emisor::factory()->create([
        'logo_path' => 'emisor/missing-logo.jpg',
    ]);

    $component = Livewire::test(EmisorSettings::class);

    $fileUpload = $component->instance()
        ->form
        ->getComponent(fn ($component): bool => $component instanceof FileUpload);

    $files = $component->instance()
        ->callSchemaComponentMethod($fileUpload->getKey(), 'getUploadedFiles');

    expect($files)->toBeArray()
        ->and($files)->toBeEmpty();
});

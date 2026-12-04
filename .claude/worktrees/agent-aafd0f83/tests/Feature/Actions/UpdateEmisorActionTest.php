<?php

declare(strict_types=1);

use App\Actions\UpdateEmisorAction;
use App\Data\EmisorData;
use App\Models\Emisor;
use App\Models\RegimenFiscal;

it('updates emisor data from DTO', function (): void {
    Emisor::factory()->create();

    $data = new EmisorData(
        rfc: 'AAA010101AAA',
        razon_social: 'Empresa Test SA de CV',
        domicilio_fiscal_cp: '06600',
        logo_path: null,
        regimenes: [],
    );

    $emisor = resolve(UpdateEmisorAction::class)($data);

    expect($emisor->rfc)->toBe('AAA010101AAA')
        ->and($emisor->razon_social)->toBe('Empresa Test SA de CV')
        ->and($emisor->domicilio_fiscal_cp)->toBe('06600');
});

it('syncs regimenes fiscales', function (): void {
    Emisor::factory()->create();
    $regimen = RegimenFiscal::factory()->create();

    $data = new EmisorData(
        rfc: 'AAA010101AAA',
        razon_social: 'Empresa Test',
        domicilio_fiscal_cp: '06600',
        logo_path: null,
        regimenes: [$regimen->clave],
    );

    $emisor = resolve(UpdateEmisorAction::class)($data);

    expect($emisor->regimenesFiscales)->toHaveCount(1)
        ->and($emisor->regimenesFiscales->first()->clave)->toBe($regimen->clave);
});

it('replaces regimenes on subsequent updates', function (): void {
    $emisor = Emisor::factory()->create();
    $regimen1 = RegimenFiscal::factory()->create();
    $regimen2 = RegimenFiscal::factory()->create();

    $emisor->regimenesFiscales()->attach($regimen1->clave);

    $data = new EmisorData(
        rfc: $emisor->rfc,
        razon_social: $emisor->razon_social,
        domicilio_fiscal_cp: $emisor->domicilio_fiscal_cp,
        logo_path: null,
        regimenes: [$regimen2->clave],
    );

    $result = resolve(UpdateEmisorAction::class)($data);

    expect($result->regimenesFiscales)->toHaveCount(1)
        ->and($result->regimenesFiscales->first()->clave)->toBe($regimen2->clave);
});

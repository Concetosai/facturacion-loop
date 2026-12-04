<?php

declare(strict_types=1);

use App\Actions\UpdateReceptorAction;
use App\Data\ReceptorData;
use App\Models\Receptor;
use App\Models\RegimenFiscal;
use App\Models\UsoCfdi;

it('updates a receptor from DTO', function (): void {
    $regimen = RegimenFiscal::factory()->create(['clave' => '601']);
    $usoCfdi = UsoCfdi::factory()->create(['clave' => 'G03']);

    $receptor = Receptor::factory()->create([
        'nombre_fiscal' => 'Original',
    ]);

    $data = new ReceptorData(
        rfc: $receptor->rfc,
        nombre_fiscal: 'Actualizado SA de CV',
        domicilio_fiscal_cp: '06600',
        regimen_fiscal_clave: '601',
        uso_cfdi_clave: 'G03',
    );

    $result = resolve(UpdateReceptorAction::class)($receptor, $data);

    expect($result->nombre_fiscal)->toBe('Actualizado SA de CV')
        ->and($result->domicilio_fiscal_cp)->toBe('06600')
        ->and($result->regimen_fiscal_clave)->toBe('601')
        ->and($result->uso_cfdi_clave)->toBe('G03');
});

it('can set nullable fields to null on update', function (): void {
    $regimen = RegimenFiscal::factory()->create(['clave' => '601']);
    $usoCfdi = UsoCfdi::factory()->create(['clave' => 'G03']);

    $receptor = Receptor::factory()->create([
        'regimen_fiscal_clave' => '601',
        'uso_cfdi_clave' => 'G03',
    ]);

    $data = new ReceptorData(
        rfc: $receptor->rfc,
        nombre_fiscal: $receptor->nombre_fiscal,
        domicilio_fiscal_cp: $receptor->domicilio_fiscal_cp,
        regimen_fiscal_clave: null,
        uso_cfdi_clave: null,
    );

    $result = resolve(UpdateReceptorAction::class)($receptor, $data);

    expect($result->regimen_fiscal_clave)->toBeNull()
        ->and($result->uso_cfdi_clave)->toBeNull();
});

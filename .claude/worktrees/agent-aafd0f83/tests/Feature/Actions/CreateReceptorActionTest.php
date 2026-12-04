<?php

declare(strict_types=1);

use App\Actions\CreateReceptorAction;
use App\Data\ReceptorData;
use App\Models\Receptor;
use App\Models\RegimenFiscal;
use App\Models\UsoCfdi;

it('creates a receptor from DTO', function (): void {
    RegimenFiscal::factory()->create(['clave' => '616']);
    UsoCfdi::factory()->create(['clave' => 'S01']);

    $data = new ReceptorData(
        rfc: 'XAXX010101000',
        nombre_fiscal: 'PUBLICO EN GENERAL',
        domicilio_fiscal_cp: '06600',
        regimen_fiscal_clave: '616',
        uso_cfdi_clave: 'S01',
    );

    $receptor = resolve(CreateReceptorAction::class)($data);

    expect($receptor)->toBeInstanceOf(Receptor::class)
        ->and($receptor->rfc)->toBe('XAXX010101000')
        ->and($receptor->nombre_fiscal)->toBe('PUBLICO EN GENERAL')
        ->and($receptor->domicilio_fiscal_cp)->toBe('06600')
        ->and($receptor->regimen_fiscal_clave)->toBe('616')
        ->and($receptor->uso_cfdi_clave)->toBe('S01');
});

it('creates a receptor with nullable fields', function (): void {
    $data = new ReceptorData(
        rfc: 'ABC123456AB1',
        nombre_fiscal: 'Empresa Test SA',
        domicilio_fiscal_cp: '01000',
        regimen_fiscal_clave: null,
        uso_cfdi_clave: null,
    );

    $receptor = resolve(CreateReceptorAction::class)($data);

    expect($receptor->regimen_fiscal_clave)->toBeNull()
        ->and($receptor->uso_cfdi_clave)->toBeNull();
});

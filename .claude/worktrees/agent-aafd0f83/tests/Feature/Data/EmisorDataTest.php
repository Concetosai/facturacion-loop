<?php

declare(strict_types=1);

use App\Data\EmisorData;

it('can be created from an array', function (): void {
    $data = EmisorData::from([
        'rfc' => 'AAA010101AAA',
        'razon_social' => 'Mi Empresa SA de CV',
        'domicilio_fiscal_cp' => '06600',
        'logo_path' => 'emisor/logo.png',
        'regimenes' => ['601', '612'],
    ]);

    expect($data->rfc)->toBe('AAA010101AAA')
        ->and($data->razon_social)->toBe('Mi Empresa SA de CV')
        ->and($data->domicilio_fiscal_cp)->toBe('06600')
        ->and($data->logo_path)->toBe('emisor/logo.png')
        ->and($data->regimenes)->toBe(['601', '612']);
});

it('accepts null logo_path', function (): void {
    $data = EmisorData::from([
        'rfc' => 'AAA010101AAA',
        'razon_social' => 'Mi Empresa SA de CV',
        'domicilio_fiscal_cp' => '06600',
        'logo_path' => null,
        'regimenes' => [],
    ]);

    expect($data->logo_path)->toBeNull()
        ->and($data->regimenes)->toBe([]);
});

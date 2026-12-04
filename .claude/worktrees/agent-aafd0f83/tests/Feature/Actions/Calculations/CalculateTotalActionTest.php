<?php

declare(strict_types=1);

use App\Actions\Calculations\CalculateTotalAction;
use App\Data\TaxLineData;

test('calculates total without taxes', function (): void {
    $result = resolve(CalculateTotalAction::class)->execute('100.00', []);

    expect($result->subtotal)->toBe('100.00')
        ->and($result->total_traslados)->toBe('0.00')
        ->and($result->total_retenciones)->toBe('0.00')
        ->and($result->total)->toBe('100.00');
});

test('calculates total with IVA 16%', function (): void {
    $taxes = [
        new TaxLineData(impuesto: 'IVA', tasa_o_cuota: '0.1600'),
    ];

    $result = resolve(CalculateTotalAction::class)->execute('100.00', $taxes);

    expect($result->subtotal)->toBe('100.00')
        ->and($result->total_traslados)->toBe('16.00')
        ->and($result->total_retenciones)->toBe('0.00')
        ->and($result->total)->toBe('116.00');
});

test('calculates total with traslado and retencion', function (): void {
    $taxes = [
        new TaxLineData(impuesto: 'IVA', tasa_o_cuota: '0.1600'),
        new TaxLineData(impuesto: 'ISR', tasa_o_cuota: '0.1000', es_retencion: true),
    ];

    $result = resolve(CalculateTotalAction::class)->execute('100.00', $taxes);

    expect($result->subtotal)->toBe('100.00')
        ->and($result->total_traslados)->toBe('16.00')
        ->and($result->total_retenciones)->toBe('10.00')
        ->and($result->total)->toBe('106.00');
});

test('calculates total with only retenciones', function (): void {
    $taxes = [
        new TaxLineData(impuesto: 'ISR', tasa_o_cuota: '0.1000', es_retencion: true),
        new TaxLineData(impuesto: 'IVA', tasa_o_cuota: '0.1066', es_retencion: true),
    ];

    $result = resolve(CalculateTotalAction::class)->execute('100.00', $taxes);

    expect($result->subtotal)->toBe('100.00')
        ->and($result->total_traslados)->toBe('0.00')
        ->and($result->total_retenciones)->toBe('20.66')
        ->and($result->total)->toBe('79.34');
});

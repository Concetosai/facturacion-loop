<?php

declare(strict_types=1);

use App\Actions\Calculations\CalculateTaxesAction;
use App\Data\TaxLineData;

test('returns zeros when no taxes are provided', function (): void {
    $result = resolve(CalculateTaxesAction::class)->execute('100.00', []);

    expect($result->total_traslados)->toBe('0.00')
        ->and($result->total_retenciones)->toBe('0.00');
});

test('calculates IVA 16% as traslado', function (): void {
    $taxes = [
        new TaxLineData(impuesto: 'IVA', tasa_o_cuota: '0.1600'),
    ];

    $result = resolve(CalculateTaxesAction::class)->execute('100.00', $taxes);

    expect($result->total_traslados)->toBe('16.00')
        ->and($result->total_retenciones)->toBe('0.00');
});

test('calculates ISR retention', function (): void {
    $taxes = [
        new TaxLineData(impuesto: 'ISR', tasa_o_cuota: '0.1000', es_retencion: true),
    ];

    $result = resolve(CalculateTaxesAction::class)->execute('100.00', $taxes);

    expect($result->total_traslados)->toBe('0.00')
        ->and($result->total_retenciones)->toBe('10.00');
});

test('calculates IVA traslado and ISR retention together', function (): void {
    $taxes = [
        new TaxLineData(impuesto: 'IVA', tasa_o_cuota: '0.1600'),
        new TaxLineData(impuesto: 'ISR', tasa_o_cuota: '0.1000', es_retencion: true),
    ];

    $result = resolve(CalculateTaxesAction::class)->execute('100.00', $taxes);

    expect($result->total_traslados)->toBe('16.00')
        ->and($result->total_retenciones)->toBe('10.00');
});

test('calculates multiple traslados', function (): void {
    $taxes = [
        new TaxLineData(impuesto: 'IVA', tasa_o_cuota: '0.1600'),
        new TaxLineData(impuesto: 'IEPS', tasa_o_cuota: '0.0800'),
    ];

    $result = resolve(CalculateTaxesAction::class)->execute('100.00', $taxes);

    expect($result->total_traslados)->toBe('24.00')
        ->and($result->total_retenciones)->toBe('0.00');
});

test('calculates multiple retenciones', function (): void {
    $taxes = [
        new TaxLineData(impuesto: 'ISR', tasa_o_cuota: '0.1000', es_retencion: true),
        new TaxLineData(impuesto: 'IVA', tasa_o_cuota: '0.1066', es_retencion: true),
    ];

    $result = resolve(CalculateTaxesAction::class)->execute('100.00', $taxes);

    expect($result->total_traslados)->toBe('0.00')
        ->and($result->total_retenciones)->toBe('20.66');
});

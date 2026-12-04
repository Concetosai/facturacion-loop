<?php

declare(strict_types=1);

use App\Actions\Calculations\CalculateCfdiTotalsAction;
use App\Data\CfdiConceptoData;
use App\Data\CfdiConceptoImpuestoData;

function makeConcepto(
    string $cantidad,
    string $valor,
    string $descuento = '0',
    array $impuestos = [],
): CfdiConceptoData {
    return new CfdiConceptoData(
        clave_prod_serv: '01010101',
        clave_unidad: 'E48',
        no_identificacion: null,
        descripcion: 'Test',
        cantidad: $cantidad,
        valor_unitario: $valor,
        descuento: $descuento,
        importe: '0',
        objeto_imp_clave: '02',
        impuestos: $impuestos,
    );
}

test('one concepto: qty 2 @ 100 with IVA 16% → importe 200, traslados 32, total 232', function (): void {
    $iva = new CfdiConceptoImpuestoData(
        tipo: 'traslado',
        impuesto_clave: '002',
        tipo_factor: 'Tasa',
        base: '200.00',
        tasa_o_cuota: '0.160000',
        importe: '32.00',
    );

    $result = resolve(CalculateCfdiTotalsAction::class)->execute([
        makeConcepto('2', '100.000000', '0', [$iva]),
    ]);

    expect($result['subtotal'])->toBe('200.00')
        ->and($result['descuento'])->toBe('0.00')
        ->and($result['total_traslados'])->toBe('32.00')
        ->and($result['total_retenciones'])->toBe('0.00')
        ->and($result['total'])->toBe('232.00');
});

test('two conceptos with per-line discount: subtotal sums, descuento sums (Pitfall 10)', function (): void {
    $result = resolve(CalculateCfdiTotalsAction::class)->execute([
        makeConcepto('1', '100.000000', '5'),
        makeConcepto('1', '50.000000', '3'),
    ]);

    expect($result['subtotal'])->toBe('150.00')
        ->and($result['descuento'])->toBe('8.00')
        ->and($result['total_traslados'])->toBe('0.00')
        ->and($result['total_retenciones'])->toBe('0.00')
        ->and($result['total'])->toBe('142.00');
});

test('retencion ISR 10.6667% on base 1000 rounds HALF_EVEN to 106.67', function (): void {
    $isr = new CfdiConceptoImpuestoData(
        tipo: 'retencion',
        impuesto_clave: '001',
        tipo_factor: 'Tasa',
        base: '1000.00',
        tasa_o_cuota: '0.106667',
        importe: '106.667000',
    );

    $result = resolve(CalculateCfdiTotalsAction::class)->execute([
        makeConcepto('1', '1000.000000', '0', [$isr]),
    ]);

    expect($result['total_retenciones'])->toBe('106.67')
        ->and($result['subtotal'])->toBe('1000.00')
        ->and($result['total'])->toBe('893.33');
});

test('quantity 3 @ 33.333333 rounds HALF_EVEN: importe = 100.00 (no float drift)', function (): void {
    $result = resolve(CalculateCfdiTotalsAction::class)->execute([
        makeConcepto('3', '33.333333', '0'),
    ]);

    expect($result['subtotal'])->toBe('100.00')
        ->and($result['total'])->toBe('100.00')
        ->and($result['conceptos'][0]->importe)->toBe('100.00')
        ->and($result['conceptos'][0]->valor_unitario)->toBe('33.333333');
});

test('combined: two lines with IVA traslado and ISR retencion', function (): void {
    $iva = new CfdiConceptoImpuestoData(
        tipo: 'traslado',
        impuesto_clave: '002',
        tipo_factor: 'Tasa',
        base: '100.00',
        tasa_o_cuota: '0.160000',
        importe: '16.00',
    );
    $isr = new CfdiConceptoImpuestoData(
        tipo: 'retencion',
        impuesto_clave: '001',
        tipo_factor: 'Tasa',
        base: '100.00',
        tasa_o_cuota: '0.100000',
        importe: '10.00',
    );

    $result = resolve(CalculateCfdiTotalsAction::class)->execute([
        makeConcepto('1', '100.000000', '0', [$iva, $isr]),
        makeConcepto('1', '100.000000', '0', [$iva, $isr]),
    ]);

    expect($result['subtotal'])->toBe('200.00')
        ->and($result['total_traslados'])->toBe('32.00')
        ->and($result['total_retenciones'])->toBe('20.00')
        ->and($result['total'])->toBe('212.00');
});

<?php

declare(strict_types=1);

use App\Actions\Cfdi\BuildCfdiXmlAction;
use App\Data\CfdiConceptoData;
use App\Data\CfdiConceptoImpuestoData;
use App\Data\CfdiData;
use App\Data\CfdiRelacionadoData;

if (! function_exists('makeCfdiDataSample')) {
    /**
     * @param  array<string, mixed>  $overrides
     */
    function makeCfdiDataSample(array $overrides = []): CfdiData
    {
        $impuesto = new CfdiConceptoImpuestoData(
            tipo: 'traslado',
            impuesto_clave: '002',
            tipo_factor: 'Tasa',
            base: '100.00',
            tasa_o_cuota: '0.160000',
            importe: '16.00',
        );

        $concepto = new CfdiConceptoData(
            clave_prod_serv: '01010101',
            clave_unidad: 'E48',
            no_identificacion: 'SKU-001',
            descripcion: 'Servicio de prueba',
            cantidad: '1',
            valor_unitario: '100.000000',
            descuento: '0.00',
            importe: '100.00',
            objeto_imp_clave: '02',
            impuestos: [$impuesto],
        );

        $defaults = [
            'tipo_comprobante' => 'I',
            'serie' => 'A',
            'folio' => '1',
            'fecha' => '2026-04-15T12:00:00',
            'lugar_expedicion' => '06600',
            'forma_pago_clave' => '01',
            'metodo_pago_clave' => 'PUE',
            'moneda_clave' => 'MXN',
            'tipo_cambio' => null,
            'uso_cfdi_clave' => 'G03',
            'emisor_rfc' => 'EKU9003173C9',
            'emisor_nombre' => 'ESCUELA KEMPER URGATE',
            'emisor_regimen_fiscal' => '601',
            'receptor_rfc' => 'URE180429TM6',
            'receptor_nombre' => 'UNIVERSIDAD ROBOTICA ESPAÑOLA',
            'receptor_domicilio_cp' => '65000',
            'receptor_regimen_fiscal' => '601',
            'receptor_uso_cfdi' => 'G03',
            'exportacion' => '01',
            'subtotal' => '100.00',
            'descuento' => '0.00',
            'total_traslados' => '16.00',
            'total_retenciones' => '0.00',
            'total' => '116.00',
            'conceptos' => [$concepto],
            'cfdi_relacionados_tipo' => null,
            'cfdi_relacionados' => [],
            'timbre' => null,
        ];

        $params = array_merge($defaults, $overrides);

        return new CfdiData(...$params);
    }
}

it('builds CFDI 4.0 XML with single IVA concepto', function (): void {
    $xml = resolve(BuildCfdiXmlAction::class)->execute(makeCfdiDataSample());

    expect($xml)
        ->toContain('cfdi:Comprobante')
        ->toContain('Version="4.0"')
        ->toContain('cfdi:Emisor')
        ->toContain('cfdi:Receptor')
        ->toContain('cfdi:Concepto')
        ->toContain('cfdi:Traslado');

    // Persist the fixture on first run so Seal/Validate tests can reuse it.
    $fixturePath = base_path('tests/Fixtures/cfdi-minimal-ingreso.xml');
    if (! is_dir(dirname($fixturePath))) {
        mkdir(dirname($fixturePath), 0755, true);
    }

    if (! file_exists($fixturePath)) {
        file_put_contents($fixturePath, $xml);
    }
});

it('omits TipoCambio when Moneda is MXN', function (): void {
    $xml = resolve(BuildCfdiXmlAction::class)->execute(
        makeCfdiDataSample(['moneda_clave' => 'MXN', 'tipo_cambio' => '1.000000']),
    );

    expect($xml)->not->toContain('TipoCambio=');
});

it('includes TipoCambio when Moneda is USD', function (): void {
    $xml = resolve(BuildCfdiXmlAction::class)->execute(
        makeCfdiDataSample(['moneda_clave' => 'USD', 'tipo_cambio' => '17.500000']),
    );

    expect($xml)->toContain('TipoCambio="17.500000"');
});

it('includes CfdiRelacionados node when data present', function (): void {
    $relacionado = new CfdiRelacionadoData(
        tipo_relacion_clave: '01',
        uuid_relacionado: 'A1B2C3D4-E5F6-7890-ABCD-EF1234567890',
    );

    $xml = resolve(BuildCfdiXmlAction::class)->execute(
        makeCfdiDataSample([
            'tipo_comprobante' => 'E',
            'cfdi_relacionados_tipo' => '01',
            'cfdi_relacionados' => [$relacionado],
        ]),
    );

    expect($xml)
        ->toContain('cfdi:CfdiRelacionados')
        ->toContain('TipoRelacion="01"')
        ->toContain('UUID="A1B2C3D4-E5F6-7890-ABCD-EF1234567890"');
});

it('uses America/Mexico_City timezone for Fecha when null', function (): void {
    $xml = resolve(BuildCfdiXmlAction::class)->execute(
        makeCfdiDataSample(['fecha' => null]),
    );

    $expected = now('America/Mexico_City')->format('Y-m-d\TH');

    expect($xml)->toContain('Fecha="'.$expected);
});

it('preserves leading zeros in LugarExpedicion', function (): void {
    $xml = resolve(BuildCfdiXmlAction::class)->execute(
        makeCfdiDataSample(['lugar_expedicion' => '06600']),
    );

    expect($xml)->toContain('LugarExpedicion="06600"');
});

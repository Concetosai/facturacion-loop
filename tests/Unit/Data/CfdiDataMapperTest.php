<?php

declare(strict_types=1);

namespace Tests\Unit\Data;

use App\Data\CfdiDataMapper;
use App\Enums\TipoDeComprobanteEnum;
use App\Models\Cfdi;
use App\Models\CfdiConcepto;
use App\Models\CfdiConceptoImpuesto;
use App\Models\CfdiRelacionado;
use App\Models\ClaveProdServ;
use App\Models\ClaveUnidad;
use App\Models\Emisor;
use App\Models\FormaPago;
use App\Models\Impuesto;
use App\Models\InvoiceSerie;
use App\Models\MetodoPago;
use App\Models\ObjetoImp;
use App\Models\Receptor;
use App\Models\RegimenFiscal;
use App\Models\TipoDeComprobante;
use App\Models\TipoFactor;
use App\Models\TipoRelacion;
use App\Models\UsoCfdi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CfdiDataMapperTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
        FormaPago::factory()->create(['clave' => '01', 'descripcion' => 'Efectivo']);
        MetodoPago::factory()->create(['clave' => 'PUE', 'descripcion' => 'PUE']);
        UsoCfdi::factory()->create(['clave' => 'G03', 'descripcion' => 'Gastos']);
        ClaveProdServ::factory()->create(['clave' => '01010101', 'descripcion' => 'x']);
        ClaveUnidad::factory()->create(['clave' => 'E48', 'nombre' => 'Unidad']);
        ObjetoImp::factory()->create(['clave' => '02', 'descripcion' => 'Sí']);
        Impuesto::factory()->create(['clave' => '002', 'descripcion' => 'IVA']);
        Impuesto::factory()->create(['clave' => '001', 'descripcion' => 'ISR']);
        TipoFactor::factory()->create(['clave' => 'Tasa', 'descripcion' => 'Tasa']);
        TipoRelacion::factory()->create(['clave' => '01', 'descripcion' => 'Rel']);

        RegimenFiscal::factory()->create(['clave' => '601', 'descripcion' => 'General']);
    }

    public function test_maps_cfdi_to_data_with_full_fidelity(): void
    {
        $emisor = Emisor::factory()->create([
            'rfc' => 'EKU9003173C9',
            'razon_social' => 'ESCUELA KEMPER URGATE',
            'domicilio_fiscal_cp' => '06600',
        ]);
        $emisor->regimenesFiscales()->attach('601');

        $receptor = Receptor::factory()->create([
            'rfc' => 'URE180429TM6',
            'nombre_fiscal' => 'UNIVERSIDAD ROBOTICA',
            'domicilio_fiscal_cp' => '65000',
            'regimen_fiscal_clave' => '601',
            'uso_cfdi_clave' => 'G03',
        ]);

        $serie = InvoiceSerie::factory()->for($emisor)->create(['codigo' => 'A1']);

        $cfdi = Cfdi::factory()->create([
            'emisor_id' => $emisor->id,
            'receptor_id' => $receptor->id,
            'invoice_serie_id' => $serie->id,
            'tipo_comprobante_clave' => TipoDeComprobanteEnum::Ingreso,
            'folio' => 42,
            'fecha' => '2026-04-15 12:00:00',
            'forma_pago_clave' => '01',
            'metodo_pago_clave' => 'PUE',
            'uso_cfdi_clave' => 'G03',
            'lugar_expedicion' => '06600',
            'subtotal' => '200.00',
            'descuento' => '0.00',
            'total_traslados' => '32.00',
            'total_retenciones' => '20.00',
            'total' => '212.00',
        ]);

        $c1 = CfdiConcepto::factory()->create([
            'cfdi_id' => $cfdi->id,
            'importe' => '100.00',
        ]);
        CfdiConceptoImpuesto::factory()->create([
            'cfdi_concepto_id' => $c1->id,
            'tipo' => 'traslado',
            'impuesto_clave' => '002',
            'importe' => '16.00',
        ]);
        CfdiConceptoImpuesto::factory()->create([
            'cfdi_concepto_id' => $c1->id,
            'tipo' => 'retencion',
            'impuesto_clave' => '001',
            'importe' => '10.00',
        ]);

        $c2 = CfdiConcepto::factory()->create([
            'cfdi_id' => $cfdi->id,
            'importe' => '100.00',
        ]);
        CfdiConceptoImpuesto::factory()->create([
            'cfdi_concepto_id' => $c2->id,
            'tipo' => 'traslado',
            'importe' => '16.00',
        ]);

        CfdiRelacionado::factory()->create([
            'cfdi_id' => $cfdi->id,
            'tipo_relacion_clave' => '01',
            'uuid_relacionado' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
        ]);

        $cfdi->loadMissing(['emisor.regimenesFiscales', 'receptor.regimenFiscal', 'conceptos.impuestos', 'serie', 'cfdiRelacionados']);

        $data = resolve(CfdiDataMapper::class)->toData($cfdi);

        $this->assertSame('I', $data->tipo_comprobante);
        $this->assertSame('A1', $data->serie);
        $this->assertSame('42', $data->folio);
        $this->assertSame('01', $data->forma_pago_clave);
        $this->assertSame('PUE', $data->metodo_pago_clave);
        $this->assertSame('G03', $data->uso_cfdi_clave);
        $this->assertSame('06600', $data->lugar_expedicion);
        $this->assertSame('EKU9003173C9', $data->emisor_rfc);
        $this->assertSame('ESCUELA KEMPER URGATE', $data->emisor_nombre);
        $this->assertSame('601', $data->emisor_regimen_fiscal);
        $this->assertSame('URE180429TM6', $data->receptor_rfc);
        $this->assertSame('UNIVERSIDAD ROBOTICA', $data->receptor_nombre);
        $this->assertSame('65000', $data->receptor_domicilio_cp);
        $this->assertSame('601', $data->receptor_regimen_fiscal);
        $this->assertSame('G03', $data->receptor_uso_cfdi);
        $this->assertCount(2, $data->conceptos);
        $this->assertCount(2, $data->conceptos[0]->impuestos);
        $this->assertSame('traslado', $data->conceptos[0]->impuestos[0]->tipo);
        $this->assertSame('retencion', $data->conceptos[0]->impuestos[1]->tipo);
        $this->assertCount(1, $data->cfdi_relacionados);
        $this->assertSame('01', $data->cfdi_relacionados_tipo);
        $this->assertSame('a1b2c3d4-e5f6-7890-abcd-ef1234567890', mb_strtolower($data->cfdi_relacionados[0]->uuid_relacionado));
    }

    public function test_fecha_defaults_to_mexico_city_when_null(): void
    {
        $emisor = Emisor::factory()->create();
        $emisor->regimenesFiscales()->attach('601');
        $receptor = Receptor::factory()->create([
            'regimen_fiscal_clave' => '601',
            'uso_cfdi_clave' => 'G03',
        ]);
        $serie = InvoiceSerie::factory()->for($emisor)->create();

        $cfdi = Cfdi::factory()->create([
            'emisor_id' => $emisor->id,
            'receptor_id' => $receptor->id,
            'invoice_serie_id' => $serie->id,
            'uso_cfdi_clave' => 'G03',
            'forma_pago_clave' => '01',
            'metodo_pago_clave' => 'PUE',
            'fecha' => null,
        ]);
        $cfdi->loadMissing(['emisor.regimenesFiscales', 'receptor.regimenFiscal', 'conceptos.impuestos', 'serie', 'cfdiRelacionados']);

        $data = resolve(CfdiDataMapper::class)->toData($cfdi);

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/', $data->fecha);
    }
}

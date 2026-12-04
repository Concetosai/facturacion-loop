<?php

declare(strict_types=1);

use App\Enums\CfdiStatus;
use App\Enums\TipoDeComprobanteEnum;
use App\Filament\Resources\CfdiResource\Pages\CreateCfdi;
use App\Models\Cfdi;
use App\Models\CfdiRelacionado;
use App\Models\ClaveProdServ;
use App\Models\ClaveUnidad;
use App\Models\Emisor;
use App\Models\FormaPago;
use App\Models\Impuesto;
use App\Models\MetodoPago;
use App\Models\ObjetoImp;
use App\Models\Producto;
use App\Models\Receptor;
use App\Models\TipoDeComprobante;
use App\Models\TipoFactor;
use App\Models\TipoRelacion;
use App\Models\User;
use App\Models\UsoCfdi;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
    TipoDeComprobante::factory()->create(['clave' => 'E', 'descripcion' => 'Egreso']);
    TipoRelacion::factory()->create(['clave' => '01', 'descripcion' => 'Nota de crédito de los documentos relacionados']);
    FormaPago::factory()->create(['clave' => '03', 'descripcion' => 'Transferencia electrónica']);
    MetodoPago::factory()->create(['clave' => 'PUE', 'descripcion' => 'Pago en una sola exhibición']);
    UsoCfdi::factory()->create(['clave' => 'G03', 'descripcion' => 'Gastos en general']);
    ClaveProdServ::factory()->create(['clave' => '01010101', 'descripcion' => 'No existe en el catálogo']);
    ClaveUnidad::factory()->create(['clave' => 'E48', 'nombre' => 'Unidad de servicio']);
    ObjetoImp::factory()->create(['clave' => '02', 'descripcion' => 'Sí objeto de impuesto']);
    Impuesto::factory()->create(['clave' => '002', 'descripcion' => 'IVA']);
    TipoFactor::factory()->create(['clave' => 'Tasa', 'descripcion' => 'Tasa']);
    DB::table('currencies')->insert(['clave' => 'MXN', 'descripcion' => 'Peso Mexicano', 'decimals' => 2, 'created_at' => now(), 'updated_at' => now()]);

    Emisor::factory()->create();

    $this->actingAs(User::factory()->create());
});

it('creates a CFDI Egreso with a cfdi_relacionados row referencing a stamped Ingreso', function (): void {
    $receptor = Receptor::factory()->create([
        'regimen_fiscal_clave' => null,
        'uso_cfdi_clave' => null,
    ]);
    $producto = Producto::factory()->create();

    /** @var Cfdi $ingreso */
    $ingreso = Cfdi::factory()->stamped()->create([
        'receptor_id' => $receptor->id,
        'tipo_comprobante_clave' => TipoDeComprobanteEnum::Ingreso,
        'moneda_clave' => 'MXN',
    ]);

    Livewire::test(CreateCfdi::class)
        ->fillForm([
            'receptor_id' => $receptor->id,
            'tipo_comprobante' => 'E',
            'forma_pago_clave' => '03',
            'metodo_pago_clave' => 'PUE',
            'moneda_clave' => 'MXN',
            'lugar_expedicion' => '06600',
            'uso_cfdi_clave' => 'G03',
            'cfdi_relacionados_tipo' => '01',
            'cfdi_relacionados' => [
                [
                    'uuid_relacionado' => $ingreso->uuid,
                ],
            ],
            'conceptos' => [
                [
                    'producto_id' => $producto->id,
                    'clave_prod_serv' => '01010101',
                    'clave_unidad' => 'E48',
                    'descripcion' => 'Nota de crédito sobre factura',
                    'cantidad' => '1',
                    'valor_unitario' => '100.000000',
                    'descuento' => '0',
                    'importe' => '100.00',
                    'objeto_imp_clave' => '02',
                    'impuestos' => [
                        [
                            'tipo' => 'traslado',
                            'impuesto_clave' => '002',
                            'tipo_factor' => 'Tasa',
                            'base' => '100.00',
                            'tasa_o_cuota' => '0.160000',
                            'importe' => '16.00',
                        ],
                    ],
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var Cfdi $egreso */
    $egreso = Cfdi::query()
        ->where('tipo_comprobante_clave', TipoDeComprobanteEnum::Egreso)
        ->with('cfdiRelacionados')
        ->firstOrFail();

    expect($egreso->status)->toBe(CfdiStatus::Draft)
        ->and($egreso->cfdiRelacionados)->toHaveCount(1);

    assertDatabaseHas(CfdiRelacionado::class, [
        'cfdi_id' => $egreso->id,
        'tipo_relacion_clave' => '01',
        'uuid_relacionado' => $ingreso->uuid,
    ]);
});

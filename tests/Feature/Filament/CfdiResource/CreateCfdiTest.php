<?php

declare(strict_types=1);

use App\Filament\Resources\CfdiResource\Pages\CreateCfdi;
use App\Models\Cfdi;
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
use App\Models\User;
use App\Models\UsoCfdi;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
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

it('creates a CFDI Ingreso draft with one concepto', function (): void {
    $receptor = Receptor::factory()->create([
        'regimen_fiscal_clave' => null,
        'uso_cfdi_clave' => null,
    ]);
    $producto = Producto::factory()->create();

    Livewire::test(CreateCfdi::class)
        ->fillForm([
            'receptor_id' => $receptor->id,
            'tipo_comprobante' => 'I',
            'forma_pago_clave' => '03',
            'metodo_pago_clave' => 'PUE',
            'moneda_clave' => 'MXN',
            'lugar_expedicion' => '06600',
            'uso_cfdi_clave' => 'G03',
            'conceptos' => [
                [
                    'producto_id' => $producto->id,
                    'clave_prod_serv' => '01010101',
                    'clave_unidad' => 'E48',
                    'descripcion' => 'Servicio de prueba',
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

    expect(Cfdi::query()->count())->toBe(1);

    /** @var Cfdi $cfdi */
    $cfdi = Cfdi::query()->with('conceptos.impuestos')->first();

    expect($cfdi->status->value)->toBe('draft')
        ->and($cfdi->folio)->toBeNull()
        ->and($cfdi->conceptos)->toHaveCount(1)
        ->and((string) $cfdi->subtotal)->toBe('100.00')
        ->and((string) $cfdi->total_traslados)->toBe('16.00')
        ->and((string) $cfdi->total)->toBe('116.00')
        ->and($cfdi->conceptos->first()->impuestos)->toHaveCount(1);
});

it('persists no_identificacion from the conceptos repeater', function (): void {
    $receptor = Receptor::factory()->create([
        'regimen_fiscal_clave' => null,
        'uso_cfdi_clave' => null,
    ]);
    $producto = Producto::factory()->create();

    Livewire::test(CreateCfdi::class)
        ->fillForm([
            'receptor_id' => $receptor->id,
            'tipo_comprobante' => 'I',
            'forma_pago_clave' => '03',
            'metodo_pago_clave' => 'PUE',
            'moneda_clave' => 'MXN',
            'lugar_expedicion' => '06600',
            'uso_cfdi_clave' => 'G03',
            'conceptos' => [
                [
                    'producto_id' => $producto->id,
                    'clave_prod_serv' => '01010101',
                    'clave_unidad' => 'E48',
                    'no_identificacion' => 'SKU-42',
                    'descripcion' => 'Servicio con SKU',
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

    /** @var Cfdi $cfdi */
    $cfdi = Cfdi::query()->with('conceptos')->first();

    expect($cfdi->conceptos->first()->no_identificacion)->toBe('SKU-42');
});

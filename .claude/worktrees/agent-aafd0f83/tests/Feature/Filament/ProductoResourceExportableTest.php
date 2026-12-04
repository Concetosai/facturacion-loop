<?php

declare(strict_types=1);

use App\Filament\Resources\ProductoResource\Pages\CreateProducto;
use App\Filament\Resources\ProductoResource\Pages\EditProducto;
use App\Filament\Resources\ProductoResource\Pages\ListProductos;
use App\Models\ClaveProdServ;
use App\Models\ClaveUnidad;
use App\Models\CustomUnit;
use App\Models\ObjetoImp;
use App\Models\Producto;
use App\Models\ProductoAduana;
use App\Models\TariffClassification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    ClaveProdServ::factory()->create(['clave' => '01010101', 'descripcion' => 'No existe en el catálogo']);
    ClaveUnidad::factory()->create(['clave' => 'E48', 'nombre' => 'Unidad de servicio']);
    ObjetoImp::factory()->create(['clave' => '02', 'descripcion' => 'Sí objeto de impuesto']);
    CustomUnit::query()->firstOrCreate(['code' => '01'], ['name' => 'Kilo']);
    TariffClassification::query()->firstOrCreate(
        ['code' => '01011001'],
        ['name' => 'Caballos reproductores de raza pura', 'custom_unit_code' => '01'],
    );

    $this->actingAs(User::factory()->create());
});

it('renders ListProductos with exportable icon column', function (): void {
    $exportable = Producto::factory()
        ->has(ProductoAduana::factory(), 'productoAduana')
        ->create();
    $plain = Producto::factory()->create();

    Livewire::test(ListProductos::class)
        ->assertCanSeeTableRecords([$exportable, $plain])
        ->assertTableColumnStateSet('exportable', true, $exportable)
        ->assertTableColumnStateSet('exportable', false, $plain);
});

it('filters the list to only exportable products', function (): void {
    $exportable = Producto::factory()
        ->has(ProductoAduana::factory(), 'productoAduana')
        ->create();
    $plain = Producto::factory()->create();

    Livewire::test(ListProductos::class)
        ->filterTable('exportable', true)
        ->assertCanSeeTableRecords([$exportable])
        ->assertCanNotSeeTableRecords([$plain]);
});

it('creates a producto with productoAduana when toggle is on and fields filled', function (): void {
    Livewire::test(CreateProducto::class)
        ->fillForm([
            'clave_prod_serv' => '01010101',
            'clave_unidad' => 'E48',
            'descripcion' => 'Caballo exportable',
            'precio_unitario' => '1500.000000',
            'objeto_imp_clave' => '02',
            'is_exportable' => true,
            'productoAduana' => [
                'fraccion_arancelaria_code' => '01011001',
                'unidad_aduana_clave' => '01',
                'conversion_factor' => '1.000000',
                'marca' => 'ACME',
                'modelo' => 'MOD-1',
                'submodelo' => null,
                'notas' => null,
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('producto_aduanas', [
        'fraccion_arancelaria_code' => '01011001',
        'unidad_aduana_clave' => '01',
        'marca' => 'ACME',
        'modelo' => 'MOD-1',
    ]);
});

it('does not create a productoAduana when toggle is off', function (): void {
    Livewire::test(CreateProducto::class)
        ->fillForm([
            'clave_prod_serv' => '01010101',
            'clave_unidad' => 'E48',
            'descripcion' => 'Servicio local',
            'precio_unitario' => '100.000000',
            'objeto_imp_clave' => '02',
            'is_exportable' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(ProductoAduana::query()->count())->toBe(0);
});

it('updates an existing productoAduana via EditProducto', function (): void {
    $producto = Producto::factory()
        ->has(
            ProductoAduana::factory()->state(['marca' => 'Antigua']),
            'productoAduana',
        )
        ->create();

    Livewire::test(EditProducto::class, ['record' => $producto->getRouteKey()])
        ->assertFormSet([
            'is_exportable' => true,
            'productoAduana.marca' => 'Antigua',
        ])
        ->fillForm([
            'productoAduana.marca' => 'Nueva',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('producto_aduanas', [
        'producto_id' => $producto->id,
        'marca' => 'Nueva',
    ]);
});

it('soft-deletes productoAduana when toggle is flipped off on edit', function (): void {
    $producto = Producto::factory()
        ->has(ProductoAduana::factory(), 'productoAduana')
        ->create();

    Livewire::test(EditProducto::class, ['record' => $producto->getRouteKey()])
        ->fillForm([
            'is_exportable' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(ProductoAduana::query()->count())->toBe(0)
        ->and(ProductoAduana::withTrashed()->count())->toBe(1);
});

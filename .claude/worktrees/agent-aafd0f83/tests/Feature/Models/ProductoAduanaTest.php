<?php

declare(strict_types=1);

use App\Models\ClaveProdServ;
use App\Models\ClaveUnidad;
use App\Models\CustomUnit;
use App\Models\ObjetoImp;
use App\Models\Producto;
use App\Models\ProductoAduana;
use App\Models\TariffClassification;

beforeEach(function (): void {
    ClaveProdServ::factory()->create(['clave' => '01010101', 'descripcion' => 'No existe en el catálogo']);
    ClaveUnidad::factory()->create(['clave' => 'E48', 'nombre' => 'Unidad de servicio']);
    ObjetoImp::factory()->create(['clave' => '02', 'descripcion' => 'Sí objeto de impuesto']);
    CustomUnit::factory()->create(['code' => '01', 'name' => 'Kilo']);
    TariffClassification::factory()->create([
        'code' => '01011001',
        'name' => 'Caballos reproductores de raza pura',
        'custom_unit_code' => '01',
    ]);
});

it('can be created via factory', function (): void {
    $pa = ProductoAduana::factory()->create();
    expect($pa)->toBeInstanceOf(ProductoAduana::class)
        ->and($pa->id)->toBeInt()
        ->and($pa->id)->toBeGreaterThan(0);
});

it('has fillable attributes', function (): void {
    $pa = new ProductoAduana;
    expect($pa->getFillable())->toEqual([
        'producto_id',
        'fraccion_arancelaria_code',
        'unidad_aduana_clave',
        'conversion_factor',
        'marca',
        'modelo',
        'submodelo',
        'notas',
    ]);
});

it('casts conversion_factor to decimal with 6 places', function (): void {
    $pa = ProductoAduana::factory()->create(['conversion_factor' => '2.500000']);
    expect($pa->conversion_factor)->toBe('2.500000');
});

it('supports soft delete', function (): void {
    $pa = ProductoAduana::factory()->create();
    $id = $pa->id;

    $pa->delete();

    expect(ProductoAduana::query()->find($id))->toBeNull()
        ->and(ProductoAduana::withTrashed()->find($id))->not->toBeNull();
});

it('belongs to a Producto', function (): void {
    $pa = ProductoAduana::factory()->create();
    expect($pa->producto)->toBeInstanceOf(Producto::class);
});

it('belongs to a TariffClassification via fraccionArancelaria', function (): void {
    $pa = ProductoAduana::factory()->create();
    expect($pa->fraccionArancelaria)->toBeInstanceOf(TariffClassification::class)
        ->and($pa->fraccionArancelaria->code)->toBe('01011001');
});

it('belongs to a CustomUnit via unidadAduana', function (): void {
    $pa = ProductoAduana::factory()->create();
    expect($pa->unidadAduana)->toBeInstanceOf(CustomUnit::class)
        ->and($pa->unidadAduana->code)->toBe('01');
});

it('uses the producto_aduanas table', function (): void {
    $pa = new ProductoAduana;
    expect($pa->getTable())->toBe('producto_aduanas');
});

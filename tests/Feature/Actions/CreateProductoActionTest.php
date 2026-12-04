<?php

declare(strict_types=1);

use App\Actions\CreateProductoAction;
use App\Data\ProductoData;
use App\Models\ClaveProdServ;
use App\Models\ClaveUnidad;
use App\Models\Impuesto;
use App\Models\ObjetoImp;
use App\Models\Producto;

beforeEach(function (): void {
    ClaveProdServ::factory()->create(['clave' => '01010101', 'descripcion' => 'No existe en el catálogo']);
    ClaveUnidad::factory()->create(['clave' => 'E48', 'nombre' => 'Unidad de servicio']);
    ObjetoImp::factory()->create(['clave' => '02', 'descripcion' => 'Sí objeto de impuesto']);
    Impuesto::factory()->create(['clave' => '002', 'descripcion' => 'IVA']);
});

it('creates a producto from DTO', function (): void {
    $data = new ProductoData(
        clave_prod_serv: '01010101',
        clave_unidad: 'E48',
        descripcion: 'Servicio de consultoría',
        precio_unitario: '1500.000000',
        objeto_imp_clave: '02',
    );

    $producto = resolve(CreateProductoAction::class)($data);

    expect($producto)->toBeInstanceOf(Producto::class)
        ->and($producto->descripcion)->toBe('Servicio de consultoría')
        ->and($producto->precio_unitario)->toBe('1500.000000')
        ->and($producto->clave_prod_serv)->toBe('01010101')
        ->and($producto->clave_unidad)->toBe('E48')
        ->and($producto->objeto_imp_clave)->toBe('02');
});

<?php

declare(strict_types=1);

use App\Actions\UpdateProductoAction;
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

it('updates a producto from DTO', function (): void {
    $producto = Producto::factory()->create(['descripcion' => 'Original']);

    $data = new ProductoData(
        clave_prod_serv: '01010101',
        clave_unidad: 'E48',
        descripcion: 'Actualizado',
        precio_unitario: '2000.000000',
        objeto_imp_clave: '02',
    );

    $result = resolve(UpdateProductoAction::class)($producto, $data);

    expect($result->descripcion)->toBe('Actualizado')
        ->and($result->precio_unitario)->toBe('2000.000000');
});

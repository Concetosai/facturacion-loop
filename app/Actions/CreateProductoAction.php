<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\ProductoData;
use App\Models\Producto;

final class CreateProductoAction
{
    public function __invoke(ProductoData $data): Producto
    {
        return Producto::query()->create([
            'clave_prod_serv' => $data->clave_prod_serv,
            'clave_unidad' => $data->clave_unidad,
            'descripcion' => $data->descripcion,
            'precio_unitario' => $data->precio_unitario,
            'objeto_imp_clave' => $data->objeto_imp_clave,
        ]);
    }
}

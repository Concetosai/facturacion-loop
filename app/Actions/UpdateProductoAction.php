<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\ProductoData;
use App\Models\Producto;

final class UpdateProductoAction
{
    public function __invoke(Producto $producto, ProductoData $data): Producto
    {
        $producto->update([
            'clave_prod_serv' => $data->clave_prod_serv,
            'clave_unidad' => $data->clave_unidad,
            'descripcion' => $data->descripcion,
            'precio_unitario' => $data->precio_unitario,
            'objeto_imp_clave' => $data->objeto_imp_clave,
        ]);

        return $producto->refresh();
    }
}

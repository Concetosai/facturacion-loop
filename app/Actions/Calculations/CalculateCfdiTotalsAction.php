<?php

declare(strict_types=1);

namespace App\Actions\Calculations;

use App\Data\CfdiConceptoData;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final readonly class CalculateCfdiTotalsAction
{
    /**
     * @param  array<int, CfdiConceptoData>  $conceptos
     * @return array{subtotal:string,descuento:string,total_traslados:string,total_retenciones:string,total:string,conceptos:array<int,CfdiConceptoData>}
     */
    public function execute(array $conceptos): array
    {
        $subtotal = BigDecimal::zero();
        $descuento = BigDecimal::zero();
        $traslados = BigDecimal::zero();
        $retenciones = BigDecimal::zero();
        $updatedConceptos = [];

        foreach ($conceptos as $c) {
            $cantidad = BigDecimal::of($c->cantidad);
            $valor = BigDecimal::of($c->valor_unitario);
            $importe = $cantidad->multipliedBy($valor)->toScale(2, RoundingMode::HALF_EVEN);
            $descLinea = BigDecimal::of($c->descuento !== '' ? $c->descuento : '0')
                ->toScale(2, RoundingMode::HALF_EVEN);

            $subtotal = $subtotal->plus($importe);
            $descuento = $descuento->plus($descLinea);

            foreach ($c->impuestos as $imp) {
                $impImporte = BigDecimal::of($imp->importe)->toScale(2, RoundingMode::HALF_EVEN);
                if ($imp->tipo === 'traslado') {
                    $traslados = $traslados->plus($impImporte);
                } else {
                    $retenciones = $retenciones->plus($impImporte);
                }
            }

            $updatedConceptos[] = new CfdiConceptoData(
                clave_prod_serv: $c->clave_prod_serv,
                clave_unidad: $c->clave_unidad,
                no_identificacion: $c->no_identificacion,
                descripcion: $c->descripcion,
                cantidad: (string) $cantidad->toScale(6, RoundingMode::HALF_EVEN),
                valor_unitario: (string) $valor->toScale(6, RoundingMode::HALF_EVEN),
                descuento: (string) $descLinea,
                importe: (string) $importe,
                objeto_imp_clave: $c->objeto_imp_clave,
                impuestos: $c->impuestos,
            );
        }

        $total = $subtotal->minus($descuento)->plus($traslados)->minus($retenciones)
            ->toScale(2, RoundingMode::HALF_EVEN);

        return [
            'subtotal' => (string) $subtotal->toScale(2, RoundingMode::HALF_EVEN),
            'descuento' => (string) $descuento->toScale(2, RoundingMode::HALF_EVEN),
            'total_traslados' => (string) $traslados->toScale(2, RoundingMode::HALF_EVEN),
            'total_retenciones' => (string) $retenciones->toScale(2, RoundingMode::HALF_EVEN),
            'total' => (string) $total,
            'conceptos' => $updatedConceptos,
        ];
    }
}

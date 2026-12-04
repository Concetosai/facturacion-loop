<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Cfdi;
use Illuminate\Support\Facades\Date;

/**
 * Maps Cfdi Eloquent models to CfdiData DTOs used by BuildCfdiXmlAction.
 *
 * Caller is responsible for eager-loading required relations:
 *   emisor.regimenesFiscales, receptor.regimenFiscal, conceptos.impuestos,
 *   serie, cfdiRelacionados
 */
final readonly class CfdiDataMapper
{
    public function toData(Cfdi $cfdi): CfdiData
    {
        $emisor = $cfdi->emisor;
        $receptor = $cfdi->receptor;
        $serie = $cfdi->serie;

        $emisorRegimen = $emisor?->regimenesFiscales->first()?->clave ?? '';
        $receptorRegimen = $receptor?->regimen_fiscal_clave ?? '';

        $fecha = $cfdi->fecha !== null
            ? $cfdi->fecha->format('Y-m-d\TH:i:s')
            : Date::now('America/Mexico_City')->format('Y-m-d\TH:i:s');

        $relacionados = $cfdi->cfdiRelacionados->map(
            fn ($r): CfdiRelacionadoData => new CfdiRelacionadoData(
                tipo_relacion_clave: $r->tipo_relacion_clave,
                uuid_relacionado: $r->uuid_relacionado,
            ),
        )->all();

        $tipoRelacion = $cfdi->cfdiRelacionados->first()?->tipo_relacion_clave;

        $conceptos = $cfdi->conceptos->map(
            fn ($c): CfdiConceptoData => new CfdiConceptoData(
                clave_prod_serv: $c->clave_prod_serv,
                clave_unidad: $c->clave_unidad,
                no_identificacion: $c->no_identificacion,
                descripcion: $c->descripcion,
                cantidad: (string) $c->cantidad,
                valor_unitario: (string) $c->valor_unitario,
                descuento: (string) ($c->descuento ?? '0.00'),
                importe: (string) $c->importe,
                objeto_imp_clave: $c->objeto_imp_clave,
                impuestos: $c->impuestos->map(
                    fn ($i): CfdiConceptoImpuestoData => new CfdiConceptoImpuestoData(
                        tipo: $i->tipo,
                        impuesto_clave: $i->impuesto_clave,
                        tipo_factor: $i->tipo_factor,
                        base: (string) $i->base,
                        tasa_o_cuota: $i->tasa_o_cuota !== null ? (string) $i->tasa_o_cuota : null,
                        importe: (string) $i->importe,
                    ),
                )->all(),
            ),
        )->all();

        return new CfdiData(
            tipo_comprobante: $cfdi->tipo_comprobante_clave->value,
            serie: $serie?->codigo,
            folio: $cfdi->folio !== null ? (string) $cfdi->folio : null,
            fecha: $fecha,
            lugar_expedicion: $cfdi->lugar_expedicion,
            forma_pago_clave: (string) ($cfdi->forma_pago_clave ?? ''),
            metodo_pago_clave: (string) ($cfdi->metodo_pago_clave ?? ''),
            moneda_clave: (string) ($cfdi->moneda_clave ?? 'MXN'),
            tipo_cambio: $cfdi->tipo_cambio !== null ? (string) $cfdi->tipo_cambio : null,
            uso_cfdi_clave: (string) ($cfdi->uso_cfdi_clave ?? ''),
            emisor_rfc: (string) ($emisor->rfc ?? ''),
            emisor_nombre: (string) ($emisor->razon_social ?? ''),
            emisor_regimen_fiscal: $emisorRegimen,
            receptor_rfc: (string) ($receptor->rfc ?? ''),
            receptor_nombre: (string) ($receptor->nombre_fiscal ?? ''),
            receptor_domicilio_cp: (string) ($receptor->domicilio_fiscal_cp ?? ''),
            receptor_regimen_fiscal: $receptorRegimen,
            receptor_uso_cfdi: (string) ($receptor->uso_cfdi_clave ?? ($cfdi->uso_cfdi_clave ?? '')),
            // TODO(phase-05): replace hardcoded '01' (No aplica) with a real column once
            // export CFDIs (exportacion=02/03) are in scope. Kept hardcoded for MVP.
            exportacion: '01',
            subtotal: (string) $cfdi->subtotal,
            descuento: (string) $cfdi->descuento,
            total_traslados: (string) $cfdi->total_traslados,
            total_retenciones: (string) $cfdi->total_retenciones,
            total: (string) $cfdi->total,
            conceptos: $conceptos,
            cfdi_relacionados_tipo: $tipoRelacion,
            cfdi_relacionados: $relacionados,
        );
    }
}

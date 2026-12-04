<?php

declare(strict_types=1);

namespace App\Actions\Cfdi;

use App\Data\CfdiData;
use CfdiUtils\CfdiCreator40;
use Illuminate\Support\Facades\Date;

/**
 * Builds a CFDI 4.0 XML string from a CfdiData DTO using eclipxe/cfdiutils.
 *
 * Responsibilities:
 * - Serialize Comprobante / Emisor / Receptor / Conceptos / Impuestos / CfdiRelacionados nodes.
 * - Enforce Pitfall 1 (LugarExpedicion 5-digit zero-padded preserved as-is from the DTO).
 * - Enforce Pitfall 4 (Fecha in America/Mexico_City when missing in DTO).
 * - Enforce Pitfall 8 (omit TipoCambio when Moneda=MXN).
 *
 * Pure: no DB writes, no PAC calls. Output is the unsigned (pre-sello) XML.
 */
final readonly class BuildCfdiXmlAction
{
    public function execute(CfdiData $data): string
    {
        $creator = new CfdiCreator40();
        $comprobante = $creator->comprobante();

        $fecha = $data->fecha ?? Date::now('America/Mexico_City')->format('Y-m-d\TH:i:s');

        $attributes = [
            'Serie' => $data->serie,
            'Folio' => $data->folio,
            'Fecha' => $fecha,
            'FormaPago' => $data->forma_pago_clave,
            'MetodoPago' => $data->metodo_pago_clave,
            'Moneda' => $data->moneda_clave,
            'LugarExpedicion' => $data->lugar_expedicion,
            'TipoDeComprobante' => $data->tipo_comprobante,
            'SubTotal' => $data->subtotal,
            'Descuento' => $data->descuento,
            'Total' => $data->total,
            'Exportacion' => $data->exportacion,
        ];

        // Pitfall 8: omit TipoCambio when MXN.
        if ($data->moneda_clave !== 'MXN' && $data->tipo_cambio !== null) {
            $attributes['TipoCambio'] = $data->tipo_cambio;
        }

        $comprobante->addAttributes($attributes);

        $comprobante->getEmisor()->addAttributes([
            'Rfc' => $data->emisor_rfc,
            'Nombre' => $data->emisor_nombre,
            'RegimenFiscal' => $data->emisor_regimen_fiscal,
        ]);

        $comprobante->getReceptor()->addAttributes([
            'Rfc' => $data->receptor_rfc,
            'Nombre' => $data->receptor_nombre,
            'DomicilioFiscalReceptor' => $data->receptor_domicilio_cp,
            'RegimenFiscalReceptor' => $data->receptor_regimen_fiscal,
            'UsoCFDI' => $data->receptor_uso_cfdi,
        ]);

        if ($data->cfdi_relacionados !== [] && $data->cfdi_relacionados_tipo !== null) {
            $relacionados = $comprobante->addCfdiRelacionados([
                'TipoRelacion' => $data->cfdi_relacionados_tipo,
            ]);

            foreach ($data->cfdi_relacionados as $relacionado) {
                $relacionados->addCfdiRelacionado([
                    'UUID' => $relacionado->uuid_relacionado,
                ]);
            }
        }

        foreach ($data->conceptos as $concepto) {
            $conceptoNode = $comprobante->addConcepto([
                'ClaveProdServ' => $concepto->clave_prod_serv,
                'NoIdentificacion' => $concepto->no_identificacion,
                'Cantidad' => $concepto->cantidad,
                'ClaveUnidad' => $concepto->clave_unidad,
                'Descripcion' => $concepto->descripcion,
                'ValorUnitario' => $concepto->valor_unitario,
                'Importe' => $concepto->importe,
                'Descuento' => $concepto->descuento,
                'ObjetoImp' => $concepto->objeto_imp_clave,
            ]);

            foreach ($concepto->impuestos as $impuesto) {
                $payload = [
                    'Base' => $impuesto->base,
                    'Impuesto' => $impuesto->impuesto_clave,
                    'TipoFactor' => $impuesto->tipo_factor,
                    'TasaOCuota' => $impuesto->tasa_o_cuota,
                    'Importe' => $impuesto->importe,
                ];

                if ($impuesto->tipo === 'traslado') {
                    $conceptoNode->addTraslado($payload);
                } else {
                    $conceptoNode->addRetencion($payload);
                }
            }
        }

        // cfdiutils computes Impuestos totales from the conceptos tree.
        $creator->addSumasConceptos();

        return $creator->asXml();
    }
}

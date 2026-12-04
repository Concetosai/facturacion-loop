<?php

declare(strict_types=1);

namespace App\Actions\Cfdi;

use App\Actions\Calculations\CalculateCfdiTotalsAction;
use App\Data\CfdiData;
use App\Enums\CfdiStatus;
use App\Enums\TipoDeComprobanteEnum;
use App\Models\Cfdi;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final readonly class CreateCfdiDraftAction
{
    public function __construct(
        private CalculateCfdiTotalsAction $calculateTotals,
    ) {}

    public function execute(
        CfdiData $data,
        int $emisorId,
        int $receptorId,
        ?int $invoiceSerieId = null,
    ): Cfdi {
        if ($data->conceptos === []) {
            throw new RuntimeException('El CFDI debe tener al menos un concepto.');
        }

        $totals = $this->calculateTotals->execute($data->conceptos);

        return DB::transaction(function () use ($data, $emisorId, $receptorId, $invoiceSerieId, $totals): Cfdi {
            /** @var Cfdi $cfdi */
            $cfdi = Cfdi::query()->create([
                'emisor_id' => $emisorId,
                'receptor_id' => $receptorId,
                'invoice_serie_id' => $invoiceSerieId,
                'csd_id' => null,
                'tipo_comprobante_clave' => TipoDeComprobanteEnum::from($data->tipo_comprobante),
                'folio' => null,
                'fecha' => null,
                'forma_pago_clave' => $data->forma_pago_clave,
                'metodo_pago_clave' => $data->metodo_pago_clave,
                'moneda_clave' => $data->moneda_clave,
                'tipo_cambio' => $data->tipo_cambio,
                'lugar_expedicion' => $data->lugar_expedicion,
                'uso_cfdi_clave' => $data->uso_cfdi_clave,
                'subtotal' => $totals['subtotal'],
                'descuento' => $totals['descuento'],
                'total_traslados' => $totals['total_traslados'],
                'total_retenciones' => $totals['total_retenciones'],
                'total' => $totals['total'],
                'status' => CfdiStatus::Draft,
            ]);

            foreach ($totals['conceptos'] as $orden => $concepto) {
                $conceptoModel = $cfdi->conceptos()->create([
                    'clave_prod_serv' => $concepto->clave_prod_serv,
                    'clave_unidad' => $concepto->clave_unidad,
                    'no_identificacion' => $concepto->no_identificacion,
                    'descripcion' => $concepto->descripcion,
                    'cantidad' => $concepto->cantidad,
                    'valor_unitario' => $concepto->valor_unitario,
                    'importe' => $concepto->importe,
                    'descuento' => $concepto->descuento,
                    'objeto_imp_clave' => $concepto->objeto_imp_clave,
                    'orden' => $orden,
                ]);

                foreach ($concepto->impuestos as $impuesto) {
                    $conceptoModel->impuestos()->create([
                        'tipo' => $impuesto->tipo,
                        'impuesto_clave' => $impuesto->impuesto_clave,
                        'tipo_factor' => $impuesto->tipo_factor,
                        'base' => $impuesto->base,
                        'tasa_o_cuota' => $impuesto->tasa_o_cuota,
                        'importe' => $impuesto->importe,
                    ]);
                }
            }

            foreach ($data->cfdi_relacionados as $relacionado) {
                $cfdi->cfdiRelacionados()->create([
                    'tipo_relacion_clave' => $data->cfdi_relacionados_tipo ?? $relacionado->tipo_relacion_clave,
                    'uuid_relacionado' => $relacionado->uuid_relacionado,
                ]);
            }

            return $cfdi->fresh(['conceptos.impuestos', 'cfdiRelacionados']);
        });
    }
}

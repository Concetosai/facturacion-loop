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

final readonly class UpdateCfdiDraftAction
{
    public function __construct(
        private CalculateCfdiTotalsAction $calculateTotals,
    ) {}

    public function execute(Cfdi $cfdi, CfdiData $data): Cfdi
    {
        if ($cfdi->status !== CfdiStatus::Draft) {
            throw new RuntimeException('Solo se pueden editar CFDIs en borrador.');
        }

        if ($data->conceptos === []) {
            throw new RuntimeException('El CFDI debe tener al menos un concepto.');
        }

        $totals = $this->calculateTotals->execute($data->conceptos);

        return DB::transaction(function () use ($cfdi, $data, $totals): Cfdi {
            $cfdi->conceptos()->each(function ($concepto): void {
                $concepto->impuestos()->delete();
                $concepto->delete();
            });

            $cfdi->update([
                'tipo_comprobante_clave' => TipoDeComprobanteEnum::from($data->tipo_comprobante),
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

            // Diff-based update for cfdi_relacionados: preserve rows whose
            // uuid_relacionado is still in the incoming payload; delete the
            // ones that dropped out; create new ones. This protects existing
            // IDs and avoids silent data loss on edit (WR-01).
            $incomingByUuid = [];
            foreach ($data->cfdi_relacionados as $relacionado) {
                $incomingByUuid[$relacionado->uuid_relacionado] = $relacionado;
            }

            $existing = $cfdi->cfdiRelacionados()->get()->keyBy('uuid_relacionado');

            foreach ($existing as $uuid => $row) {
                if (! array_key_exists((string) $uuid, $incomingByUuid)) {
                    $row->delete();
                }
            }

            foreach ($incomingByUuid as $uuid => $relacionado) {
                $tipo = $data->cfdi_relacionados_tipo ?? $relacionado->tipo_relacion_clave;
                if (isset($existing[$uuid])) {
                    if ($existing[$uuid]->tipo_relacion_clave !== $tipo) {
                        $existing[$uuid]->update(['tipo_relacion_clave' => $tipo]);
                    }
                } else {
                    $cfdi->cfdiRelacionados()->create([
                        'tipo_relacion_clave' => $tipo,
                        'uuid_relacionado' => $uuid,
                    ]);
                }
            }

            return $cfdi->fresh(['conceptos.impuestos', 'cfdiRelacionados']);
        });
    }
}

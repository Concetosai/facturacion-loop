<?php

declare(strict_types=1);

namespace App\Filament\Resources\CfdiResource\Pages;

use App\Actions\Cfdi\UpdateCfdiDraftAction;
use App\Data\CfdiConceptoData;
use App\Data\CfdiConceptoImpuestoData;
use App\Data\CfdiData;
use App\Data\CfdiRelacionadoData;
use App\Enums\CfdiStatus;
use App\Filament\Resources\CfdiResource;
use App\Models\Cfdi;
use App\Models\Emisor;
use App\Models\Receptor;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

final class EditCfdi extends EditRecord
{
    #[Override]
    protected static string $resource = CfdiResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var Cfdi $cfdi */
        $cfdi = $this->record;
        if ($cfdi->status !== CfdiStatus::Draft) {
            Notification::make()
                ->warning()
                ->title('Solo se pueden editar CFDIs en borrador')
                ->send();
            $this->redirect(CfdiResource::getUrl('view', ['record' => $cfdi]));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Cfdi $cfdi */
        $cfdi = $this->record;
        $cfdi->loadMissing(['conceptos.impuestos', 'cfdiRelacionados']);

        $data['tipo_comprobante'] = $cfdi->tipo_comprobante_clave->value;
        $data['cfdi_relacionados_tipo'] = $cfdi->cfdiRelacionados->first()?->tipo_relacion_clave;
        $data['cfdi_relacionados'] = $cfdi->cfdiRelacionados
            ->map(fn ($r): array => ['uuid_relacionado' => (string) $r->uuid_relacionado])
            ->values()
            ->all();
        $data['conceptos'] = $cfdi->conceptos->map(fn ($c): array => [
            'producto_id' => $c->producto_id,
            'clave_prod_serv' => $c->clave_prod_serv,
            'clave_unidad' => $c->clave_unidad,
            'descripcion' => $c->descripcion,
            'cantidad' => (string) $c->cantidad,
            'valor_unitario' => (string) $c->valor_unitario,
            'descuento' => (string) $c->descuento,
            'importe' => (string) $c->importe,
            'objeto_imp_clave' => $c->objeto_imp_clave,
            'impuestos' => $c->impuestos->map(fn ($i): array => [
                'tipo' => $i->tipo,
                'impuesto_clave' => $i->impuesto_clave,
                'tipo_factor' => $i->tipo_factor,
                'base' => (string) $i->base,
                'tasa_o_cuota' => $i->tasa_o_cuota !== null ? (string) $i->tasa_o_cuota : null,
                'importe' => (string) $i->importe,
            ])->all(),
        ])->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Cfdi $record */
        $emisor = Emisor::query()->firstOrFail();
        /** @var Receptor $receptor */
        $receptor = Receptor::query()->findOrFail((int) $data['receptor_id']);

        $dto = new CfdiData(
            tipo_comprobante: (string) $data['tipo_comprobante'],
            serie: null,
            folio: null,
            fecha: null,
            lugar_expedicion: (string) $data['lugar_expedicion'],
            forma_pago_clave: (string) $data['forma_pago_clave'],
            metodo_pago_clave: (string) $data['metodo_pago_clave'],
            moneda_clave: (string) ($data['moneda_clave'] ?? 'MXN'),
            tipo_cambio: isset($data['tipo_cambio']) && $data['tipo_cambio'] !== '' ? (string) $data['tipo_cambio'] : null,
            uso_cfdi_clave: (string) $data['uso_cfdi_clave'],
            emisor_rfc: (string) $emisor->rfc,
            emisor_nombre: (string) $emisor->razon_social,
            emisor_regimen_fiscal: (string) ($emisor->regimenesFiscales()->value('regimen_fiscal_clave') ?? ''),
            receptor_rfc: (string) $receptor->rfc,
            receptor_nombre: (string) $receptor->nombre_fiscal,
            receptor_domicilio_cp: (string) $receptor->domicilio_fiscal_cp,
            receptor_regimen_fiscal: (string) ($receptor->regimen_fiscal_clave ?? ''),
            receptor_uso_cfdi: (string) ($receptor->uso_cfdi_clave ?? $data['uso_cfdi_clave']),
            conceptos: $this->mapConceptos($data['conceptos'] ?? []),
            cfdi_relacionados_tipo: isset($data['cfdi_relacionados_tipo']) && $data['cfdi_relacionados_tipo'] !== ''
                ? (string) $data['cfdi_relacionados_tipo']
                : null,
            cfdi_relacionados: $this->mapRelacionados($data['cfdi_relacionados'] ?? [], (string) ($data['cfdi_relacionados_tipo'] ?? '')),
        );

        return resolve(UpdateCfdiDraftAction::class)->execute($record, $dto);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, CfdiConceptoData>
     */
    private function mapConceptos(array $rows): array
    {
        return array_values(array_map(static function (array $row): CfdiConceptoData {
            $cantidad = (string) ($row['cantidad'] ?? '0');
            $valor = (string) ($row['valor_unitario'] ?? '0');
            $descuento = (string) ($row['descuento'] ?? '0');
            $importe = (string) ($row['importe'] ?? bcmul($cantidad !== '' ? $cantidad : '0', $valor !== '' ? $valor : '0', 2));

            return new CfdiConceptoData(
                clave_prod_serv: (string) $row['clave_prod_serv'],
                clave_unidad: (string) $row['clave_unidad'],
                no_identificacion: isset($row['no_identificacion']) ? (string) $row['no_identificacion'] : null,
                descripcion: (string) $row['descripcion'],
                cantidad: $cantidad !== '' ? $cantidad : '0',
                valor_unitario: $valor !== '' ? $valor : '0',
                descuento: $descuento !== '' ? $descuento : '0',
                importe: $importe !== '' ? $importe : '0',
                objeto_imp_clave: (string) $row['objeto_imp_clave'],
                impuestos: array_values(array_map(static fn (array $imp): CfdiConceptoImpuestoData => new CfdiConceptoImpuestoData(
                    tipo: (string) $imp['tipo'],
                    impuesto_clave: (string) $imp['impuesto_clave'],
                    tipo_factor: (string) $imp['tipo_factor'],
                    base: (string) $imp['base'],
                    tasa_o_cuota: isset($imp['tasa_o_cuota']) && $imp['tasa_o_cuota'] !== '' ? (string) $imp['tasa_o_cuota'] : null,
                    importe: (string) $imp['importe'],
                ), $row['impuestos'] ?? [])),
            );
        }, $rows));
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, CfdiRelacionadoData>
     */
    private function mapRelacionados(array $rows, string $tipoRelacion): array
    {
        return array_values(array_filter(array_map(
            static function (array $row) use ($tipoRelacion): ?CfdiRelacionadoData {
                $uuid = isset($row['uuid_relacionado']) ? (string) $row['uuid_relacionado'] : '';
                if ($uuid === '' || $tipoRelacion === '') {
                    return null;
                }

                return new CfdiRelacionadoData(
                    tipo_relacion_clave: $tipoRelacion,
                    uuid_relacionado: $uuid,
                );
            },
            $rows
        )));
    }
}

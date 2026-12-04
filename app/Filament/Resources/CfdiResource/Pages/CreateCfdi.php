<?php

declare(strict_types=1);

namespace App\Filament\Resources\CfdiResource\Pages;

use App\Actions\Cfdi\CreateCfdiDraftAction;
use App\Data\CfdiConceptoData;
use App\Data\CfdiConceptoImpuestoData;
use App\Data\CfdiData;
use App\Data\CfdiRelacionadoData;
use App\Filament\Resources\CfdiResource;
use App\Models\Emisor;
use App\Models\Receptor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Override;
use RuntimeException;

final class CreateCfdi extends CreateRecord
{
    #[Override]
    protected static string $resource = CfdiResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $emisor = Emisor::query()->first();
        if ($emisor === null) {
            throw new RuntimeException('No hay Emisor configurado. Configure el emisor antes de crear un CFDI.');
        }

        $receptorId = (int) $data['receptor_id'];
        /** @var Receptor $receptor */
        $receptor = Receptor::query()->findOrFail($receptorId);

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
            cfdi_relacionados_tipo: $data['cfdi_relacionados_tipo'] ?? null,
            cfdi_relacionados: $this->mapRelacionados($data['cfdi_relacionados'] ?? [], (string) ($data['cfdi_relacionados_tipo'] ?? '')),
        );

        return resolve(CreateCfdiDraftAction::class)->execute(
            data: $dto,
            emisorId: $emisor->id,
            receptorId: $receptorId,
            invoiceSerieId: isset($data['invoice_serie_id']) ? (int) $data['invoice_serie_id'] : null,
        );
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
    private function mapRelacionados(array $rows, string $tipoRelacionClave): array
    {
        return array_values(array_filter(array_map(static function (array $row) use ($tipoRelacionClave): ?CfdiRelacionadoData {
            $uuid = isset($row['uuid_relacionado']) ? (string) $row['uuid_relacionado'] : '';
            if ($uuid === '') {
                return null;
            }

            return new CfdiRelacionadoData(
                tipo_relacion_clave: $tipoRelacionClave,
                uuid_relacionado: $uuid,
            );
        }, $rows)));
    }
}

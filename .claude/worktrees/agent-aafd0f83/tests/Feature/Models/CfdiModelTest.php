<?php

declare(strict_types=1);

use App\Enums\CfdiStatus;
use App\Models\Cfdi;
use App\Models\CfdiConcepto;
use App\Models\CfdiConceptoImpuesto;
use App\Models\CfdiRelacionado;
use App\Models\ClaveProdServ;
use App\Models\ClaveUnidad;
use App\Models\FormaPago;
use App\Models\Impuesto;
use App\Models\MetodoPago;
use App\Models\ObjetoImp;
use App\Models\TipoDeComprobante;
use App\Models\TipoFactor;
use App\Models\TipoRelacion;
use App\Models\UsoCfdi;

beforeEach(function (): void {
    TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
    FormaPago::factory()->create(['clave' => '01', 'descripcion' => 'Efectivo']);
    MetodoPago::factory()->create(['clave' => 'PUE', 'descripcion' => 'Pago en una sola exhibición']);
    UsoCfdi::factory()->create(['clave' => 'G03', 'descripcion' => 'Gastos en general']);
    ClaveProdServ::factory()->create(['clave' => '01010101', 'descripcion' => 'No existe en el catálogo']);
    ClaveUnidad::factory()->create(['clave' => 'E48', 'nombre' => 'Unidad de servicio']);
    ObjetoImp::factory()->create(['clave' => '02', 'descripcion' => 'Sí objeto de impuesto']);
    Impuesto::factory()->create(['clave' => '002', 'descripcion' => 'IVA']);
    TipoFactor::factory()->create(['clave' => 'Tasa', 'descripcion' => 'Tasa']);
    TipoRelacion::factory()->create(['clave' => '01', 'descripcion' => 'Nota de crédito']);
});

it('persists a Cfdi in Draft status without folio', function (): void {
    $cfdi = Cfdi::factory()->create();

    expect($cfdi)->toBeInstanceOf(Cfdi::class)
        ->and($cfdi->status)->toBe(CfdiStatus::Draft)
        ->and($cfdi->folio)->toBeNull()
        ->and($cfdi->fecha)->toBeNull()
        ->and($cfdi->lugar_expedicion)->toBe('06600');
});

it('has conceptos HasMany relationship', function (): void {
    $cfdi = Cfdi::factory()->create();
    CfdiConcepto::factory()->create(['cfdi_id' => $cfdi->id]);
    CfdiConcepto::factory()->create(['cfdi_id' => $cfdi->id]);

    expect($cfdi->conceptos)->toHaveCount(2)
        ->and($cfdi->conceptos->first())->toBeInstanceOf(CfdiConcepto::class);
});

it('has cfdiRelacionados HasMany relationship', function (): void {
    $cfdi = Cfdi::factory()->create();
    CfdiRelacionado::factory()->create(['cfdi_id' => $cfdi->id]);

    expect($cfdi->cfdiRelacionados)->toHaveCount(1)
        ->and($cfdi->cfdiRelacionados->first())->toBeInstanceOf(CfdiRelacionado::class)
        ->and($cfdi->cfdiRelacionados->first()->tipo_relacion_clave)->toBe('01');
});

it('concepto has impuestos HasMany relationship', function (): void {
    $cfdi = Cfdi::factory()->create();
    $concepto = CfdiConcepto::factory()->create(['cfdi_id' => $cfdi->id]);
    CfdiConceptoImpuesto::factory()->create(['cfdi_concepto_id' => $concepto->id]);

    expect($concepto->impuestos)->toHaveCount(1)
        ->and($concepto->impuestos->first())->toBeInstanceOf(CfdiConceptoImpuesto::class)
        ->and($concepto->impuestos->first()->impuesto_clave)->toBe('002');
});

it('CfdiBuilder::whereDraft filters by status', function (): void {
    Cfdi::factory()->count(2)->create();
    Cfdi::factory()->stamped()->create();

    expect(Cfdi::query()->whereDraft()->count())->toBe(2)
        ->and(Cfdi::query()->whereStamped()->count())->toBe(1);
});

it('stamped state produces uuid and Stamped status', function (): void {
    $cfdi = Cfdi::factory()->stamped()->create();

    expect($cfdi->status)->toBe(CfdiStatus::Stamped)
        ->and($cfdi->uuid)->not->toBeNull()
        ->and($cfdi->folio)->toBe(1)
        ->and($cfdi->fecha)->not->toBeNull();
});

it('cascades delete to conceptos when force deleted', function (): void {
    $cfdi = Cfdi::factory()->create();
    CfdiConcepto::factory()->create(['cfdi_id' => $cfdi->id]);

    $cfdi->forceDelete();

    expect(CfdiConcepto::query()->where('cfdi_id', $cfdi->id)->count())->toBe(0);
});

it('supports soft delete', function (): void {
    $cfdi = Cfdi::factory()->create();
    $id = $cfdi->id;

    $cfdi->delete();

    expect(Cfdi::query()->find($id))->toBeNull()
        ->and(Cfdi::withTrashed()->find($id))->not->toBeNull();
});

<?php

declare(strict_types=1);

use App\Models\Cfdi;
use App\Models\Emisor;
use App\Models\InvoiceSerie;
use App\Models\TipoDeComprobante;
use Illuminate\Database\UniqueConstraintViolationException;

beforeEach(function (): void {
    TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
});

it('creates an InvoiceSerie with siguiente_folio=1', function (): void {
    $serie = InvoiceSerie::factory()->create();

    expect($serie)->toBeInstanceOf(InvoiceSerie::class)
        ->and($serie->siguiente_folio)->toBe(1)
        ->and($serie->activo)->toBeTrue()
        ->and($serie->codigo)->toBeString();
});

it('belongs to an Emisor', function (): void {
    $emisor = Emisor::factory()->create();
    $serie = InvoiceSerie::factory()->create(['emisor_id' => $emisor->id]);

    expect($serie->emisor)->toBeInstanceOf(Emisor::class)
        ->and($serie->emisor->id)->toBe($emisor->id);
});

it('enforces unique (emisor_id, codigo) combination', function (): void {
    $emisor = Emisor::factory()->create();
    InvoiceSerie::factory()->create(['emisor_id' => $emisor->id, 'codigo' => 'A01']);

    expect(fn () => InvoiceSerie::factory()->create(['emisor_id' => $emisor->id, 'codigo' => 'A01']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('has cfdis HasMany relationship', function (): void {
    $serie = InvoiceSerie::factory()->create();
    Cfdi::factory()->create([
        'emisor_id' => $serie->emisor_id,
        'invoice_serie_id' => $serie->id,
    ]);

    expect($serie->cfdis)->toHaveCount(1)
        ->and($serie->cfdis->first())->toBeInstanceOf(Cfdi::class);
});

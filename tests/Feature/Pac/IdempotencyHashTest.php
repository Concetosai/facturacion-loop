<?php

declare(strict_types=1);

use App\Enums\TipoDeComprobanteEnum;
use App\Models\Cfdi;
use App\Models\Emisor;
use App\Models\Receptor;
use App\Services\Pac\Support\IdempotencyHash;
use Illuminate\Support\Facades\Date;

function idempotencyHashMakeCfdi(array $overrides = []): Cfdi
{
    $cfdi = new Cfdi();
    $cfdi->setRawAttributes(array_merge([
        'emisor_id' => 1,
        'receptor_id' => 1,
        'invoice_serie_id' => 1,
        'folio' => 42,
        'fecha' => '2026-04-15 10:00:00',
        'total' => '1160.00',
        'moneda_clave' => 'MXN',
        'tipo_comprobante_clave' => TipoDeComprobanteEnum::Ingreso->value,
    ], $overrides));

    $emisor = new Emisor();
    $emisor->setRawAttributes(['rfc' => 'ABC010101AAA']);

    $receptor = new Receptor();
    $receptor->setRawAttributes(['rfc' => 'XYZ010101AAA']);

    $cfdi->setRelation('emisor', $emisor);
    $cfdi->setRelation('receptor', $receptor);

    return $cfdi;
}

it('produces a deterministic sha256 hex of 64 chars', function (): void {
    $cfdi = idempotencyHashMakeCfdi();

    $hasher = new IdempotencyHash;
    $first = $hasher->compute($cfdi);
    $second = $hasher->compute($cfdi);

    expect($first)
        ->toBeString()
        ->toHaveLength(64)
        ->and($first)->toBe($second);
});

it('is not affected by xml_pre_stamp mutations on retry', function (): void {
    $cfdi = idempotencyHashMakeCfdi();

    $cfdi->xml_pre_stamp = '<first-sealed/>';

    $hashA = (new IdempotencyHash)->compute($cfdi);

    $cfdi->xml_pre_stamp = '<second-different-sello/>';
    $hashB = (new IdempotencyHash)->compute($cfdi);

    expect($hashA)->toBe($hashB);
});

it('changes the hash when fecha changes', function (): void {
    $cfdi = idempotencyHashMakeCfdi();

    $hasher = new IdempotencyHash;
    $hashA = $hasher->compute($cfdi);

    $cfdi->fecha = Date::parse('2026-04-16T11:00:00');
    $hashB = $hasher->compute($cfdi);

    expect($hashA)->not->toBe($hashB);
});

it('produces different hashes for different totals on same emisor/serie/folio', function (): void {
    $cfdiA = idempotencyHashMakeCfdi(['total' => '100.00']);
    $cfdiB = idempotencyHashMakeCfdi(['total' => '200.00']);

    $hasher = new IdempotencyHash;
    expect($hasher->compute($cfdiA))->not->toBe($hasher->compute($cfdiB));
});

it('produces different hashes before and after folio assignment', function (): void {
    $cfdi = idempotencyHashMakeCfdi(['folio' => null]);

    $hasher = new IdempotencyHash;
    $hashBefore = $hasher->compute($cfdi);

    $cfdi->folio = 42;
    $hashAfter = $hasher->compute($cfdi);

    expect($hashBefore)->not->toBe($hashAfter);
});

it('changes the hash when folio changes', function (): void {
    $cfdi = idempotencyHashMakeCfdi(['folio' => 1]);

    $hasher = new IdempotencyHash;
    $hashA = $hasher->compute($cfdi);

    $cfdi->folio = 2;
    $hashB = $hasher->compute($cfdi);

    expect($hashA)->not->toBe($hashB);
});

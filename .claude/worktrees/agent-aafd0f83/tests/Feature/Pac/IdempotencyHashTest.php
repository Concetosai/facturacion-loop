<?php

declare(strict_types=1);

use App\Models\Cfdi;
use App\Models\Emisor;
use App\Services\Pac\Support\IdempotencyHash;

it('produces a deterministic sha256 hex of 64 chars', function (): void {
    $emisor = Emisor::factory()->make(['rfc' => 'AAA010101AAA']);
    $cfdi = Cfdi::factory()->make([
        'folio' => 42,
        'fecha' => now()->setTime(12, 0, 0),
        'xml_pre_stamp' => '<cfdi:Comprobante Folio="42"/>',
        'invoice_serie_id' => 7,
    ]);
    $cfdi->setRelation('emisor', $emisor);

    $hasher = new IdempotencyHash;
    $first = $hasher->compute($cfdi);
    $second = $hasher->compute($cfdi);

    expect($first)
        ->toBeString()
        ->toHaveLength(64)
        ->and($first)->toBe($second);
});

it('changes the hash when folio changes', function (): void {
    $emisor = Emisor::factory()->make(['rfc' => 'AAA010101AAA']);
    $cfdi = Cfdi::factory()->make([
        'folio' => 1,
        'fecha' => now()->setTime(12, 0, 0),
        'xml_pre_stamp' => '<cfdi:Comprobante/>',
        'invoice_serie_id' => 7,
    ]);
    $cfdi->setRelation('emisor', $emisor);

    $hasher = new IdempotencyHash;
    $hashA = $hasher->compute($cfdi);

    $cfdi->folio = 2;
    $hashB = $hasher->compute($cfdi);

    expect($hashA)->not->toBe($hashB);
});

it('changes the hash when xml_pre_stamp changes', function (): void {
    $emisor = Emisor::factory()->make(['rfc' => 'AAA010101AAA']);
    $cfdi = Cfdi::factory()->make([
        'folio' => 1,
        'fecha' => now()->setTime(12, 0, 0),
        'xml_pre_stamp' => '<cfdi:Comprobante A="1"/>',
        'invoice_serie_id' => 7,
    ]);
    $cfdi->setRelation('emisor', $emisor);

    $hasher = new IdempotencyHash;
    $hashA = $hasher->compute($cfdi);

    $cfdi->xml_pre_stamp = '<cfdi:Comprobante A="2"/>';
    $hashB = $hasher->compute($cfdi);

    expect($hashA)->not->toBe($hashB);
});

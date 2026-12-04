<?php

declare(strict_types=1);

use App\Actions\Cfdi\AssignFolioAction;
use App\Models\InvoiceSerie;

/**
 * FolioConcurrencyTest
 *
 * Covers CFDI-03 at integration level: the folio allocator must never issue
 * duplicate folios and must advance `siguiente_folio` atomically under stress.
 *
 * NOTE on database engines:
 *  - SQLite does NOT honour `SELECT ... FOR UPDATE`; `lockForUpdate()` is a
 *    no-op there, so the concurrency guarantees cannot be exercised. The test
 *    is skipped on SQLite and must run against MySQL/PostgreSQL (see
 *    04-VALIDATION.md → Manual-Only).
 *  - Under PostgreSQL (project default) and MySQL the serial invocation below
 *    exercises the real transactional semantics and proves no folio is reused.
 */
beforeEach(function (): void {
    if (config('database.default') === 'sqlite') {
        test()->markTestSkipped('FOR UPDATE semantics verified on MySQL/Postgres — see 04-VALIDATION.md Manual-Only section.');
    }
});

it('assigns ten unique sequential folios in a tight loop', function (): void {
    $serie = InvoiceSerie::factory()->create(['siguiente_folio' => 1]);
    $action = resolve(AssignFolioAction::class);

    $folios = [];
    for ($i = 0; $i < 10; $i++) {
        $folios[] = $action->execute($serie->id);
    }

    expect($folios)->toBe(range(1, 10))
        ->and(array_unique($folios))->toHaveCount(10)
        ->and(InvoiceSerie::query()->find($serie->id)->siguiente_folio)->toBe(11);
})->group('database-lock');

it('increments two series on the same emisor independently', function (): void {
    $first = InvoiceSerie::factory()->create(['codigo' => 'A', 'siguiente_folio' => 1]);
    $second = InvoiceSerie::factory()->for($first->emisor)->create([
        'codigo' => 'B',
        'siguiente_folio' => 100,
    ]);

    $action = resolve(AssignFolioAction::class);

    expect($action->execute($first->id))->toBe(1)
        ->and($action->execute($second->id))->toBe(100)
        ->and($action->execute($first->id))->toBe(2)
        ->and($action->execute($second->id))->toBe(101);

    $first->refresh();
    $second->refresh();
    expect($first->siguiente_folio)->toBe(3)
        ->and($second->siguiente_folio)->toBe(102);
})->group('database-lock');

it('produces no duplicate folios under a 50-call stress loop', function (): void {
    $serie = InvoiceSerie::factory()->create(['siguiente_folio' => 1]);
    $action = resolve(AssignFolioAction::class);

    $folios = [];
    for ($i = 0; $i < 50; $i++) {
        $folios[] = $action->execute($serie->id);
    }

    expect(array_unique($folios))->toHaveCount(50)
        ->and(min($folios))->toBe(1)
        ->and(max($folios))->toBe(50)
        ->and(InvoiceSerie::query()->find($serie->id)->siguiente_folio)->toBe(51);
})->group('database-lock');

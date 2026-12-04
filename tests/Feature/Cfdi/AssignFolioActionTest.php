<?php

declare(strict_types=1);

use App\Actions\Cfdi\AssignFolioAction;
use App\Models\InvoiceSerie;
use Illuminate\Database\Eloquent\ModelNotFoundException;

it('returns sequential folios and increments siguiente_folio', function (): void {
    $serie = InvoiceSerie::factory()->create(['siguiente_folio' => 10]);

    $first = resolve(AssignFolioAction::class)->execute($serie->id);
    $second = resolve(AssignFolioAction::class)->execute($serie->id);

    expect($first)->toBe(10)
        ->and($second)->toBe(11);

    $serie->refresh();
    expect($serie->siguiente_folio)->toBe(12);
});

it('starts from siguiente_folio 1 by default', function (): void {
    $serie = InvoiceSerie::factory()->create(['siguiente_folio' => 1]);

    $folio = resolve(AssignFolioAction::class)->execute($serie->id);

    expect($folio)->toBe(1);
});

it('assigns a folio from an active serie', function (): void {
    $serie = InvoiceSerie::factory()->create(['activo' => true, 'siguiente_folio' => 5]);

    $folio = resolve(AssignFolioAction::class)->execute($serie->id);

    expect($folio)->toBe(5);
});

it('refuses to assign a folio from an inactive serie', function (): void {
    $serie = InvoiceSerie::factory()->create(['activo' => false, 'siguiente_folio' => 5]);

    resolve(AssignFolioAction::class)->execute($serie->id);
})->throws(ModelNotFoundException::class);

it('uses DB transaction with lockForUpdate', function (): void {
    $sourcePath = base_path('app/Actions/Cfdi/AssignFolioAction.php');
    $source = file_get_contents($sourcePath);

    expect($source)
        ->toContain('lockForUpdate')
        ->toContain('DB::transaction');
});

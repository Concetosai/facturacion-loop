<?php

declare(strict_types=1);

use App\Enums\CfdiStatus;
use App\Filament\Resources\CfdiResource\Pages\ListCfdis;
use App\Jobs\StampCfdiJob;
use App\Models\Cfdi;
use App\Models\TipoDeComprobante;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;

beforeEach(function (): void {
    TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
    $this->actingAs(User::factory()->create());
});

it('dispatches StampCfdiJob and leaves status Draft so StampCfdiAction can own the transition', function (): void {
    Bus::fake();

    /** @var Cfdi $cfdi */
    $cfdi = Cfdi::factory()->create();

    Livewire::test(ListCfdis::class)
        ->callAction(TestAction::make('timbrar')->table($cfdi))
        ->assertNotified();

    Bus::assertDispatched(fn (StampCfdiJob $job): bool => $job->cfdi->is($cfdi));

    // Filament action no longer pre-mutates status — StampCfdiAction's Phase 1
    // is responsible for the Draft→Pending transition (CR-01 fix).
    expect($cfdi->fresh()->status)->toBe(CfdiStatus::Draft);
});

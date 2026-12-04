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

it('dispatches StampCfdiJob and flips status to pending when admin triggers timbrar', function (): void {
    Bus::fake();

    /** @var Cfdi $cfdi */
    $cfdi = Cfdi::factory()->create();

    Livewire::test(ListCfdis::class)
        ->callAction(TestAction::make('timbrar')->table($cfdi))
        ->assertNotified();

    Bus::assertDispatched(
        StampCfdiJob::class,
        fn (StampCfdiJob $job): bool => $job->cfdi->is($cfdi),
    );

    expect($cfdi->fresh()->status)->toBe(CfdiStatus::Pending);
});

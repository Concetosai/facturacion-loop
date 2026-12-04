<?php

declare(strict_types=1);

use App\Jobs\StampCfdiJob;
use App\Models\Cfdi;
use App\Models\Emisor;
use App\Models\Receptor;
use App\Models\TipoDeComprobante;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Bus;

beforeEach(function (): void {
    TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
});

it('dispatches job on queue', function (): void {
    Bus::fake();

    $emisor = Emisor::factory()->create();
    $receptor = Receptor::factory()->create();
    $cfdi = Cfdi::factory()->create([
        'emisor_id' => $emisor->id,
        'receptor_id' => $receptor->id,
    ]);

    dispatch(new StampCfdiJob($cfdi));

    Bus::assertDispatched(StampCfdiJob::class);
});

it('is async (implements ShouldQueue)', function (): void {
    $reflection = new ReflectionClass(StampCfdiJob::class);
    expect($reflection->implementsInterface(ShouldQueue::class))->toBeTrue();
});

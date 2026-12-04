<?php

declare(strict_types=1);

use App\Filament\Resources\ProductoResource\Pages\ListProductos;
use App\Models\ClaveProdServ;
use App\Models\ClaveUnidad;
use App\Models\ObjetoImp;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('scout.driver', 'collection');

    ClaveProdServ::factory()->create(['clave' => '01010101', 'descripcion' => 'No existe en el catálogo']);
    ClaveUnidad::factory()->create(['clave' => 'E48', 'nombre' => 'Unidad de servicio']);
    ObjetoImp::factory()->create(['clave' => '02', 'descripcion' => 'Sí objeto de impuesto']);

    $this->actingAs(User::factory()->create());
});

it('filters the list via Scout when user searches by descripcion', function (): void {
    $match = Producto::factory()->create(['descripcion' => 'Servicio de asesoría técnica especializada']);
    $other = Producto::factory()->create(['descripcion' => 'Paquete de consumibles oficina']);

    Livewire::test(ListProductos::class)
        ->searchTable('asesoría técnica')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
});

it('filters the list via Scout when user searches by clave SAT', function (): void {
    ClaveProdServ::factory()->create(['clave' => '43232408', 'descripcion' => 'Routers de red']);

    $match = Producto::factory()->create([
        'clave_prod_serv' => '43232408',
        'descripcion' => 'Producto alfa',
    ]);
    $other = Producto::factory()->create(['descripcion' => 'Producto beta']);

    Livewire::test(ListProductos::class)
        ->searchTable('43232408')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);
});

it('returns no records when Scout finds no match', function (): void {
    Producto::factory()->count(2)->create();

    Livewire::test(ListProductos::class)
        ->searchTable('zzz-no-hay-coincidencias-zzz')
        ->assertCountTableRecords(0);
});

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (app()->environment('local')) {
    User::firstOrCreate(
        ['email' => 'test@example.com'],
        [
            'name' => 'Test User',
            'password' => bcrypt('password'),
        ]
    );
}

        $this->call([
            RegimenFiscalSeeder::class,
            UsoCfdiSeeder::class,
            FormaPagoSeeder::class,
            MetodoPagoSeeder::class,
            CurrencySeeder::class,
            TipoDeComprobanteSeeder::class,
            ImpuestoSeeder::class,
            TipoFactorSeeder::class,
            TasaOCuotaSeeder::class,
            ObjetoImpSeeder::class,
            TipoRelacionSeeder::class,
            ClaveProdServSeeder::class,
            ClaveUnidadSeeder::class,
            CustomUnitSeeder::class,
            TariffClassificationSeeder::class,
            CountrySeeder::class,
            StateSeeder::class,
            IncotermSeeder::class,
            AdminUserSeeder::class,
            CountrySeeder::class,
            StateSeeder::class,
            IncotermSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
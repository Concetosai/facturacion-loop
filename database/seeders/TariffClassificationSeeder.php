<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class TariffClassificationSeeder extends Seeder
{
    public function run(): void
    {
        $xlsPath = database_path('data/c_FraccionArancelaria_20240513.xls');

        if (! file_exists($xlsPath)) {
            $this->command->warn(sprintf('XLS not found: %s. Skipping.', $xlsPath));

            return;
        }

        $this->command->info('Loading c_FraccionArancelaria XLS (~11,500 rows, takes ~30s)...');

        $reader = IOFactory::createReaderForFile($xlsPath);
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($xlsPath);
        $sheet = $spreadsheet->getSheetByName('c_FraccionArancelaria') ?? $spreadsheet->getSheet(0);

        /** @var array<string, true> $validUnits */
        $validUnits = DB::table('custom_units')->pluck('code')->flip()->all();

        if ($validUnits === []) {
            $this->command->error('custom_units is empty. Run CustomUnitSeeder first.');

            return;
        }

        $now = now();
        $chunk = [];
        $total = 0;
        $skipped = 0;
        $highestRow = $sheet->getHighestRow();

        for ($row = 6; $row <= $highestRow; $row++) {
            $code = mb_trim($sheet->getCell('A'.$row)->getFormattedValue());
            $name = mb_trim($sheet->getCell('B'.$row)->getFormattedValue());
            $unit = mb_trim($sheet->getCell('E'.$row)->getFormattedValue());
            if ($code === '') {
                continue;
            }

            if ($name === '') {
                continue;
            }

            if ($unit === '') {
                continue;
            }

            if (! isset($validUnits[$unit])) {
                $skipped++;

                continue;
            }

            $chunk[] = [
                'code' => $code,
                'name' => $name,
                'custom_unit_code' => $unit,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($chunk) >= 1000) {
                DB::table('tariff_classifications')->upsert(
                    $chunk,
                    uniqueBy: ['code'],
                    update: ['name', 'custom_unit_code', 'updated_at']
                );
                $total += count($chunk);
                $chunk = [];
            }
        }

        if ($chunk !== []) {
            DB::table('tariff_classifications')->upsert(
                $chunk,
                uniqueBy: ['code'],
                update: ['name', 'custom_unit_code', 'updated_at']
            );
            $total += count($chunk);
        }

        $this->command->info(sprintf('Seeded %d tariff_classifications.', $total));

        if ($skipped > 0) {
            $this->command->warn(sprintf('Skipped %d rows with unknown custom_unit_code.', $skipped));
        }
    }
}

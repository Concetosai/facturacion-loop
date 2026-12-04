<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class CustomUnitSeeder extends Seeder
{
    public function run(): void
    {
        $xlsPath = database_path('data/c_UnidadAduana20.xls');

        if (! file_exists($xlsPath)) {
            $this->command->warn(sprintf('XLS not found: %s. Skipping.', $xlsPath));

            return;
        }

        $reader = IOFactory::createReaderForFile($xlsPath);
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($xlsPath);
        $sheet = $spreadsheet->getSheetByName('c_UnidadAduana') ?? $spreadsheet->getSheet(0);

        $now = now();
        $chunk = [];
        $highestRow = $sheet->getHighestRow();

        for ($row = 6; $row <= $highestRow; $row++) {
            $code = mb_trim($sheet->getCell('A'.$row)->getFormattedValue());
            $name = mb_trim($sheet->getCell('B'.$row)->getFormattedValue());
            if ($code === '') {
                continue;
            }

            if ($name === '') {
                continue;
            }

            $chunk[] = [
                'code' => $code,
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($chunk !== []) {
            DB::table('custom_units')->upsert(
                $chunk,
                uniqueBy: ['code'],
                update: ['name', 'updated_at']
            );
        }

        $this->command->info(sprintf('Seeded %d custom_units.', count($chunk)));
    }
}

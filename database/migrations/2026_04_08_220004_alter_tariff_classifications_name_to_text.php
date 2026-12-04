<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Some SAT fracciones arancelarias have descriptions longer than 255 chars
     * (e.g. chapter 0304.51 lists 14+ species names in a single name field).
     * Widen the column to TEXT so the full SAT source can be seeded.
     */
    public function up(): void
    {
        Schema::table('tariff_classifications', function (Blueprint $table): void {
            $table->text('name')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tariff_classifications', function (Blueprint $table): void {
            $table->string('name')->change();
        });
    }
};

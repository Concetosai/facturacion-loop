<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('currencies', function (Blueprint $table): void {
            $table->dropColumn('id');
            $table->renameColumn('code', 'clave');
            $table->renameColumn('name', 'descripcion');
        });

        Schema::table('currencies', function (Blueprint $table): void {
            $table->primary('clave');
            $table->decimal('porcentaje_variacion', 8, 2)->nullable()->after('decimals');
            $table->date('vigencia_inicio')->nullable()->after('porcentaje_variacion');
            $table->date('vigencia_fin')->nullable()->after('vigencia_inicio');
        });
    }

    public function down(): void
    {
        Schema::table('currencies', function (Blueprint $table): void {
            $table->dropPrimary('currencies_pkey');
            $table->dropColumn(['porcentaje_variacion', 'vigencia_inicio', 'vigencia_fin']);
            $table->renameColumn('clave', 'code');
            $table->renameColumn('descripcion', 'name');
        });

        Schema::table('currencies', function (Blueprint $table): void {
            $table->id()->first();
        });
    }
};

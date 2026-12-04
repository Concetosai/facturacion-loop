<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cfdi_relacionados', function (Blueprint $table): void {
            $table->unique(['cfdi_id', 'uuid_relacionado'], 'cfdi_relacionados_cfdi_id_uuid_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cfdi_relacionados', function (Blueprint $table): void {
            $table->dropUnique('cfdi_relacionados_cfdi_id_uuid_unique');
        });
    }
};

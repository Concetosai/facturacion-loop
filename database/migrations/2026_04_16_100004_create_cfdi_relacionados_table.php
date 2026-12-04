<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cfdi_relacionados', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cfdi_id')->constrained('cfdis')->cascadeOnDelete();
            $table->string('tipo_relacion_clave', 5);
            $table->uuid('uuid_relacionado');
            $table->timestamps();

            $table->foreign('tipo_relacion_clave')->references('clave')->on('tipos_relacion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cfdi_relacionados');
    }
};

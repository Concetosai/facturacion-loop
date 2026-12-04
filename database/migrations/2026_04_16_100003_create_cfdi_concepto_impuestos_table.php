<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cfdi_concepto_impuestos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cfdi_concepto_id')->constrained('cfdi_conceptos')->cascadeOnDelete();
            $table->string('tipo', 10);
            $table->string('impuesto_clave', 5);
            $table->string('tipo_factor', 10);
            $table->decimal('base', 18, 6);
            $table->decimal('tasa_o_cuota', 12, 6)->nullable();
            $table->decimal('importe', 18, 2);
            $table->timestamps();

            $table->foreign('impuesto_clave')->references('clave')->on('impuestos');
            $table->foreign('tipo_factor')->references('clave')->on('tipos_factor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cfdi_concepto_impuestos');
    }
};

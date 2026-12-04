<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('producto_aduanas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('producto_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('fraccion_arancelaria_code', 50);
            $table->string('unidad_aduana_clave', 3);
            $table->decimal('conversion_factor', 10, 6)->default(1.0);
            $table->string('marca')->nullable();
            $table->string('modelo')->nullable();
            $table->string('submodelo')->nullable();
            $table->text('notas')->nullable();
            $table->foreign('fraccion_arancelaria_code')->references('code')->on('tariff_classifications');
            $table->foreign('unidad_aduana_clave')->references('code')->on('custom_units');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('producto_aduanas');
    }
};

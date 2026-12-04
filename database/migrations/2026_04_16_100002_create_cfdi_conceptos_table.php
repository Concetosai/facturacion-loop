<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cfdi_conceptos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cfdi_id')->constrained('cfdis')->cascadeOnDelete();
            $table->foreignId('producto_id')->nullable()->constrained('productos')->nullOnDelete();
            $table->string('clave_prod_serv', 20);
            $table->string('clave_unidad', 10);
            $table->string('no_identificacion', 100)->nullable();
            $table->text('descripcion');
            $table->decimal('cantidad', 18, 6);
            $table->decimal('valor_unitario', 18, 6);
            $table->decimal('importe', 18, 2);
            $table->decimal('descuento', 18, 2)->default(0);
            $table->string('objeto_imp_clave', 5);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->foreign('clave_prod_serv')->references('clave')->on('claves_prod_serv');
            $table->foreign('clave_unidad')->references('clave')->on('claves_unidad');
            $table->foreign('objeto_imp_clave')->references('clave')->on('objetos_imp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cfdi_conceptos');
    }
};

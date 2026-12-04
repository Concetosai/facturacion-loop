<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_series', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('emisor_id')->constrained('emisores')->cascadeOnDelete();
            $table->string('codigo', 25);
            $table->unsignedBigInteger('siguiente_folio')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['emisor_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_series');
    }
};

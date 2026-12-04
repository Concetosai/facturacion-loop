<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('csds', function (Blueprint $table): void {
            $table->string('no_certificado', 50)->change();
        });
    }

    public function down(): void
    {
        Schema::table('csds', function (Blueprint $table): void {
            $table->string('no_certificado', 40)->change();
        });
    }
};

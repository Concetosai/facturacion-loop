<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cfdis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('emisor_id')->constrained('emisores')->cascadeOnDelete();
            $table->foreignId('receptor_id')->constrained('receptores')->cascadeOnDelete();
            $table->foreignId('csd_id')->nullable()->constrained('csds')->nullOnDelete();
            $table->foreignId('invoice_serie_id')->nullable()->constrained('invoice_series')->nullOnDelete();

            $table->string('tipo_comprobante_clave', 5);
            $table->unsignedBigInteger('folio')->nullable();
            $table->timestamp('fecha')->nullable();

            $table->string('forma_pago_clave', 10)->nullable();
            $table->string('metodo_pago_clave', 10)->nullable();
            $table->string('moneda_clave', 3)->default('MXN');
            $table->decimal('tipo_cambio', 12, 6)->nullable();

            $table->char('lugar_expedicion', 5);
            $table->string('uso_cfdi_clave', 10)->nullable();

            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('descuento', 18, 2)->default(0);
            $table->decimal('total_traslados', 18, 2)->default(0);
            $table->decimal('total_retenciones', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);

            $table->string('status', 20)->default('draft');

            $table->longText('xml_pre_stamp')->nullable();
            $table->longText('xml_stamped')->nullable();

            $table->uuid('uuid')->nullable()->unique();
            $table->string('no_certificado_sat', 20)->nullable();
            $table->timestamp('fecha_timbrado')->nullable();
            $table->text('sello_sat')->nullable();
            $table->string('rfc_prov_certif', 13)->nullable();

            $table->string('idempotency_hash', 64)->nullable()->index();
            $table->text('error_message')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->unique(['emisor_id', 'invoice_serie_id', 'folio']);

            $table->foreign('tipo_comprobante_clave')->references('clave')->on('tipos_comprobante');
            $table->foreign('forma_pago_clave')->references('clave')->on('formas_pago');
            $table->foreign('metodo_pago_clave')->references('clave')->on('metodos_pago');
            $table->foreign('uso_cfdi_clave')->references('clave')->on('usos_cfdi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cfdis');
    }
};

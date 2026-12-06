<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Envios (uma encomenda por pedido) com código de rastreamento,
     * transportadora, etiqueta, previsão de entrega e status logístico.
     */
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('carrier_id')->constrained()->restrictOnDelete();
            $table->string('tracking_code', 40)->nullable()->unique();
            $table->string('status', 20)->default('pending'); // pending|label_created|in_transit|out_for_delivery|delivered|exception|failed|canceled
            $table->string('service')->nullable(); // ex.: SEDEX, PAC
            $table->string('label_path')->nullable();
            $table->date('estimated_delivery')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('last_event_at')->nullable();
            $table->timestamp('delay_notified_at')->nullable(); // alerta de atraso já enviado
            $table->json('raw')->nullable(); // último payload cru da transportadora
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Eventos de rastreamento (histórico completo de movimentações).
     * `carrier_event_id` único por envio garante IDEMPOTÊNCIA de webhooks:
     * o mesmo evento recebido duas vezes é ignorado.
     */
    public function up(): void
    {
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30); // status da transportadora (ex.: in_transit)
            $table->text('description');
            $table->string('location')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->string('carrier_event_id', 100)->nullable();
            $table->json('raw')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['shipment_id', 'carrier_event_id']);
            $table->index('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_events');
    }
};

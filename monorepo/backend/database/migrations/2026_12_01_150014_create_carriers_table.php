<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transportadoras registradas (Correios, Jadlog, Melhor Envio...).
     * Cada uma tem o SEU segredo de webhook, usado para validar a
     * assinatura HMAC-SHA256 dos eventos de rastreamento recebidos.
     */
    public function up(): void
    {
        Schema::create('carriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('supports_tracking')->default(true);
            $table->string('webhook_secret', 100);
            $table->json('config')->nullable(); // driver, base URL, conta etc.
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carriers');
    }
};

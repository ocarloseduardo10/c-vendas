<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pedidos — snapshot do cliente + endereço + valores SEMPRE recalculados
     * no servidor (o total enviado pelo frontend NUNCA é confiado).
     * Nenhum dado de cartão de crédito é armazenado — apenas o método.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique(); // exibido como "PEDIDO #10258"
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone', 30)->nullable();
            $table->string('status', 20)->default('pending'); // pending|paid|prepared|shipped|delivered|canceled|refunded
            $table->string('payment_method', 10)->default('pix'); // cartao|boleto|pix
            $table->string('coupon_code', 40)->nullable();
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('discount_cents')->default(0);
            $table->unsignedBigInteger('shipping_cents')->default(0);
            $table->unsignedBigInteger('total_cents');
            $table->string('ship_cep', 9)->nullable();
            $table->string('ship_street')->nullable();
            $table->string('ship_number', 20)->nullable();
            $table->string('ship_complement')->nullable();
            $table->string('ship_district')->nullable();
            $table->string('ship_city')->nullable();
            $table->string('ship_uf', 2)->nullable();
            $table->text('customer_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('status');
            $table->index('customer_email');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

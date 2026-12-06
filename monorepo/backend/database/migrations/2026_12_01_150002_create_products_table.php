<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Produtos — equivalente à tabela `products` do e-vendas original,
     * ampliada com SKU, SEO, publicação, preço promocional e alerta de estoque.
     *
     * Todos os valores monetários são INTEIROS em CENTAVOS (price_cents),
     * evitando erros de ponto flutuante — mesma convenção do Angular
     * (priceInCents).
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sku')->nullable()->unique();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description');
            $table->text('detailed_description')->nullable();
            $table->unsignedBigInteger('price_cents');
            $table->unsignedBigInteger('sale_price_cents')->nullable();
            $table->string('image_path')->nullable();
            $table->string('state', 10)->default(''); // '' | new | sale
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(5); // alerta de estoque baixo
            $table->boolean('is_active')->default(true);
            $table->boolean('is_recommended')->default(false);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 500)->nullable();
            $table->string('seo_keywords', 500)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('category_id');
            $table->index('brand_id');
            $table->index('title');
            $table->index(['is_active', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

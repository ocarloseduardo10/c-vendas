<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Catálogo público da loja Angular
|--------------------------------------------------------------------------
*/

/** Cria os dados de produto. @param array<string, mixed> $overrides @return array<string, mixed> */
function productData(Category $category, Brand $brand, array $overrides = []): array
{
    return array_merge([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'sku' => 'SKU-'.uniqid(),
        'slug' => 'prod-'.uniqid(),
        'title' => 'Produto Teste',
        'description' => 'Descrição do produto de teste.',
        'price_cents' => 8990,
        'stock' => 10,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ], $overrides);
}

beforeEach(function () {
    $this->category = Category::create(['name' => 'Vestidos', 'slug' => 'vestidos']);
    $this->brand = Brand::create(['name' => 'Gucci', 'slug' => 'gucci']);
});

it('lista apenas produtos publicados', function () {
    Product::create(productData($this->category, $this->brand, ['title' => 'Publicado']));
    Product::create(productData($this->category, $this->brand, ['title' => 'Rascunho', 'published_at' => null]));
    Product::create(productData($this->category, $this->brand, ['title' => 'Inativo', 'is_active' => false]));
    Product::create(productData($this->category, $this->brand, ['title' => 'Agendado', 'published_at' => now()->addDay()]));

    $titles = collect($this->getJson('/api/v1/products?per_page=50')->assertOk()->json('data'))
        ->pluck('title');

    expect($titles)
        ->toContain('Publicado')
        ->not->toContain('Rascunho')
        ->not->toContain('Inativo')
        ->not->toContain('Agendado');
});

it('filtra por categoria e por marca', function () {
    Product::create(productData($this->category, $this->brand, ['title' => 'Vestido A']));
    $outra = Category::create(['name' => 'Camisas', 'slug' => 'camisas']);
    Product::create(productData($outra, $this->brand, ['title' => 'Camisa B']));

    $porCategoria = $this->getJson('/api/v1/products?category=camisas')->assertOk();
    expect(collect($porCategoria->json('data'))->pluck('title')->all())->toEqual(['Camisa B']);

    $porMarca = $this->getJson('/api/v1/products?brand=gucci')->assertOk();
    expect(collect($porMarca->json('data'))->count())->toBe(2);
});

it('busca por termo em título, marca e categoria', function () {
    Product::create(productData($this->category, $this->brand, ['title' => 'Vestido Elegante']));

    $this->getJson('/api/v1/products?search=vestido')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/products?search=gucci')->assertOk()->assertJsonCount(1, 'data');
});

it('expõe o preço promocional como preço vigente', function () {
    Product::create(productData($this->category, $this->brand, [
        'price_cents' => 10000,
        'sale_price_cents' => 7990,
    ]));

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.0.priceInCents', 7990)
        ->assertJsonPath('data.0.originalPriceInCents', 10000);
});

it('detalha produto por id e por slug', function () {
    $product = Product::create(productData($this->category, $this->brand));

    $this->getJson("/api/v1/products/{$product->id}")->assertOk()->assertJsonPath('data.title', 'Produto Teste');
    $this->getJson("/api/v1/products/{$product->slug}")->assertOk()->assertJsonPath('data.id', $product->id);
});

it('retorna 404 para produto inexistente', function () {
    $this->getJson('/api/v1/products/99999')->assertNotFound();
});

it('lista categorias com contagem de produtos publicados', function () {
    Product::create(productData($this->category, $this->brand));
    Product::create(productData($this->category, $this->brand, ['published_at' => null]));

    $this->getJson('/api/v1/categories')
        ->assertOk()
        ->assertJsonPath('data.0.slug', 'vestidos')
        ->assertJsonPath('data.0.count', 1);
});

it('lista marcas com contagem de produtos publicados', function () {
    Product::create(productData($this->category, $this->brand));

    $this->getJson('/api/v1/brands')
        ->assertOk()
        ->assertJsonPath('data.0.slug', 'gucci')
        ->assertJsonPath('data.0.count', 1);
});

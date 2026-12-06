<?php

use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Comment;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Blog, comentários, newsletter e segurança de acesso
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $category = Category::create(['name' => 'Vestidos', 'slug' => 'vestidos']);

    $this->product = Product::create([
        'category_id' => $category->id,
        'brand_id' => Brand::create(['name' => 'X', 'slug' => 'x'])->id,
        'slug' => 'vestido-teste',
        'title' => 'Vestido Teste',
        'description' => 'Descrição',
        'price_cents' => 8990,
        'stock' => 5,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);
});

it('lista apenas posts publicados no blog da loja', function () {
    BlogPost::create([
        'title' => 'Publicado', 'slug' => 'publicado', 'excerpt' => 'resumo',
        'body' => ['parágrafo 1'], 'author_name' => 'Equipe',
        'is_published' => true, 'published_at' => now()->subDay(),
    ]);
    BlogPost::create([
        'title' => 'Rascunho', 'slug' => 'rascunho', 'excerpt' => 'resumo',
        'body' => ['parágrafo 1'], 'author_name' => 'Equipe',
        'is_published' => false, 'published_at' => null,
    ]);

    $titles = collect($this->getJson('/api/v1/blog/posts')->assertOk()->json('data'))->pluck('title');

    expect($titles)->toContain('Publicado')->not->toContain('Rascunho');
});

it('detalha post por slug com corpo em parágrafos', function () {
    BlogPost::create([
        'title' => 'Post', 'slug' => 'post-x', 'excerpt' => 'resumo',
        'body' => ['p1', 'p2'], 'author_name' => 'Equipe',
        'is_published' => true, 'published_at' => now()->subDay(),
    ]);

    $this->getJson('/api/v1/blog/posts/post-x')->assertOk()
        ->assertJsonPath('data.body', ['p1', 'p2']);
});

it('lista tags distintas para o filtro do blog', function () {
    foreach (['Estilo', 'Tendências', 'Estilo'] as $i => $tag) {
        BlogPost::create([
            'title' => "Post {$i}", 'slug' => "post-{$i}", 'excerpt' => 'resumo',
            'body' => ['p'], 'author_name' => 'Equipe', 'tag' => $tag,
            'is_published' => true, 'published_at' => now()->subDay(),
        ]);
    }

    $this->getJson('/api/v1/blog/tags')->assertOk()
        ->assertJsonPath('data', ['Estilo', 'Tendências']);
});

it('cliente logado publica comentário direto; visitante vai para moderação', function () {
    $cliente = User::factory()->create();
    $cliente->assignRole('customer');
    $token = $cliente->createToken('t')->plainTextToken;

    // Logado → aprovado na hora.
    $this->postJson(
        "/api/v1/products/{$this->product->id}/comments",
        ['text' => 'Comentário do cliente logado'],
        ['Authorization' => "Bearer {$token}"],
    )->assertCreated()->assertJsonPath('data.isPending', false);

    // Visitante → pendente de moderação.
    $this->postJson("/api/v1/products/{$this->product->id}/comments", [
        'name' => 'Visitante',
        'text' => 'Comentário do visitante',
    ])->assertCreated()->assertJsonPath('data.isPending', true);
});

it('lista apenas comentários aprovados no produto', function () {
    Comment::create(['product_id' => $this->product->id, 'name' => 'A', 'text' => 'aprovado', 'is_approved' => true]);
    Comment::create(['product_id' => $this->product->id, 'name' => 'B', 'text' => 'pendente', 'is_approved' => false]);

    $this->getJson("/api/v1/products/{$this->product->id}/comments")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.text', 'aprovado');
});

it('inscreve e-mail na newsletter sem duplicar', function () {
    $this->postJson('/api/v1/newsletter', ['email' => 'novidade@x.com'])
        ->assertCreated()->assertJsonPath('message', 'Inscrição confirmada. Obrigado!');

    $this->postJson('/api/v1/newsletter', ['email' => 'novidade@x.com'])
        ->assertCreated()->assertJsonPath('message', 'Você já está inscrito na nossa newsletter.');

    expect(NewsletterSubscriber::count())->toBe(1);
});

it('rejeita e-mail inválido na newsletter', function () {
    $this->postJson('/api/v1/newsletter', ['email' => 'nao-e-email'])
        ->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

it('protege rotas administrativas contra clientes comuns', function () {
    $cliente = User::factory()->create();
    $cliente->assignRole('customer');
    $token = $cliente->createToken('t')->plainTextToken;

    // Painel Filament: cliente é redirecionado (não tem acesso admin).
    $this->withToken($token)->get('/admin')->assertRedirect('/admin/login');

    // Painel sem autenticação → login.
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('admin acessa o painel Filament', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)->get('/admin')->assertOk();
});

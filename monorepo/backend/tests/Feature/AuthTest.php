<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Autenticação da loja (API REST — Sanctum)
|--------------------------------------------------------------------------
*/

it('registra um novo cliente e retorna token', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Ana Souza',
        'email' => 'ana@teste.com',
        'password' => 'SenhaForte123',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

    $user = User::where('email', 'ana@teste.com')->first();
    expect($user->hasRole('customer'))->toBeTrue();
});

it('rejeita cadastro com e-mail duplicado', function () {
    User::factory()->create(['email' => 'dup@teste.com']);

    $this->postJson('/api/v1/auth/register', [
        'name' => 'Duplicado',
        'email' => 'dup@teste.com',
        'password' => 'SenhaForte123',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

it('autentica cliente com credenciais válidas', function () {
    $user = User::factory()->create([
        'email' => 'cliente@x.com',
        'password' => 'SenhaForte123',
    ]);
    $user->assignRole('customer');

    $this->postJson('/api/v1/auth/login', [
        'email' => 'cliente@x.com',
        'password' => 'SenhaForte123',
    ])->assertOk()->assertJsonStructure(['token', 'user']);
});

it('rejeita senha incorreta com mensagem genérica', function () {
    User::factory()->create(['email' => 'cliente@x.com']);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'cliente@x.com',
        'password' => 'errada',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

it('bloqueia conta desativada no login', function () {
    User::factory()->create([
        'email' => 'bloq@x.com',
        'password' => 'SenhaForte123',
        'is_active' => false,
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'bloq@x.com',
        'password' => 'SenhaForte123',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

it('exige token para rotas protegidas', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->getJson('/api/v1/orders')->assertUnauthorized();
});

it('mostra dados do usuário autenticado', function () {
    $user = User::factory()->create(['name' => 'Cliente API']);
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('user.name', 'Cliente API');
});

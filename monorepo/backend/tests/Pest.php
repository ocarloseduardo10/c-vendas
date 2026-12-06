<?php

/*
|--------------------------------------------------------------------------
| Testes — C-Vendas (Pest)
|--------------------------------------------------------------------------
|
| Todos os testes de Feature usam TestCase do Laravel + RefreshDatabase.
| O RoleSeeder roda antes de cada teste (papéis admin/customer são
| exigidos pelas policies e pela API).
|
*/

pest()->extend(Tests\TestCase::class)
    ->beforeEach(function () {
        $this->seed(\Database\Seeders\RoleSeeder::class);
    })
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

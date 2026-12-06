<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados da categoria')
                    ->description('Categorias agrupam produtos por tipo (Camisas, Vestidos...). Suportam subcategorias.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->minLength(2)
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, ?string $operation, $set) {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->label('Slug (URL)')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(140)
                            ->helperText('Rota da loja: /home/:slug'),

                        Select::make('parent_id')
                            ->label('Categoria pai (subcategoria)')
                            ->relationship('parent', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('— Categoria raiz —')
                            ->helperText('Deixe vazio para uma categoria principal.'),

                        TextInput::make('sort_order')
                            ->label('Ordem de exibição')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),

                        Textarea::make('description')
                            ->label('Descrição')
                            ->maxLength(500)
                            ->columnSpanFull(),

                        TextInput::make('image_path')
                            ->label('Imagem da categoria')
                            ->maxLength(255)
                            ->placeholder('images/camisas.jpg ou URL do Unsplash')
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Categoria ativa')
                            ->helperText('Categorias inativas ficam ocultas na loja.')
                            ->default(true),
                    ]),
            ]);
    }
}

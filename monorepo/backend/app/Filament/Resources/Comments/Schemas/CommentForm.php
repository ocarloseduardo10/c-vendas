<?php

namespace App\Filament\Resources\Comments\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CommentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Comentário')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Autor')
                            ->required()
                            ->maxLength(80),

                        TextInput::make('product.title')
                            ->label('Produto')
                            ->formatStateUsing(fn ($state) => $state)
                            ->readOnly(),

                        Textarea::make('text')
                            ->label('Comentário')
                            ->required()
                            ->minLength(3)
                            ->maxLength(1000)
                            ->rows(4)
                            ->columnSpanFull(),

                        Toggle::make('is_approved')
                            ->label('Aprovado (visível na loja)')
                            ->helperText('Comentários de visitantes entram aqui para moderação.'),
                    ]),
            ]);
    }
}

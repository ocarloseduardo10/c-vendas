<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

/**
 * Cadastro/edição de cliente: dados de contato, senha, situação da conta
 * e endereços de entrega.
 */
class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados do cliente')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome completo')
                            ->required()
                            ->minLength(3)
                            ->maxLength(120),

                        TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(150),

                        TextInput::make('phone')
                            ->label('Telefone / WhatsApp')
                            ->tel()
                            ->maxLength(30),

                        Grid::make(2)->schema([
                            TextInput::make('password')
                                ->label(fn (?string $operation) => $operation === 'create' ? 'Senha' : 'Nova senha (deixe vazio para manter)')
                                ->password()
                                ->revealable()
                                ->dehydrated(fn (?string $state) => filled($state))
                                ->required(fn (?string $operation) => $operation === 'create')
                                ->minLength(8)
                                ->maxLength(72)
                                ->helperText('Mínimo de 8 caracteres. Armazenada apenas como hash (bcrypt).'),

                            Toggle::make('is_active')
                                ->label('Conta ativa')
                                ->helperText('Contas desativadas não conseguem mais usar a API da loja.')
                                ->default(true)
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Endereços de entrega')
                    ->description('Múltiplos endereços por cliente; um deles é o padrão.')
                    ->schema([
                        Repeater::make('addresses')
                            ->label(false)
                            ->relationship('addresses')
                            ->schema([
                                TextInput::make('recipient')->label('Destinatário')->required()->maxLength(120),
                                TextInput::make('phone')->label('Telefone')->tel()->maxLength(30),
                                TextInput::make('cep')->label('CEP')->required()->maxLength(9)->placeholder('00000-000'),
                                TextInput::make('street')->label('Rua/Logradouro')->required()->maxLength(150),
                                TextInput::make('number')->label('Número')->required()->maxLength(20),
                                TextInput::make('complement')->label('Complemento')->maxLength(100),
                                TextInput::make('district')->label('Bairro')->required()->maxLength(100),
                                TextInput::make('city')->label('Cidade')->required()->maxLength(100),
                                TextInput::make('uf')->label('UF')->required()->maxLength(2)->minLength(2),
                                Toggle::make('is_default')->label('Endereço padrão'),
                            ])
                            ->columns(4)
                            ->collapsible()
                            ->defaultItems(0)
                            ->maxItems(5),
                    ]),
            ]);
    }
}

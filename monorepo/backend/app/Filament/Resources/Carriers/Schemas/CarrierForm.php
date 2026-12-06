<?php

namespace App\Filament\Resources\Carriers\Schemas;

use App\Logistics\ShippingManager;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Cadastro de transportadoras + integração logística.
 *
 * O SEGREDO DE WEBHOOK é exclusivo de cada transportadora: a URL e a
 * assinatura HMAC são exibidas para configuração no painel da transportadora.
 * Nunca exponha tokens da transportadora ao frontend Angular.
 */
class CarrierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Dados da transportadora')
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
                            ->label('Slug (usado na URL do webhook)')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(60)
                            ->helperText('URL do webhook: '.url('/api/webhooks/logistics').'/[slug]'),

                        Select::make('driver')
                            ->label('Driver de integração')
                            ->options(array_combine(array_keys(ShippingManager::DRIVERS), [
                                'Manual (webhook/painel)',
                                'Correios (contrato Sigep)',
                                'Melhor Envio (API)',
                                'Karrio (gateway logístico)',
                            ]))
                            ->default('manual')
                            ->helperText('Drivers externos exigem credenciais no .env do backend (tokens nunca ficam no Angular).')
                            ->live()
                            ->afterStateHydrated(function (TextInput $component, $state) {
                                // config.driver vem em JSON — mantém o valor selecionado.
                                $component->state($state ?? 'manual');
                            }),

                        TextInput::make('webhook_secret')
                            ->label('Segredo do webhook (HMAC-SHA256)')
                            ->required()
                            ->minLength(16)
                            ->default(fn () => Str::random(32))
                            ->helperText('Use para assinar os eventos: hash_hmac("sha256", $payload, $secret).')
                            ->password()
                            ->revealable(),

                        Textarea::make('config_json')
                            ->label('Configuração adicional (JSON)')
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText('Ex.: {"driver": "melhor_envio", "account": "123"}')
                            ->formatStateUsing(fn ($state, $record) => $record?->config ? json_encode($record->config) : '')
                            ->dehydrateStateUsing(fn ($state) => null)
                            ->dehydrated(false),

                        Toggle::make('is_active')
                            ->label('Transportadora ativa')
                            ->default(true)
                            ->columnSpan(1),

                        Toggle::make('supports_tracking')
                            ->label('Fornece rastreamento')
                            ->default(true)
                            ->columnSpan(1),
                    ]),

                Section::make('Como configurar o webhook desta transportadora')
                    ->description('Configure no painel da transportadora (ou no Karrio) o envio de eventos para:')
                    ->schema([
                        Text::make('webhook_url')
                            ->content(fn ($record) => url('/api/webhooks/logistics/'.($record?->slug ?? '[slug]')))
                            ->copyable(),
                        Text::make('instructions')
                            ->content(fn () => 'Assinatura HMAC-SHA256 do corpo bruto da requisição no cabeçalho X-Webhook-Signature. Eventos duplicados (mesmo carrier_event_id) são ignorados automaticamente.'),
                    ]),
            ]);
    }
}

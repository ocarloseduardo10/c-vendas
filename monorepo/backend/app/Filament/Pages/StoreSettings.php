<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Audit;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Configurações da loja — identidade visual (logo), dados comerciais,
 * entrega, pagamento e e-mail. Persistidas na tabela settings e expostas
 * (leitura) para a loja Angular.
 */
class StoreSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string | UnitEnum | null $navigationGroup = 'Sistema';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Configurações da loja';

    protected static ?string $title = 'Configurações da loja';

    protected string $view = 'filament.store-settings';

    public ?array $data = [];

    /** Chaves editáveis por grupo. */
    public const GROUPS = [
        'identity' => [
            'store_name' => 'C-Vendas',
            'store_slogan' => 'As Melhores Modas do Momento',
            'store_email' => 'contato@cvendas.com',
            'store_phone' => '(61) 99999-0000',
            'store_logo_path' => 'images/logo-c-vendas.png',
            'store_primary_color' => '#FE980F',
            'store_instagram' => '',
            'store_facebook' => '',
        ],
        'shipping' => [
            'shipping_default_fee_cents' => '2490',
            'shipping_free_above_cents' => '29900',
            'shipping_origin_cep' => '70000000',
        ],
        'payment' => [
            'payment_pix_discount_percent' => '5',
            'payment_methods' => 'pix,cartao,boleto',
        ],
        'email' => [
            'mail_from_address' => 'no-reply@cvendas.local',
            'mail_contact_to' => 'contato@cvendas.com',
        ],
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        return Setting::get($key, $default ?? self::GROUPS[$key] ?? null);
    }

    public function mount(): void
    {
        $state = [];

        foreach (self::GROUPS as $group => $keys) {
            foreach ($keys as $key => $default) {
                $state[$key] = Setting::get($key, $default);
            }
        }

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Configurações')
                    ->tabs([
                        Tab::make('Identidade visual')->icon('heroicon-m-paint-brush')->schema([
                            Section::make('Identidade da loja')
                                ->description('Aparecem no painel, nos e-mails e (logo e cores) na loja Angular.')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('store_name')->label('Nome da loja')->required()->maxLength(80),
                                    TextInput::make('store_slogan')->label('Slogan')->maxLength(120),
                                    TextInput::make('store_email')->label('E-mail de contato')->email()->required(),
                                    TextInput::make('store_phone')->label('Telefone/WhatsApp')->maxLength(30),
                                    TextInput::make('store_primary_color')
                                        ->label('Cor primária da marca')
                                        ->hexColor()
                                        ->default('#FE980F')
                                        ->helperText('Ex.: #FE980F (laranja da C-Vendas)'),
                                    TextInput::make('store_instagram')->label('Instagram (URL)')->maxLength(200)->placeholder('https://instagram.com/...'),
                                    TextInput::make('store_facebook')->label('Facebook (URL)')->maxLength(200)->placeholder('https://facebook.com/...'),
                                    CuratorPicker::make('store_logo_media')
                                        ->label('Logotipo (biblioteca)')
                                        ->helperText('Selecione/envie o logo pela biblioteca de mídia.')
                                        ->dehydrated(false)
                                        ->afterStateUpdated(function ($state, Set $set) {
                                            if (blank($state)) {
                                                return;
                                            }
                                            $media = \Awcodes\Curator\Models\Media::find(is_array($state) ? $state[0] : $state);
                                            if ($media) {
                                                $set('store_logo_path', '/storage/'.$media->path);
                                            }
                                        }),
                                    TextInput::make('store_logo_path')
                                        ->label('Caminho do logo')
                                        ->maxLength(300)
                                        ->helperText('Ex.: images/logo-c-vendas.png (logo atual da loja) ou /storage/...'),
                                ]),
                        ]),

                        Tab::make('Entrega')->icon('heroicon-m-truck')->schema([
                            Section::make('Frete e entrega')
                                ->description('Valores usados quando nenhuma cotação automática de transportadora está ativa.')
                                ->columns(3)
                                ->schema([
                                    TextInput::make('shipping_default_fee_reais')
                                        ->label('Frete padrão (R$)')
                                        ->numeric()
                                        ->minValue(0)
                                        ->dehydrateStateUsing(fn ($state) => (string) \App\Support\Money::toCents((float) $state))
                                        ->formatStateUsing(fn ($state) => $state !== null ? $state / 100 : null),
                                    TextInput::make('shipping_free_above_reais')
                                        ->label('Frete grátis acima de (R$)')
                                        ->numeric()
                                        ->minValue(0)
                                        ->dehydrateStateUsing(fn ($state) => (string) \App\Support\Money::toCents((float) $state))
                                        ->formatStateUsing(fn ($state) => $state !== null ? $state / 100 : null),
                                    TextInput::make('shipping_origin_cep')->label('CEP de origem')->maxLength(9)->placeholder('70000-000'),
                                ]),
                        ]),

                        Tab::make('Pagamento')->icon('heroicon-m-credit-card')->schema([
                            Section::make('Formas de pagamento')
                                ->description('Nenhum dado de cartão é armazenado — apenas o método escolhido.')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('payment_pix_discount_percent')
                                        ->label('Desconto PIX (%)')
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(20)
                                        ->helperText('Aplicado no fechamento do pedido (padrão da loja: 5%).'),
                                    TextInput::make('payment_methods')
                                        ->label('Métodos habilitados')
                                        ->helperText('Separe por vírgula: pix,cartao,boleto'),
                                ]),
                        ]),

                        Tab::make('E-mail')->icon('heroicon-m-envelope')->schema([
                            Section::make('Envio de e-mails')
                                ->description('Notificações de pedido e rastreamento. Configure SMTP no .env para envio real.')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('mail_from_address')->label('Remetente (from)')->email()->required(),
                                    TextInput::make('mail_contact_to')->label('Destinatário do formulário de contato')->email()->required(),
                                ]),
                        ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Salvar configurações')
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }

    /**
     * Salva TODAS as chaves alteradas com registro de auditoria.
     */
    public function save(): void
    {
        $state = $this->form->getState();
        $old = [];

        foreach ($state as $key => $value) {
            $old[$key] = Setting::get($key);
            Setting::set($key, is_scalar($value) ? (string) $value : $value);
        }

        $changed = array_keys(array_filter(
            $old,
            fn ($v, $k) => (string) $v !== (string) ($state[$k] ?? ''),
            ARRAY_FILTER_USE_BOTH
        ));

        Audit::log(
            'settings.updated',
            null,
            array_intersect_key($old, array_flip($changed)),
            array_intersect_key($state, array_flip($changed)),
        );

        \Filament\Notifications\Notification::make()
            ->title('Configurações salvas')
            ->success()
            ->send();
    }
}

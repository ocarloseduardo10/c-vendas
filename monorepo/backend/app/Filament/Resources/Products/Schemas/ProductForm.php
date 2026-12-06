<?php

namespace App\Filament\Resources\Products\Schemas;

use Awcodes\Curator\Components\Forms\CuratorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Formulário de produto — abas Geral / Imagens / Variações / SEO /
 * Publicação. Preços sempre informados em REAIS e convertidos para
 * centavos antes de salvar (o contrário ao carregar).
 */
class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Produto')
                    ->tabs([
                        Tab::make('Geral')
                            ->icon('heroicon-m-cube')
                            ->schema([
                                Section::make('Informações principais')->columns(2)->schema([
                                    TextInput::make('title')
                                        ->label('Título')
                                        ->required()
                                        ->minLength(3)
                                        ->maxLength(200)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (?string $state, ?string $operation, $set) {
                                            if ($operation === 'create' && filled($state)) {
                                                $set('slug', Str::slug($state));
                                            }
                                        }),

                                    TextInput::make('sku')
                                        ->label('SKU')
                                        ->unique(ignoreRecord: true)
                                        ->maxLength(60)
                                        ->helperText('Código interno de identificação (opcional).'),

                                    Select::make('category_id')
                                        ->label('Categoria')
                                        ->relationship('category', 'name')
                                        ->searchable()
                                        ->preload()
                                        ->required(),

                                    Select::make('brand_id')
                                        ->label('Marca')
                                        ->relationship('brand', 'name')
                                        ->searchable()
                                        ->preload()
                                        ->nullable(),

                                    Textarea::make('description')
                                        ->label('Descrição curta')
                                        ->required()
                                        ->maxLength(500)
                                        ->rows(3)
                                        ->columnSpanFull()
                                        ->helperText('Aparece no card do produto e na busca.'),

                                    Textarea::make('detailed_description')
                                        ->label('Descrição detalhada')
                                        ->maxLength(5000)
                                        ->rows(6)
                                        ->columnSpanFull()
                                        ->helperText('Exibida na página de detalhes do produto.'),
                                ]),

                                Section::make('Preço e estoque')
                                    ->description('Informe os valores em reais (ex.: 89,90). O armazenamento é sempre em centavos, sem erros de arredondamento.')
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('price_reais')
                                            ->label('Preço (R$)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->required()
                                            ->default(fn (?Product $record) => $record ? $record->price_cents / 100 : null)
                                            ->dehydrateStateUsing(fn ($state) => \App\Support\Money::toCents((float) $state))
                                            ->formatStateUsing(fn ($state) => $state !== null ? $state / 100 : null),

                                        TextInput::make('sale_price_reais')
                                            ->label('Preço promocional (R$)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->helperText('Vazio = sem promoção. Define o selo "sale" da loja.')
                                            ->default(fn (?Product $record) => $record?->sale_price_cents ? $record->sale_price_cents / 100 : null)
                                            ->dehydrateStateUsing(fn ($state) => filled($state) ? \App\Support\Money::toCents((float) $state) : null),

                                        Select::make('state')
                                            ->label('Selo de vitrine')
                                            ->options([
                                                '' => '— nenhum —',
                                                'new' => 'Novo',
                                                'sale' => 'Promoção',
                                            ]),

                                        TextInput::make('stock')
                                            ->label('Estoque')
                                            ->numeric()
                                            ->minValue(0)
                                            ->default(0)
                                            ->helperText('Movimentações manuais ficam em Catálogo → Estoque.'),

                                        TextInput::make('min_stock')
                                            ->label('Estoque mínimo (alerta)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->default(5),

                                        Toggle::make('is_recommended')
                                            ->label('Destaque em "Itens Recomendados"')
                                            ->helperText('Controla o carrossel "Itens Recomendados" da home.')
                                            ->columnSpan(1),
                                    ]),
                            ]),

                        Tab::make('Imagens')
                            ->icon('heroicon-m-photo')
                            ->schema([
                                Section::make('Imagem principal')
                                    ->description('Escolha na biblioteca de mídia (upload ou URL do Unsplash) ou informe manualmente o caminho.')
                                    ->schema([
                                        CuratorPicker::make('image_media')
                                            ->label('Biblioteca de mídia')
                                            ->helperText('Selecione um arquivo enviado ou adicione por URL (ex.: Unsplash).')
                                            ->dehydrated(false)
                                            ->afterStateUpdated(function ($state, Set $set) {
                                                if (blank($state)) {
                                                    return;
                                                }
                                                $media = \Awcodes\Curator\Models\Media::find(is_array($state) ? $state[0] : $state);
                                                if ($media) {
                                                    $set('image_path', '/storage/'.$media->path);
                                                }
                                            }),

                                        TextInput::make('image_path')
                                            ->label('Caminho/URL da imagem principal')
                                            ->required()
                                            ->maxLength(500)
                                            ->placeholder('images/product1.jpg OU https://images.unsplash.com/...')
                                            ->helperText('Arquivos do bundle da loja: images/product1.jpg. Uploads: /storage/.... Externas: URL completa do Unsplash.')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Galeria')
                                    ->description('Imagens adicionais exibidas na página de detalhes.')
                                    ->schema([
                                        Repeater::make('gallery')
                                            ->label(false)
                                            ->relationship('images')
                                            ->orderColumn('sort_order')
                                            ->schema([
                                                TextInput::make('path')
                                                    ->label('Caminho/URL')
                                                    ->required()
                                                    ->maxLength(500)
                                                    ->placeholder('images/gallery1.jpg ou /storage/... ou URL Unsplash'),

                                                TextInput::make('alt')
                                                    ->label('Texto alternativo (alt)')
                                                    ->maxLength(200),
                                            ])
                                            ->columns(2)
                                            ->collapsible()
                                            ->defaultItems(0)
                                            ->maxItems(10),
                                    ]),
                            ]),

                        Tab::make('Variações')
                            ->icon('heroicon-m-squares-plus')
                            ->schema([
                                Section::make('Variações do produto')
                                    ->description('Ex.: tamanhos (P/M/G) ou cores, com SKU e estoque próprios. O estoque exibido na loja continua sendo o do produto.')
                                    ->schema([
                                        Repeater::make('variants')
                                            ->label(false)
                                            ->relationship('variants')
                                            ->schema([
                                                TextInput::make('name')->label('Nome (ex.: Tamanho P)')->required()->maxLength(80),
                                                TextInput::make('sku')->label('SKU da variação')->maxLength(60),
                                                TextInput::make('price_reais')
                                                    ->label('Preço (R$, opcional)')
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->dehydrateStateUsing(fn ($state) => filled($state) ? \App\Support\Money::toCents((float) $state) : null)
                                                    ->formatStateUsing(fn ($state) => $state !== null ? $state / 100 : null),
                                                TextInput::make('stock')->label('Estoque')->numeric()->minValue(0)->default(0),
                                                Toggle::make('is_active')->label('Ativa')->default(true),
                                            ])
                                            ->columns(5)
                                            ->collapsible()
                                            ->defaultItems(0)
                                            ->maxItems(20),
                                    ]),
                            ]),

                        Tab::make('SEO')
                            ->icon('heroicon-m-magnifying-glass')
                            ->schema([
                                Section::make('SEO do produto')->schema([
                                    TextInput::make('seo_title')
                                        ->label('Título SEO (tag title)')
                                        ->maxLength(150)
                                        ->columnSpanFull(),

                                    Textarea::make('seo_description')
                                        ->label('Descrição SEO (meta description)')
                                        ->maxLength(300)
                                        ->rows(3)
                                        ->columnSpanFull(),

                                    TextInput::make('seo_keywords')
                                        ->label('Palavras-chave')
                                        ->maxLength(300)
                                        ->placeholder('camisa, manga longa, azul')
                                        ->helperText('Separe por vírgulas. Também usadas pela busca da loja.')
                                        ->columnSpanFull(),
                                ]),
                            ]),

                        Tab::make('Publicação')
                            ->icon('heroicon-m-rocket-launch')
                            ->schema([
                                Section::make('Visibilidade na loja')
                                    ->description('Somente produtos ATIVOS e PUBLICADOS aparecem na loja Angular.')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('is_active')
                                            ->label('Produto ativo')
                                            ->default(true),

                                        DatePicker::make('published_at')
                                            ->label('Publicar em')
                                            ->helperText('Escolha uma data futura para agendar o lançamento.')
                                            ->default(now()),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

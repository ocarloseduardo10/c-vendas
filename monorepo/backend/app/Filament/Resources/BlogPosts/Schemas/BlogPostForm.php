<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use Awcodes\Curator\Components\Forms\CuratorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Editor de posts do blog.
 *
 * O corpo é composto por PARÁGRAFOS (um item do repeater = 1 parágrafo) —
 * mesma estrutura que a loja Angular espera (body: string[]).
 */
class BlogPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Post')
                    ->tabs([
                        Tab::make('Conteúdo')->icon('heroicon-m-pencil-square')->schema([
                            Section::make()->columns(2)->schema([
                                TextInput::make('title')
                                    ->label('Título')
                                    ->required()
                                    ->minLength(5)
                                    ->maxLength(150)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, ?string $operation, $set) {
                                        if ($operation === 'create' && filled($state)) {
                                            $set('slug', Str::slug($state));
                                        }
                                    }),

                                TextInput::make('slug')
                                    ->label('Slug (URL /blog/:slug)')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(160),

                                TextInput::make('author_name')
                                    ->label('Autor')
                                    ->required()
                                    ->default('Equipe C-Vendas')
                                    ->maxLength(120),

                                TextInput::make('tag')
                                    ->label('Tag/categoria de conteúdo')
                                    ->maxLength(60)
                                    ->placeholder('Tendências, Estilo, Guias, Look do Dia...')
                                    ->helperText('Exibida como selo no card e usada no filtro do blog da loja.'),

                                Textarea::make('excerpt')
                                    ->label('Resumo (chamada do card)')
                                    ->required()
                                    ->minLength(20)
                                    ->maxLength(300)
                                    ->rows(3)
                                    ->columnSpanFull(),

                                \Filament\Forms\Components\Repeater::make('body')
                                    ->label('Parágrafos do post')
                                    ->helperText('Cada item é um parágrafo. A ordem de exibição é a ordem da lista.')
                                    // Simple repeater: cada item é uma STRING pura —
                                    // armazenado como body: string[] (contrato da loja).
                                    ->simple(
                                        Textarea::make('paragrapho')
                                            ->label(false)
                                            ->required()
                                            ->minLength(20)
                                            ->rows(4)
                                    )
                                    ->addableLabel('Adicionar parágrafo')
                                    ->defaultItems(3)
                                    ->minItems(1)
                                    ->maxItems(30)
                                    ->columnSpanFull(),
                            ]),
                        ]),

                        Tab::make('Imagem de capa')->icon('heroicon-m-photo')->schema([
                            Section::make('Capa do post')
                                ->description('Escolha da biblioteca de mídia (ou envie/cole uma URL do Unsplash).')
                                ->schema([
                                    CuratorPicker::make('image_media')
                                        ->label('Biblioteca de mídia')
                                        ->helperText('Dica: no Unsplash, clique com o botão direito na imagem e "copiar endereço da imagem".')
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
                                        ->label('Caminho/URL da imagem de capa')
                                        ->required()
                                        ->maxLength(500)
                                        ->placeholder('images/blog1.jpg OU https://...')
                                        ->helperText('Arquivos do bundle: images/blog1.jpg a blog6.jpg. Externas: URL completa.'),
                                ]),
                        ]),

                        Tab::make('Publicação e SEO')->icon('heroicon-m-rocket-launch')->schema([
                            Section::make('Publicação')
                                ->description('Somente posts PUBLICADOS aparecem no blog da loja Angular.')
                                ->columns(2)
                                ->schema([
                                    Toggle::make('is_published')
                                        ->label('Publicado')
                                        ->default(false)
                                        ->live(),

                                    DateTimePicker::make('published_at')
                                        ->label('Publicar em')
                                        ->default(now())
                                        ->required(),
                                ]),

                            Section::make('SEO')->schema([
                                TextInput::make('seo_title')
                                    ->label('Título SEO')
                                    ->maxLength(150),
                                Textarea::make('seo_description')
                                    ->label('Descrição SEO (meta description)')
                                    ->maxLength(300)
                                    ->rows(3),
                            ]),
                        ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

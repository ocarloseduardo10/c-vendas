<?php

namespace App\Filament\Resources\BlogPosts\Pages;

use App\Filament\Resources\BlogPosts\BlogPostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBlogPosts extends ListRecords
{
    protected static string $resource = BlogPostResource::class;

    protected static ?string $title = 'Blog — posts';

    protected ?string $subheading = 'Posts publicados aparecem automaticamente no blog da loja.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo post'),
        ];
    }
}

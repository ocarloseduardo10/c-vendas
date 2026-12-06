<?php

namespace App\Filament\Resources\Comments\Pages;

use App\Filament\Resources\Comments\CommentResource;
use Filament\Resources\Pages\EditRecord;

class EditComment extends EditRecord
{
    protected static string $resource = CommentResource::class;

    protected static ?string $title = 'Editar comentário';

    protected function getRedirectUrl(): string
    {
        return CommentResource::getUrl('index');
    }
}

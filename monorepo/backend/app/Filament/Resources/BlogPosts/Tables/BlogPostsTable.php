<?php

namespace App\Filament\Resources\BlogPosts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class BlogPostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Capa')
                    ->defaultImageUrl(fn ($record) => $record->image_path)
                    ->circular(),

                TextColumn::make('title')
                    ->label('Post')
                    ->searchable()
                    ->limit(45)
                    ->description(fn ($record) => 'slug: '.$record->slug),

                TextColumn::make('tag')
                    ->label('Tag')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),

                TextColumn::make('author_name')
                    ->label('Autor')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('published_at')
                    ->label('Publicado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                IconColumn::make('is_published')
                    ->label('Visível')
                    ->boolean()
                    ->trueIcon('heroicon-o-eye')
                    ->falseIcon('heroicon-o-eye-slash')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->tooltip('Posts publicados aparecem na loja Angular'),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Publicado na loja'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

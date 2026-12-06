<?php

namespace App\Filament\Resources\Comments\Tables;

use App\Models\Comment;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CommentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product.title')
                    ->label('Produto')
                    ->limit(30)
                    ->url(fn ($record) => $record->product
                        ? \App\Filament\Resources\Products\ProductResource::getUrl('edit', ['record' => $record->product])
                        : null),

                TextColumn::make('name')
                    ->label('Autor')
                    ->description(fn (Comment $record) => $record->user?->email),

                TextColumn::make('text')
                    ->label('Comentário')
                    ->limit(60)
                    ->wrap()
                    ->tooltip(fn (Comment $record) => $record->text),

                IconColumn::make('is_approved')
                    ->label('Aprovado')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-clock')
                    ->falseColor('warning'),

                TextColumn::make('created_at')
                    ->label('Recebido')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_approved')
                    ->label('Aprovado')
                    ->placeholder('Todos'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Aprovar')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Comment $record) => ! $record->is_approved)
                    ->action(fn (Comment $record) => $record->update(['is_approved' => true])),

                Action::make('reject')
                    ->label('Desaprovar')
                    ->icon('heroicon-o-x-mark')
                    ->color('warning')
                    ->visible(fn (Comment $record) => $record->is_approved)
                    ->requiresConfirmation()
                    ->action(fn (Comment $record) => $record->update(['is_approved' => false])),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

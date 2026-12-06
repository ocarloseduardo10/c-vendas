<?php

namespace App\Filament\Resources\StockMovements\Pages;

use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\Audit;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;

class CreateStockMovement extends CreateRecord
{
    protected static string $resource = StockMovementResource::class;

    protected static ?string $title = 'Registrar movimentação de estoque';

    /**
     * Ajusta o estoque do produto DENTRO de transação, com lock de linha
     * (evita concorrência com pedidos simultâneos) e registra a trilha.
     */
    protected function beforeCreate(): void
    {
        $data = $this->form->getRawState();

        $movement = DB::transaction(function () use ($data): StockMovement {
            /** @var Product $product */
            $product = Product::query()->lockForUpdate()->findOrFail((int) $data['product_id']);

            $type = $data['type'];
            $quantity = (int) $data['quantity'];

            $delta = match ($type) {
                StockMovement::TYPE_IN => $quantity,
                StockMovement::TYPE_OUT => -$quantity,
                default => 0,
            };

            if ($delta !== 0 && $product->stock + $delta < 0) {
                Notification::make()
                    ->title('Estoque insuficiente')
                    ->body("O produto \"{$product->title}\" tem apenas {$product->stock} un. em estoque.")
                    ->danger()
                    ->send();

                $this->halt();
            }

            $previous = $product->stock;

            if ($delta !== 0) {
                $product->forceFill(['stock' => $previous + $delta])->save();
            }

            $movement = StockMovement::create([
                'product_id' => $product->id,
                'type' => $type,
                'quantity' => $delta,
                'previous_stock' => $previous,
                'new_stock' => $product->stock,
                'reason' => $data['reason'],
                'user_id' => auth()->id(),
                'created_at' => now(),
            ]);

            Audit::log('stock.manual_movement', $product, [
                'stock' => $previous,
            ], [
                'stock' => $product->stock,
                'motivo' => $data['reason'],
            ]);

            return $movement;
        });

        // Redireciona direto para a listagem com o registro criado.
        $this->record = $movement;
    }

    protected function getRedirectUrl(): string
    {
        return StockMovementResource::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Movimentação registrada';
    }
}

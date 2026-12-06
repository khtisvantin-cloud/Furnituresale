<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceivePurchase
{
    public function __construct(private RecordStockMovement $recordStockMovement) {}

    /**
     * @param array{
     *     supplier_id: int,
     *     reference?: string|null,
     *     notes?: string|null,
     *     items: list<array{product_id: int, quantity: int, unit_cost: string|int|float}>
     * } $data
     */
    public function handle(User $receiver, array $data): Purchase
    {
        return DB::transaction(function () use ($receiver, $data): Purchase {
            $lines = [];
            $totalCents = 0;

            foreach ($data['items'] as $item) {
                $product = Product::query()
                    ->lockForUpdate()
                    ->findOrFail($item['product_id']);
                $quantity = (int) $item['quantity'];
                $unitCostCents = Money::toCents($item['unit_cost']);
                $totalCents += $unitCostCents * $quantity;

                if ($product->stock + $quantity > 4_294_967_295 || $totalCents > 9_999_999_999) {
                    throw ValidationException::withMessages([
                        'items' => 'The received quantity or total exceeds the supported amount.',
                    ]);
                }

                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_cost_cents' => $unitCostCents,
                ];
            }

            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'],
                'received_by' => $receiver->id,
                'total_amount' => Money::fromCents($totalCents),
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'received',
                'received_at' => now(),
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'unit_cost' => Money::fromCents($line['unit_cost_cents']),
                ]);

                $stockBefore = (int) $product->stock;
                $product->stock += $line['quantity'];
                $product->save();
                $this->recordStockMovement->handle(
                    $product,
                    $receiver,
                    StockMovement::TYPE_PURCHASE,
                    $line['quantity'],
                    $stockBefore,
                    $purchase->reference ?: 'Purchase received',
                    'purchase',
                    $purchase->id
                );
            }

            return $purchase;
        });
    }
}

<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use LogicException;

class RecordStockMovement
{
    public function handle(
        Product $product,
        User $actor,
        string $movementType,
        int $quantityDelta,
        int $stockBefore,
        ?string $reason = null,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): StockMovement {
        $stockAfter = (int) $product->stock;
        if ($quantityDelta === 0 || $stockBefore + $quantityDelta !== $stockAfter) {
            throw new LogicException('Stock movement quantities must match the saved product stock.');
        }

        return StockMovement::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'user_id' => $actor->id,
            'user_name' => $actor->name,
            'movement_type' => $movementType,
            'quantity_delta' => $quantityDelta,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'reason' => $reason,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\RecordStockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = StockMovement::with(['product:id,name,stock', 'user:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('product_id')) {
            $query->where('product_id', (int) $request->input('product_id'));
        }

        if ($request->filled('movement_type')) {
            $query->where('movement_type', (string) $request->input('movement_type'));
        }

        if ($request->filled('reference_type')) {
            $query->where('reference_type', (string) $request->input('reference_type'));
        }

        return response()->json([
            'success' => true,
            'message' => 'List of stock movements',
            'data' => $query->paginate((int) $request->input('per_page', 30)),
        ]);
    }

    public function adjust(Request $request, RecordStockMovement $recordStockMovement): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity_delta' => ['required', 'integer', 'not_in:0'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $movement = DB::transaction(function () use ($request, $data, $recordStockMovement): StockMovement {
            $product = Product::query()->lockForUpdate()->findOrFail($data['product_id']);
            $stockBefore = (int) $product->stock;
            $delta = (int) $data['quantity_delta'];
            $stockAfter = $stockBefore + $delta;

            if ($stockAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity_delta' => "Insufficient stock. Current stock is {$stockBefore}.",
                ]);
            }

            $product->stock = $stockAfter;
            $product->save();

            return $recordStockMovement->handle(
                $product,
                $request->user(),
                StockMovement::TYPE_ADJUSTMENT,
                $delta,
                $stockBefore,
                $data['reason'] ?? 'Manual API stock adjustment',
                'manual',
                null
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Stock adjusted successfully',
            'data' => $movement->load(['product:id,name,stock', 'user:id,name']),
        ], 201);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'movement_type' => ['nullable', Rule::in(array_keys(StockMovement::TYPE_LABELS))],
        ]);

        $movements = StockMovement::query()
            ->when(
                isset($filters['product_id']),
                fn ($query) => $query->where('product_id', $filters['product_id'])
            )
            ->when(
                isset($filters['movement_type']),
                fn ($query) => $query->where('movement_type', $filters['movement_type'])
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('stock-movements.index', [
            'movements' => $movements,
            'products' => Product::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'movementTypes' => StockMovement::TYPE_LABELS,
        ]);
    }
}

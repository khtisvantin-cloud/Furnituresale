<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Services\ReceivePurchase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Purchase::with(['supplier', 'receiver:id,name,email', 'items.product'])
            ->orderByDesc('received_at')
            ->orderByDesc('id');

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', (int) $request->input('supplier_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        return response()->json([
            'success' => true,
            'message' => 'List of purchases',
            'data' => $query->paginate((int) $request->input('per_page', 20)),
        ]);
    }

    public function show(Purchase $purchase): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Purchase details',
            'data' => $purchase->load(['supplier', 'receiver:id,name,email', 'items.product']),
        ]);
    }

    public function store(Request $request, ReceivePurchase $receivePurchase): JsonResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $purchase = $receivePurchase->handle($request->user(), $data);

        return response()->json([
            'success' => true,
            'message' => 'Purchase recorded and stock updated',
            'data' => $purchase->load(['supplier', 'receiver:id,name,email', 'items.product']),
        ], 201);
    }
}

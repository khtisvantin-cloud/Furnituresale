<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Services\ProcessOrderReturn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderReturnController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = OrderReturn::with(['order:id,customer_name,total_amount,status', 'processor:id,name', 'items'])
            ->orderByDesc('returned_at')
            ->orderByDesc('id');

        if ($request->filled('order_id')) {
            $query->where('order_id', (int) $request->input('order_id'));
        }

        return response()->json([
            'success' => true,
            'message' => 'List of order returns',
            'data' => $query->paginate((int) $request->input('per_page', 20)),
        ]);
    }

    public function show(OrderReturn $orderReturn): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Order return details',
            'data' => $orderReturn->load(['order.customer', 'processor:id,name', 'items']),
        ]);
    }

    public function store(Request $request, ProcessOrderReturn $processOrderReturn): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'reason' => ['required', 'string', 'max:1000'],
            'refund_method' => ['required', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:0'],
            'items.*.restock_quantity' => ['required', 'integer', 'min:0'],
        ]);

        $order = Order::query()->findOrFail($data['order_id']);
        $orderReturn = $processOrderReturn->handle($order, $request->user(), $data);

        return response()->json([
            'success' => true,
            'message' => 'Order return processed successfully',
            'data' => $orderReturn->load(['order', 'processor:id,name', 'items']),
        ], 201);
    }
}

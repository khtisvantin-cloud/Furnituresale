<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CreateSale;
use App\Services\ProcessOrderReturn;
use App\Services\RecordOrderPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['customer', 'cashier:id,name,email', 'items.product', 'payments'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', (int) $request->input('customer_id'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('shipping_address', 'like', "%{$search}%");
                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        return response()->json([
            'success' => true,
            'message' => 'List of orders',
            'data' => $query->paginate((int) $request->input('per_page', 20)),
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['customer', 'cashier:id,name,email', 'items.product', 'payments.receiver:id,name', 'returns.items']);

        return response()->json([
            'success' => true,
            'message' => 'Order details',
            'data' => array_merge($order->toArray(), [
                'net_total' => $order->netTotal(),
                'returned_amount' => $order->returnedAmount(),
                'balance_due' => $order->balanceDue(),
            ]),
        ]);
    }

    public function store(Request $request, CreateSale $createSale): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'shipping_address' => ['nullable', 'string'],
            'payment_method' => ['required', 'string', 'max:50'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $order = $createSale->handle($request->user(), $data);

        return response()->json([
            'success' => true,
            'message' => 'Order created successfully',
            'data' => $order->load(['customer', 'cashier:id,name', 'items.product', 'payments']),
        ], 201);
    }

    public function addPayment(Request $request, Order $order, RecordOrderPayment $recordOrderPayment): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        $updatedOrder = $recordOrderPayment->handle($order->id, $request->user(), $data);

        return response()->json([
            'success' => true,
            'message' => 'Payment recorded successfully',
            'data' => array_merge($updatedOrder->toArray(), [
                'balance_due' => $updatedOrder->balanceDue(),
            ]),
        ], 201);
    }

    public function createReturn(Request $request, Order $order, ProcessOrderReturn $processOrderReturn): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'refund_method' => ['required', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:0'],
            'items.*.restock_quantity' => ['required', 'integer', 'min:0'],
        ]);

        $orderReturn = $processOrderReturn->handle($order, $request->user(), $data);

        return response()->json([
            'success' => true,
            'message' => 'Order return processed successfully',
            'data' => $orderReturn->load(['order', 'processor:id,name', 'items']),
        ], 201);
    }
}

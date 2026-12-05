<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderPayment;
use App\Services\RecordOrderPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderPaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = OrderPayment::with(['order:id,customer_name,total_amount,amount_paid,status', 'receiver:id,name'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id');

        if ($request->filled('order_id')) {
            $query->where('order_id', (int) $request->input('order_id'));
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', (string) $request->input('payment_method'));
        }

        return response()->json([
            'success' => true,
            'message' => 'List of order payments',
            'data' => $query->paginate((int) $request->input('per_page', 20)),
        ]);
    }

    public function store(Request $request, RecordOrderPayment $recordOrderPayment): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        $order = $recordOrderPayment->handle((int) $data['order_id'], $request->user(), $data);

        return response()->json([
            'success' => true,
            'message' => 'Payment recorded successfully',
            'data' => array_merge($order->toArray(), [
                'balance_due' => $order->balanceDue(),
            ]),
        ], 201);
    }
}

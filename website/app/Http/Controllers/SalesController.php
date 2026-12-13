<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CreateSale;
use App\Services\ProcessOrderReturn;
use App\Services\RecordOrderPayment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class SalesController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['customer', 'cashier'])
            ->withSum('returns', 'returned_amount')
            ->withCount('items')
            ->orderByDesc('id');

        if ($request->user()->hasRole(User::ROLE_CASHIER)) {
            $orders->where('user_id', $request->user()->id);
        }

        return view('sales.index', [
            'orders' => $orders->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        $filters = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
        ]);
        $productTable = (new Product)->getTable();
        $products = Product::query()
            ->with('category')
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get();
        $selectedProductId = isset($filters['product_id'])
            ? $products->firstWhere('id', (int) $filters['product_id'])?->id
            : null;
        $customers = Schema::hasTable('customers')
            ? Customer::query()->orderBy('name')->get(['id', 'name', 'phone', 'address'])
            : collect();
        $selectedCustomer = isset($filters['customer_id'])
            ? $customers->firstWhere('id', (int) $filters['customer_id'])
            : null;

        return view('sales.create', [
            'products' => $products,
            'selectedProductId' => $selectedProductId,
            'customers' => $customers,
            'selectedCustomer' => $selectedCustomer,
            'hasBarcodeColumn' => Schema::hasColumn($productTable, 'barcode'),
            'hasSkuColumn' => Schema::hasColumn($productTable, 'sku'),
            'hasDiscountColumn' => Schema::hasColumn($productTable, 'discount_percent'),
            'hasReorderLevel' => Schema::hasColumn($productTable, 'reorder_level'),
        ]);
    }

    public function store(Request $request, CreateSale $createSale): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'shipping_address' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer'],
            'amount_paid' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*' => ['required', 'array:product_id,quantity'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        $order = $createSale->handle($request->user(), $data);

        return redirect()->route('sales.show', $order)
            ->with('success', 'Sale completed successfully.');
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load([
            'customer',
            'cashier',
            'items.product',
            'items.returns',
            'payments.receiver',
            'returns.items.orderItem.product',
            'returns.processor',
        ]);
        $hasReturnableItems = $order->items->contains(
            fn (OrderItem $item): bool => $item->quantity > $item->returns->sum('quantity')
        );

        return view('sales.show', compact('order', 'hasReturnableItems'));
    }

    public function createReturn(Order $order): View
    {
        Gate::authorize('recordReturn', $order);

        $order->load(['items.product', 'items.returns', 'returns']);
        $returnableItems = $order->items
            ->map(function (OrderItem $item): array {
                $returnedQuantity = $item->returns->sum('quantity');

                return [
                    'item' => $item,
                    'returned_quantity' => $returnedQuantity,
                    'remaining_quantity' => max(0, $item->quantity - $returnedQuantity),
                ];
            })
            ->filter(fn (array $line): bool => $line['remaining_quantity'] > 0)
            ->values();

        return view('sales.returns.create', [
            'order' => $order,
            'returnableItems' => $returnableItems,
        ]);
    }

    public function storeReturn(
        Request $request,
        Order $order,
        ProcessOrderReturn $processOrderReturn
    ): RedirectResponse {
        Gate::authorize('recordReturn', $order);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*' => ['required', 'array:order_item_id,quantity,restock_quantity'],
            'items.*.order_item_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.restock_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'reason' => ['required', 'string', 'max:2000'],
            'refund_method' => ['required', 'in:cash,card,bank_transfer'],
        ]);

        $orderReturn = $processOrderReturn->handle($order, $request->user(), $data);
        $refundAmount = number_format((float) $orderReturn->refund_amount, 2);

        return redirect()->route('sales.show', $order)
            ->with('success', "Return processed successfully. Refund: \${$refundAmount}.");
    }

    public function storePayment(
        Request $request,
        Order $order,
        RecordOrderPayment $recordOrderPayment
    ): RedirectResponse {
        Gate::authorize('recordPayment', $order);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        $recordOrderPayment->handle($order->id, $request->user(), $data);

        return redirect()->route('sales.show', $order)->with('success', 'Payment recorded successfully.');
    }
}

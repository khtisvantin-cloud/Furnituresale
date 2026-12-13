<?php

namespace App\Services;

use App\Models\CashierShift;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\CashierSaleNotification;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CreateSale
{
    public function __construct(private RecordStockMovement $recordStockMovement) {}

    /**
     * @param array{
     *     customer_id?: int|null,
     *     customer_name?: string,
     *     shipping_address?: string|null,
     *     payment_method: string,
     *     amount_paid?: string|int|float|null,
     *     items: list<array{product_id: int, quantity: int}>
     * } $data
     */
    public function handle(User $cashier, array $data): Order
    {
        $itemsCount = 0;
        $order = DB::transaction(function () use ($cashier, $data, &$itemsCount): Order {
            $activeShift = null;
            if ($cashier->hasRole(User::ROLE_CASHIER)) {
                $activeShift = CashierShift::query()
                    ->where('user_id', $cashier->id)
                    ->whereNull('closed_at')
                    ->lockForUpdate()
                    ->first();

                if ($activeShift === null) {
                    throw ValidationException::withMessages([
                        'shift' => 'Open a cashier shift before processing sales or payments.',
                    ]);
                }
            }

            $customer = isset($data['customer_id'])
                ? Customer::query()->findOrFail($data['customer_id'])
                : null;
            $lines = [];
            $totalCents = 0;

            foreach ($data['items'] as $item) {
                $product = Product::query()
                    ->lockForUpdate()
                    ->findOrFail($item['product_id']);
                $quantity = (int) $item['quantity'];

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Not enough stock for {$product->name}.",
                    ]);
                }

                $unitPriceCents = $product->discountedPriceCents();
                $totalCents += $unitPriceCents * $quantity;

                if ($totalCents > 9_999_999_999) {
                    throw ValidationException::withMessages([
                        'items' => 'The sale total exceeds the supported amount.',
                    ]);
                }

                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'price_cents' => $unitPriceCents,
                ];
            }

            $paidCents = Money::toCents($data['amount_paid'] ?? 0);
            if ($paidCents > $totalCents) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'The payment cannot exceed the sale total.',
                ]);
            }

            $customerName = $customer?->name
                ?? (trim($data['customer_name'] ?? '') ?: 'Walk-in customer');
            $shippingAddress = trim($data['shipping_address'] ?? '')
                ?: ($customer?->address ?: 'In-store pickup');

            $order = Order::create([
                'user_id' => $cashier->id,
                'cashier_shift_id' => $activeShift?->id,
                'customer_id' => $customer?->id,
                'customer_name' => $customerName,
                'total_amount' => Money::fromCents($totalCents),
                'amount_paid' => Money::fromCents($paidCents),
                'shipping_address' => $shippingAddress,
                'payment_method' => $data['payment_method'],
                'status' => $paidCents >= $totalCents ? 'paid' : ($paidCents > 0 ? 'partial' : 'unpaid'),
                'created_at' => now(),
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'price' => Money::fromCents($line['price_cents']),
                ]);

                $stockBefore = (int) $product->stock;
                $product->stock -= $line['quantity'];
                $product->save();
                $this->recordStockMovement->handle(
                    $product,
                    $cashier,
                    StockMovement::TYPE_SALE,
                    -$line['quantity'],
                    $stockBefore,
                    'Stock sold on invoice #'.$order->id,
                    'sale',
                    $order->id
                );
            }

            if ($paidCents > 0) {
                OrderPayment::create([
                    'order_id' => $order->id,
                    'cashier_shift_id' => $activeShift?->id,
                    'received_by' => $cashier->id,
                    'amount' => Money::fromCents($paidCents),
                    'payment_method' => $data['payment_method'],
                    'paid_at' => now(),
                ]);
            }

            $itemsCount = array_sum(array_column($lines, 'quantity'));

            return $order;
        });

        if ($cashier->hasRole(User::ROLE_CASHIER) && Schema::hasTable('notifications')) {
            $admins = User::query()
                ->where('role', User::ROLE_ADMIN)
                ->get();

            if ($admins->isNotEmpty()) {
                Notification::send($admins, new CashierSaleNotification($order, $cashier, $itemsCount));
            }
        }

        return $order;
    }
}

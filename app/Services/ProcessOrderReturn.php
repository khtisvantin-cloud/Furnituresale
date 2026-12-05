<?php

namespace App\Services;

use App\Models\CashierShift;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessOrderReturn
{
    public function __construct(private RecordStockMovement $recordStockMovement) {}

    /**
     * @param  array{
     *     items: array<array-key, array{order_item_id: int|string, quantity: int|string, restock_quantity: int|string}>,
     *     reason: string,
     *     refund_method: string
     * }  $data
     */
    public function handle(Order $order, User $processor, array $data): OrderReturn
    {
        return DB::transaction(function () use ($order, $processor, $data): OrderReturn {
            $activeShift = null;
            if ($processor->hasRole(User::ROLE_CASHIER)) {
                $activeShift = CashierShift::query()
                    ->where('user_id', $processor->id)
                    ->whereNull('closed_at')
                    ->lockForUpdate()
                    ->first();

                if ($activeShift === null) {
                    throw ValidationException::withMessages([
                        'shift' => 'Open a cashier shift before processing returns.',
                    ]);
                }
            }

            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (in_array($lockedOrder->status, ['cancelled', 'returned'], true)) {
                throw ValidationException::withMessages([
                    'items' => 'Returns cannot be processed for a cancelled or fully returned sale.',
                ]);
            }

            $orderItems = $lockedOrder->items()->lockForUpdate()->get()->keyBy('id');
            $returnedQuantities = OrderReturnItem::query()
                ->whereIn('order_item_id', $orderItems->keys())
                ->selectRaw('order_item_id, SUM(quantity) as quantity')
                ->groupBy('order_item_id')
                ->pluck('quantity', 'order_item_id');

            $lines = [];
            $returnQuantityByItem = [];
            $returnedAmountCents = 0;

            foreach ($data['items'] as $index => $submittedLine) {
                $orderItemId = (int) $submittedLine['order_item_id'];
                $quantity = (int) $submittedLine['quantity'];
                $restockQuantity = (int) $submittedLine['restock_quantity'];
                $orderItem = $orderItems->get($orderItemId);

                if ($orderItem === null) {
                    throw ValidationException::withMessages([
                        "items.{$index}.order_item_id" => 'The selected item does not belong to this sale.',
                    ]);
                }

                if ($restockQuantity > $quantity) {
                    throw ValidationException::withMessages([
                        "items.{$index}.restock_quantity" => 'The resellable quantity cannot exceed the returned quantity.',
                    ]);
                }

                if ($quantity === 0) {
                    continue;
                }

                $alreadyReturned = (int) $returnedQuantities->get($orderItemId, 0);
                $remainingQuantity = $orderItem->quantity - $alreadyReturned;
                if ($quantity > $remainingQuantity) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Only {$remainingQuantity} of this item can still be returned.",
                    ]);
                }

                $unitPriceCents = Money::toCents($orderItem->price);
                $returnedAmountCents += $unitPriceCents * $quantity;
                $returnQuantityByItem[$orderItemId] = $quantity;
                $lines[] = [
                    'order_item_id' => $orderItemId,
                    'quantity' => $quantity,
                    'restock_quantity' => $restockQuantity,
                    'unit_price_cents' => $unitPriceCents,
                    'product_id' => $orderItem->product_id,
                ];
            }

            if ($lines === []) {
                throw ValidationException::withMessages([
                    'items' => 'Select at least one item to return.',
                ]);
            }

            $restockProductIds = collect($lines)
                ->where('restock_quantity', '>', 0)
                ->pluck('product_id')
                ->unique()
                ->sort()
                ->values();
            $products = $restockProductIds->isEmpty()
                ? collect()
                : Product::query()
                    ->whereIn('id', $restockProductIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

            foreach ($lines as $line) {
                if ($line['restock_quantity'] > 0 && ! $products->has($line['product_id'])) {
                    throw ValidationException::withMessages([
                        'items' => 'A selected resellable product no longer exists in inventory.',
                    ]);
                }
            }

            $previousReturnedAmountCents = Money::toCents((string) OrderReturn::query()
                ->where('order_id', $lockedOrder->id)
                ->sum('returned_amount'));
            $netTotalBeforeReturnCents = Money::toCents($lockedOrder->total_amount)
                - $previousReturnedAmountCents;
            $paidAmountCents = Money::toCents($lockedOrder->amount_paid ?? 0);
            $balanceBeforeReturnCents = max(0, $netTotalBeforeReturnCents - $paidAmountCents);
            $refundAmountCents = max(0, $returnedAmountCents - $balanceBeforeReturnCents);
            $refundMethod = $data['refund_method'];

            if ($refundAmountCents > $paidAmountCents) {
                throw ValidationException::withMessages([
                    'items' => 'The refund cannot exceed the amount already paid.',
                ]);
            }

            if ($refundMethod === 'cash' && $refundAmountCents > 0 && $activeShift !== null) {
                $cashPayments = OrderPayment::query()
                    ->where('payment_method', 'cash')
                    ->where(function ($query) use ($activeShift, $processor): void {
                        $query->where('cashier_shift_id', $activeShift->id)
                            ->orWhere(function ($legacyQuery) use ($activeShift, $processor): void {
                                $legacyQuery->whereNull('cashier_shift_id')
                                    ->where('received_by', $processor->id)
                                    ->where('id', '>', $activeShift->payment_id_from);
                            });
                    })
                    ->sum('amount');
                $availableCashCents = Money::toCents($activeShift->opening_cash)
                    + Money::toSignedCents((string) $cashPayments);

                if ($refundAmountCents > $availableCashCents) {
                    throw ValidationException::withMessages([
                        'refund_method' => 'There is not enough cash in the open drawer for this refund.',
                    ]);
                }
            }

            $returnedAt = now();
            $orderReturn = OrderReturn::create([
                'order_id' => $lockedOrder->id,
                'cashier_shift_id' => $activeShift?->id,
                'processed_by' => $processor->id,
                'returned_amount' => Money::fromCents($returnedAmountCents),
                'refund_amount' => Money::fromCents($refundAmountCents),
                'refund_method' => $refundAmountCents > 0 ? $refundMethod : null,
                'reason' => $data['reason'],
                'returned_at' => $returnedAt,
            ]);

            foreach ($lines as $line) {
                $orderReturn->items()->create([
                    'order_item_id' => $line['order_item_id'],
                    'quantity' => $line['quantity'],
                    'restock_quantity' => $line['restock_quantity'],
                    'unit_price' => Money::fromCents($line['unit_price_cents']),
                ]);

                if ($line['restock_quantity'] > 0) {
                    $product = $products->get($line['product_id']);
                    $stockBefore = (int) $product->stock;
                    $product->stock += $line['restock_quantity'];
                    $product->save();
                    $this->recordStockMovement->handle(
                        $product,
                        $processor,
                        StockMovement::TYPE_RETURN,
                        $line['restock_quantity'],
                        $stockBefore,
                        $orderReturn->reason,
                        'return',
                        $orderReturn->id
                    );
                }
            }

            $paidAmountAfterRefundCents = $paidAmountCents - $refundAmountCents;
            if ($refundAmountCents > 0) {
                OrderPayment::create([
                    'order_id' => $lockedOrder->id,
                    'cashier_shift_id' => $activeShift?->id,
                    'received_by' => $processor->id,
                    'amount' => Money::fromSignedCents(-$refundAmountCents),
                    'payment_method' => $refundMethod,
                    'reference' => 'Return #'.$orderReturn->id,
                    'paid_at' => $returnedAt,
                ]);
            }

            $netTotalAfterReturnCents = $netTotalBeforeReturnCents - $returnedAmountCents;
            $allItemsReturned = $orderItems->every(
                fn ($orderItem): bool => (int) $returnedQuantities->get($orderItem->id, 0)
                    + ($returnQuantityByItem[$orderItem->id] ?? 0) >= $orderItem->quantity
            );
            $status = $allItemsReturned
                ? 'returned'
                : ($paidAmountAfterRefundCents >= $netTotalAfterReturnCents
                    ? 'paid'
                    : ($paidAmountAfterRefundCents > 0 ? 'partial' : 'unpaid'));

            $lockedOrder->update([
                'amount_paid' => Money::fromCents($paidAmountAfterRefundCents),
                'status' => $status,
            ]);

            return $orderReturn->load(['items.orderItem.product', 'processor']);
        }, attempts: 3);
    }
}

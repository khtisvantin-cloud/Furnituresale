<?php

namespace App\Services;

use App\Models\CashierShift;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordOrderPayment
{
    /**
     * @param  array{amount: string|int|float, payment_method: string, reference?: string|null}  $data
     */
    public function handle(int $orderId, User $receiver, array $data): Order
    {
        return DB::transaction(function () use ($orderId, $receiver, $data): Order {
            $activeShift = null;
            if ($receiver->hasRole(User::ROLE_CASHIER)) {
                $activeShift = CashierShift::query()
                    ->where('user_id', $receiver->id)
                    ->whereNull('closed_at')
                    ->lockForUpdate()
                    ->first();

                if ($activeShift === null) {
                    throw ValidationException::withMessages([
                        'shift' => 'Open a cashier shift before processing sales or payments.',
                    ]);
                }
            }

            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            if (in_array($order->status, ['cancelled', 'returned'], true)) {
                throw ValidationException::withMessages([
                    'amount' => 'Payments cannot be added to a cancelled or fully returned sale.',
                ]);
            }

            $totalCents = $order->netTotalCents();
            $paidCents = Money::toCents($order->amount_paid);
            $paymentCents = Money::toCents($data['amount']);

            if ($paymentCents > $totalCents - $paidCents) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment cannot exceed the remaining balance.',
                ]);
            }

            OrderPayment::create([
                'order_id' => $order->id,
                'cashier_shift_id' => $activeShift?->id,
                'received_by' => $receiver->id,
                'amount' => Money::fromCents($paymentCents),
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
                'paid_at' => now(),
            ]);

            $paidCents += $paymentCents;
            $order->update([
                'amount_paid' => Money::fromCents($paidCents),
                'status' => $paidCents >= $totalCents ? 'paid' : 'partial',
            ]);

            return $order->load(['customer', 'items.product', 'payments']);
        });
    }
}

<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CashierSaleNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Order $order,
        public User $cashier,
        public int $itemsCount = 0
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'invoice_number' => 'INV-'.str_pad((string) $this->order->id, 6, '0', STR_PAD_LEFT),
            'cashier_id' => $this->cashier->id,
            'cashier_name' => $this->cashier->name,
            'customer_name' => $this->order->customer_name,
            'total_amount' => number_format((float) $this->order->total_amount, 2, '.', ''),
            'amount_paid' => number_format((float) $this->order->amount_paid, 2, '.', ''),
            'payment_method' => $this->order->payment_method,
            'status' => $this->order->status,
            'items_count' => $this->itemsCount,
        ];
    }
}

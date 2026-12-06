<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function poll(Request $request): JsonResponse
    {
        if (! Schema::hasTable('notifications')) {
            return response()->json([
                'unread_count' => 0,
                'notifications' => [],
            ]);
        }

        $user = $request->user();
        $unreadCount = $user->unreadNotifications()->count();
        $notifications = $user->notifications()
            ->latest()
            ->limit(15)
            ->get()
            ->map(function (DatabaseNotification $notification): array {
                $data = is_array($notification->data) ? $notification->data : [];
                $orderId = (int) ($data['order_id'] ?? 0);
                $invoice = (string) ($data['invoice_number'] ?? ('INV-'.str_pad((string) $orderId, 6, '0', STR_PAD_LEFT)));
                $cashierName = (string) ($data['cashier_name'] ?? 'Cashier');
                $customerName = (string) ($data['customer_name'] ?? 'Walk-in customer');
                $totalAmount = number_format((float) ($data['total_amount'] ?? 0), 2);
                $status = (string) ($data['status'] ?? 'paid');

                return [
                    'id' => $notification->id,
                    'order_id' => $orderId,
                    'invoice_number' => $invoice,
                    'cashier_name' => $cashierName,
                    'customer_name' => $customerName,
                    'total_amount' => $totalAmount,
                    'status' => $status,
                    'items_count' => (int) ($data['items_count'] ?? 0),
                    'read' => $notification->read_at !== null,
                    'time_ago' => $notification->created_at?->diffForHumans() ?? '',
                    'url' => $orderId > 0 ? route('sales.show', $orderId) : route('sales.index'),
                    'read_url' => route('notifications.read', $notification->id),
                    'message' => __('dashboard.notification_cashier_sold', [
                        'cashier' => $cashierName,
                        'amount' => '$'.$totalAmount,
                        'invoice' => $invoice,
                    ]),
                ];
            })
            ->values();

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse|RedirectResponse
    {
        if (! Schema::hasTable('notifications')) {
            return $request->expectsJson()
                ? response()->json(['success' => true, 'unread_count' => 0])
                : redirect()->route('sales.index');
        }

        $user = $request->user();
        $notification = $user->notifications()->where('id', $id)->first();

        $redirectUrl = route('sales.index');
        if ($notification instanceof DatabaseNotification) {
            if ($notification->read_at === null) {
                $notification->markAsRead();
            }

            $orderId = (int) ($notification->data['order_id'] ?? 0);
            if ($orderId > 0) {
                $redirectUrl = route('sales.show', $orderId);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => $user->unreadNotifications()->count(),
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        if (Schema::hasTable('notifications')) {
            $request->user()->unreadNotifications->markAsRead();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', __('dashboard.notifications_marked_read'));
    }
}

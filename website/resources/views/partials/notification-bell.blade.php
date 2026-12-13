@php
    $hasNotificationsTable = \Illuminate\Support\Facades\Schema::hasTable('notifications');
    $unreadNotifCount = $hasNotificationsTable ? $currentUser->unreadNotifications()->count() : 0;
    $initialNotifs = $hasNotificationsTable
        ? $currentUser->notifications()->latest()->limit(10)->get()
        : collect();
    $initialNotifIds = $initialNotifs->pluck('id')->values()->all();
@endphp

<div class="dropdown" id="adminNotifDropdown"
     data-poll-url="{{ route('notifications.poll') }}"
     data-read-all-url="{{ route('notifications.read-all') }}"
     data-csrf="{{ csrf_token() }}"
     data-empty-text="{{ __('dashboard.notifications_empty') }}"
     data-initial-ids='@json($initialNotifIds)'>
    <button type="button"
            class="notif-bell-btn"
            id="adminNotifBellBtn"
            data-bs-toggle="dropdown"
            data-bs-auto-close="outside"
            aria-expanded="false"
            aria-label="{{ __('dashboard.notifications_title') }}"
            title="{{ __('dashboard.notifications_title') }}">
        <i class="fa-regular fa-bell" aria-hidden="true"></i>
        <span id="notifUnreadBadge" class="notif-badge {{ $unreadNotifCount > 0 ? '' : 'd-none' }}">
            {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
        </span>
    </button>

    <div class="dropdown-menu dropdown-menu-end notif-dropdown-menu p-0" aria-labelledby="adminNotifBellBtn">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom" style="border-color: #ece6da !important;">
            <span class="fw-bold" style="font-size: 13.5px; color: var(--fs-ink);">{{ __('dashboard.notifications_title') }}</span>
            <button type="button"
                    id="notifMarkAllReadBtn"
                    class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold {{ $unreadNotifCount > 0 ? '' : 'd-none' }}"
                    style="font-size: 12px; color: var(--fs-forest);">
                {{ __('dashboard.notifications_mark_all_read') }}
            </button>
        </div>

        <div id="notifListContainer" class="notif-list-scroll">
            @forelse ($initialNotifs as $notification)
                @php
                    $data = is_array($notification->data) ? $notification->data : [];
                    $orderId = (int) ($data['order_id'] ?? 0);
                    $invoice = (string) ($data['invoice_number'] ?? ('INV-'.str_pad((string) $orderId, 6, '0', STR_PAD_LEFT)));
                    $cashierName = (string) ($data['cashier_name'] ?? 'Cashier');
                    $customerName = (string) ($data['customer_name'] ?? 'Walk-in customer');
                    $totalAmount = number_format((float) ($data['total_amount'] ?? 0), 2);
                    $isUnread = $notification->read_at === null;
                @endphp
                <form action="{{ route('notifications.read', $notification->id) }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="notif-item {{ $isUnread ? 'is-unread' : '' }}">
                        <span class="notif-item-icon" aria-hidden="true">
                            <i class="fa-solid fa-bag-shopping"></i>
                        </span>
                        <div class="min-w-0 flex-grow-1 text-start">
                            <div class="notif-item-title">
                                {{ __('dashboard.notification_cashier_sold', ['cashier' => $cashierName, 'amount' => '$'.$totalAmount, 'invoice' => $invoice]) }}
                            </div>
                            <div class="notif-item-meta">
                                <span>{{ $customerName }}</span>
                                <span>·</span>
                                <span>{{ $notification->created_at?->diffForHumans() ?? '' }}</span>
                            </div>
                        </div>
                        @if ($isUnread)
                            <span class="notif-unread-dot" aria-hidden="true"></span>
                        @endif
                    </button>
                </form>
            @empty
                <div class="text-center text-muted small py-4 px-3">
                    <i class="fa-regular fa-bell-slash d-block mb-2" style="font-size: 18px; opacity: 0.55;" aria-hidden="true"></i>
                    {{ __('dashboard.notifications_empty') }}
                </div>
            @endforelse
        </div>
    </div>
</div>

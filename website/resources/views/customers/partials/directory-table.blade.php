<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 customer-directory-table">
        <thead>
            <tr>
                <th>{{ __('dashboard.customer_name') }}</th>
                <th>{{ __('dashboard.customer_contact') }}</th>
                @if ($hasCustomerType ?? false)
                    <th>{{ __('dashboard.customer_col_type') }}</th>
                @endif
                <th>{{ __('dashboard.customer_address') }}</th>
                <th class="text-center">{{ __('dashboard.customer_sales') }}</th>
                <th class="text-end">{{ __('dashboard.customer_total_spent') }}</th>
                <th class="text-end">{{ __('dashboard.customer_balance_due') }}</th>
                <th class="text-end">{{ __('dashboard.col_actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($customers as $record)
                @php
                    $typeLabel = ($hasCustomerType ?? false) ? $record->customerTypeLabel() : null;
                    $safeLink = ($hasMapOrTelegram ?? false) ? $record->safeExternalLink() : null;
                    $totalSpent = (float) ($record->total_spent ?? 0);
                    $balanceDue = (float) ($record->balance_due ?? 0);
                    $hasBalanceDue = $balanceDue > 0.004;

                    $trimmedName = trim((string) $record->name);
                    $nameWords = preg_split('/\s+/u', $trimmedName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    if (count($nameWords) >= 2) {
                        $initials = mb_strtoupper(mb_substr($nameWords[0], 0, 1).mb_substr($nameWords[1], 0, 1));
                    } elseif ($trimmedName !== '') {
                        $initials = mb_strtoupper(mb_substr($trimmedName, 0, 2));
                    } else {
                        $initials = 'CU';
                    }

                    $isVip = ($record->customer_type ?? '') === \App\Models\Customer::TYPE_VIP;
                    $isCorporate = ($record->customer_type ?? '') === \App\Models\Customer::TYPE_CORPORATE;
                    $avatarToneClass = $isVip
                        ? 'customer-avatar-vip'
                        : ($isCorporate ? 'customer-avatar-corporate' : 'customer-avatar-regular');
                @endphp
                <tr>
                    <td style="min-width: 190px;">
                        <div class="d-flex align-items-center gap-2">
                            <div class="customer-avatar {{ $avatarToneClass }}" aria-hidden="true">
                                <span>{{ $initials }}</span>
                                @if ($isVip)
                                    <span class="customer-avatar-crown" title="VIP">
                                        <i class="fa-solid fa-crown"></i>
                                    </span>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="fw-semibold text-dark text-truncate" style="max-width: 210px;" title="{{ $record->name }}">
                                    {{ $record->name }}
                                </div>
                                @if (filled($record->notes))
                                    <div class="small text-muted text-truncate" style="max-width: 210px;" title="{{ $record->notes }}">
                                        {{ $record->notes }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </td>

                    <td style="min-width: 165px;">
                        @if ($record->phone)
                            <div class="d-inline-flex align-items-center gap-1">
                                <span class="fw-medium small text-dark">{{ $record->phone }}</span>
                                <button type="button"
                                        class="btn-copy-phone js-copy-phone"
                                        data-copy-phone="{{ $record->phone }}"
                                        title="{{ __('dashboard.customer_copy_phone') }}"
                                        aria-label="{{ __('dashboard.customer_copy_phone') }}">
                                    <i class="fa-regular fa-copy" aria-hidden="true"></i>
                                </button>
                            </div>
                        @endif
                        @if ($record->email)
                            <div class="small text-muted text-truncate" style="max-width: 210px;" title="{{ $record->email }}">{{ $record->email }}</div>
                        @endif
                        @if ($safeLink)
                            <div class="mt-1">
                                <a href="{{ $safeLink }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="customer-link-pill">
                                    @if ($record->isTelegramLink())
                                        <i class="fa-brands fa-telegram" aria-hidden="true"></i>
                                        <span>{{ __('dashboard.open_telegram') }}</span>
                                    @else
                                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                        <span>{{ __('dashboard.open_map') }}</span>
                                    @endif
                                </a>
                            </div>
                        @endif
                        @if (! $record->phone && ! $record->email && ! $safeLink)
                            <span class="text-muted">—</span>
                        @endif
                    </td>

                    @if ($hasCustomerType ?? false)
                        <td class="text-nowrap">
                            @if ($typeLabel)
                                <span class="badge rounded-pill {{ $record->customerTypeBadgeClass() }}" style="font-size: 11px; padding: 5px 10px;">
                                    @if ($isVip)
                                        <i class="fa-solid fa-crown me-1" aria-hidden="true"></i>
                                    @elseif ($isCorporate)
                                        <i class="fa-solid fa-building me-1" aria-hidden="true"></i>
                                    @endif
                                    {{ $typeLabel }}
                                </span>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    @endif

                    <td class="text-secondary small" style="max-width: 220px;">
                        <div class="text-truncate" title="{{ $record->address ?: '' }}">
                            {{ $record->address ?: '—' }}
                        </div>
                    </td>

                    <td class="text-center text-nowrap">
                        <span class="customer-orders-pill">
                            {{ (int) $record->orders_count }}
                        </span>
                    </td>

                    <td class="text-end text-nowrap">
                        <div class="fw-semibold text-dark">${{ number_format($totalSpent, 2) }}</div>
                    </td>

                    <td class="text-end text-nowrap">
                        @if ($hasBalanceDue)
                            <span class="balance-badge balance-badge-due">
                                <i class="fa-solid fa-circle-exclamation me-1" aria-hidden="true"></i>${{ number_format($balanceDue, 2) }}
                            </span>
                        @else
                            <span class="balance-badge balance-badge-clear">
                                ${{ number_format(0, 2) }}
                            </span>
                        @endif
                    </td>

                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex align-items-center gap-1">
                            <a href="{{ route('sales.create', ['customer_id' => $record->id]) }}"
                               class="btn btn-customer-action btn-customer-sale"
                               title="{{ __('dashboard.customer_new_sale') }}">
                                <i class="fa-solid fa-cart-plus" aria-hidden="true"></i>
                                <span class="ms-1">{{ __('dashboard.customer_new_sale_short') }}</span>
                            </a>

                            <button type="button"
                                    class="btn btn-customer-action btn-customer-icon btn-customer-history js-view-history"
                                    data-history-url="{{ route('customers.history', $record) }}"
                                    data-customer-name="{{ $record->name }}"
                                    title="{{ __('dashboard.customer_view_history') }}">
                                <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                                <span class="visually-hidden">{{ __('dashboard.customer_view_history') }}</span>
                            </button>

                            <a href="{{ route('customers.edit', $record) }}"
                               class="btn btn-customer-action btn-customer-icon btn-forest-outline js-edit-customer"
                               data-update-url="{{ route('customers.update', $record) }}"
                               data-customer-name="{{ $record->name }}"
                               data-customer-phone="{{ $record->phone }}"
                               data-customer-email="{{ $record->email }}"
                               data-customer-type="{{ $record->customer_type ?? \App\Models\Customer::TYPE_REGULAR }}"
                               data-customer-link="{{ $record->map_or_telegram_link }}"
                               data-customer-address="{{ $record->address }}"
                               data-customer-notes="{{ $record->notes }}"
                               title="{{ __('dashboard.customer_edit') }}">
                                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                <span class="visually-hidden">{{ __('dashboard.customer_edit') }}</span>
                            </a>

                            <button type="button"
                                    class="btn btn-customer-action btn-customer-icon btn-customer-delete js-delete-customer"
                                    data-delete-url="{{ route('customers.destroy', $record) }}"
                                    data-customer-name="{{ $record->name }}"
                                    data-orders-count="{{ (int) $record->orders_count }}"
                                    title="{{ __('dashboard.customer_delete') }}">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span class="visually-hidden">{{ __('dashboard.customer_delete') }}</span>
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ ($hasCustomerType ?? false) ? 8 : 7 }}">
                        <div class="empty-state py-4 text-center">
                            <span class="empty-state-icon d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                                  style="width: 48px; height: 48px; background: #f4efe4; color: #1e4433;"
                                  aria-hidden="true">
                                <i class="fa-solid fa-users"></i>
                            </span>
                            <div class="text-muted small">{{ __('dashboard.no_customers_saved') }}</div>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($customers->total() > 0)
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3 pt-3 border-top customer-pagination-bar">
        <div class="small text-muted">
            {{ __('dashboard.showing_results', [
                'from' => number_format((int) $customers->firstItem()),
                'to' => number_format((int) $customers->lastItem()),
                'total' => number_format($customers->total()),
            ]) }}
        </div>
        <div class="customer-pagination-links">
            {{ $customers->links() }}
        </div>
    </div>
@endif

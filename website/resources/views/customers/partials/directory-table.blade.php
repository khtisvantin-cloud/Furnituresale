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
                @endphp
                <tr>
                    <td style="min-width: 145px;">
                        <div class="fw-semibold text-dark">{{ $record->name }}</div>
                        @if (filled($record->notes))
                            <div class="small text-muted text-truncate" style="max-width: 180px;" title="{{ $record->notes }}">
                                {{ $record->notes }}
                            </div>
                        @endif
                    </td>

                    <td style="min-width: 150px;">
                        @if ($record->phone)
                            <div class="fw-medium small">{{ $record->phone }}</div>
                        @endif
                        @if ($record->email)
                            <div class="small text-muted text-truncate" style="max-width: 170px;" title="{{ $record->email }}">{{ $record->email }}</div>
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
                                    {{ $typeLabel }}
                                </span>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    @endif

                    <td class="text-secondary small" style="max-width: 185px;">
                        <div class="text-truncate" title="{{ $record->address ?: '' }}">
                            {{ $record->address ?: '—' }}
                        </div>
                    </td>

                    <td class="text-center text-nowrap">
                        <span class="badge rounded-pill" style="background: #e9efe9; color: #1e4433;">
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
                            <button type="button"
                                    class="btn btn-customer-action btn-customer-history js-view-history"
                                    data-history-url="{{ route('customers.history', $record) }}"
                                    data-customer-name="{{ $record->name }}"
                                    title="{{ __('dashboard.customer_view_history') }}">
                                <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                                <span class="d-none d-xxl-inline ms-1">{{ __('dashboard.customer_view_history') }}</span>
                            </button>

                            <a href="{{ route('customers.edit', $record) }}"
                               class="btn btn-customer-action btn-forest-outline"
                               title="{{ __('dashboard.customer_edit') }}">
                                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                <span class="d-none d-xxl-inline ms-1">{{ __('dashboard.customer_edit') }}</span>
                            </a>

                            <button type="button"
                                    class="btn btn-customer-action btn-customer-delete js-delete-customer"
                                    data-delete-url="{{ route('customers.destroy', $record) }}"
                                    data-customer-name="{{ $record->name }}"
                                    data-orders-count="{{ (int) $record->orders_count }}"
                                    title="{{ __('dashboard.customer_delete') }}">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span class="d-none d-xxl-inline ms-1">{{ __('dashboard.customer_delete') }}</span>
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ ($hasCustomerType ?? false) ? 8 : 7 }}">
                        <div class="empty-state">
                            <span class="empty-state-icon" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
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

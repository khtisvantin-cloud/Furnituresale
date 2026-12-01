@extends('layouts.admin')

@section('page-title', __('dashboard.title_sales'))

@section('content')
<section class="card border-0">
    <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h5 mb-0 fw-bold">{{ __('dashboard.sales_and_invoices') }}</h2>
            <span class="small text-muted">{{ __('dashboard.sales_subtitle') }}</span>
        </div>
        <a href="{{ route('sales.create') }}" class="btn btn-new-sale-amber btn-sm text-decoration-none">
            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> {{ __('dashboard.new_sale_btn') }}
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('dashboard.invoice') }}</th>
                        <th>{{ __('dashboard.date') }}</th>
                        <th>{{ __('dashboard.customer') }}</th>
                        <th>{{ __('dashboard.cashier') }}</th>
                        <th>{{ __('dashboard.total') }}</th>
                        <th>{{ __('dashboard.paid') }}</th>
                        <th>{{ __('dashboard.balance') }}</th>
                        <th>{{ __('dashboard.status') }}</th>
                        <th class="text-end">{{ __('dashboard.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php
                            $badge = ['paid' => 'pill-completed', 'partial' => 'pill-pending', 'unpaid' => 'pill-unpaid'][$order->status] ?? 'badge bg-secondary';
                            $statusLabel = match ($order->status) {
                                'paid' => __('dashboard.status_paid'),
                                'partial' => __('dashboard.status_partial'),
                                'unpaid' => __('dashboard.status_unpaid'),
                                default => ucfirst($order->status),
                            };
                        @endphp
                        <tr>
                            <td class="fw-semibold font-monospace">INV-{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</td>
                            <td class="text-muted small">{{ $order->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="fw-medium">{{ $order->customer_name }}</td>
                            <td>{{ $order->cashier?->name ?? '—' }}</td>
                            <td class="fw-semibold">${{ number_format((float) $order->netTotal(), 2) }}</td>
                            <td class="text-success">${{ number_format((float) $order->amount_paid, 2) }}</td>
                            <td class="{{ (float) $order->balanceDue() > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                                ${{ number_format((float) $order->balanceDue(), 2) }}
                            </td>
                            <td>
                                <span class="{{ $badge }}">{{ $statusLabel }}</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('sales.show', $order) }}" class="btn btn-sm btn-outline-secondary">{{ __('dashboard.view_invoice') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="empty-state">
                                    <span class="empty-state-icon" aria-hidden="true"><i class="fa-solid fa-file-invoice"></i></span>
                                    <div class="text-muted small fw-medium">{{ __('dashboard.no_sales_recorded') }}</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="p-3 border-top">{{ $orders->links() }}</div>
        @endif
    </div>
</section>
@endsection

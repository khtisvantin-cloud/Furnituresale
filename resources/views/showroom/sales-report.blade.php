@extends('layouts.admin')

@section('page-title', __('dashboard.title_sales_report'))

@push('styles')
    @include('showroom.partials.report-styles')
@endpush

@section('content')
@php
    $todayStr = now()->toDateString();
    $presets = [
        [
            'label' => __('dashboard.preset_today'),
            'from' => $todayStr,
            'to' => $todayStr,
        ],
        [
            'label' => __('dashboard.preset_7days'),
            'from' => now()->subDays(6)->toDateString(),
            'to' => $todayStr,
        ],
        [
            'label' => __('dashboard.preset_30days'),
            'from' => now()->subDays(29)->toDateString(),
            'to' => $todayStr,
        ],
        [
            'label' => __('dashboard.preset_this_month'),
            'from' => now()->startOfMonth()->toDateString(),
            'to' => $todayStr,
        ],
        [
            'label' => __('dashboard.preset_this_year'),
            'from' => now()->startOfYear()->toDateString(),
            'to' => $todayStr,
        ],
    ];

    $netSalesVal = max(0.0, (float) $summary->net_sales);
    $collectedVal = max(0.0, (float) $summary->amount_collected);
    $balanceVal = max(0.0, (float) $summary->balance_due);
    $returnedVal = max(0.0, (float) $summary->returned_amount);
    $collectionRate = $netSalesVal > 0 ? min(100, (int) round(($collectedVal / $netSalesVal) * 100)) : 0;

    $circumference = 2 * M_PI * 36;
    $collectedArc = $netSalesVal > 0 ? min(1.0, $collectedVal / $netSalesVal) * $circumference : 0.0;
    $balanceArc = max(0.0, $circumference - $collectedArc);

    $salesChartValues = [
        ['label' => __('dashboard.net_sales_label'), 'value' => $netSalesVal, 'color' => '#1E4433'],
        ['label' => __('dashboard.payments_collected_label'), 'value' => $collectedVal, 'color' => '#1C9C5A'],
        ['label' => __('dashboard.outstanding_balance_label'), 'value' => $balanceVal, 'color' => '#D9881E'],
        ['label' => __('dashboard.returns_label'), 'value' => $returnedVal, 'color' => '#DC3545'],
    ];
    $maxSalesChartValue = max(1, ...array_column($salesChartValues, 'value'));
@endphp

<div class="d-none d-print-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
    <img src="{{ asset('images/brand-logo.png') }}?v=2" alt="{{ config('store.name', 'FurnitureStore') }}" style="height: 68px; width: auto; object-fit: contain;">
    <span class="small text-muted">{{ now()->format('Y-m-d H:i') }}</span>
</div>

<!-- Top Header & Actions -->
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
    <div>
        <h2 class="h4 fw-bold mb-1" style="color: #17221b;">{{ __('dashboard.sales_report_heading') }}</h2>
        <p class="text-muted small mb-0">{{ __('dashboard.sales_report_subtitle') }}</p>
    </div>
    <div class="d-flex align-items-center gap-2 no-print">
        <a href="{{ route('reports.sales.export', $dateRange) }}" class="btn-report-export">
            <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
            <span>{{ __('dashboard.export_to_excel') }}</span>
        </a>
        <button type="button" class="btn-report-print" onclick="window.print()">
            <i class="fa-solid fa-print" aria-hidden="true"></i>
            <span>{{ __('dashboard.print_report') }}</span>
        </button>
    </div>
</div>

<!-- Segmented Pill Switcher -->
<div class="mb-4 no-print">
    <nav class="report-tab-bar" aria-label="{{ __('dashboard.title_reports') }}">
        <a class="report-tab-pill" href="{{ route('reports.index') }}">
            <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
            <span>{{ __('dashboard.tab_inventory_report') }}</span>
        </a>
        <a class="report-tab-pill active" href="{{ route('reports.sales') }}" aria-current="page">
            <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
            <span>{{ __('dashboard.tab_sales_report') }}</span>
        </a>
    </nav>
</div>

<!-- Date Filter Card with Quick Presets -->
<form action="{{ route('reports.sales') }}" method="GET" class="report-section-card p-3 p-md-4 mb-4 no-print">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="small text-muted fw-semibold me-1">
            <i class="fa-regular fa-calendar me-1" aria-hidden="true"></i>{{ __('dashboard.date') }}:
        </span>
        @foreach ($presets as $preset)
            @php
                $isActivePreset = $dateRange['from'] === $preset['from'] && $dateRange['to'] === $preset['to'];
            @endphp
            <a href="{{ route('reports.sales', ['from' => $preset['from'], 'to' => $preset['to']]) }}"
               class="report-preset-pill {{ $isActivePreset ? 'active' : '' }}">
                {{ $preset['label'] }}
            </a>
        @endforeach
    </div>

    <div class="row g-3 align-items-end">
        <div class="col-sm-4 col-lg-3">
            <label for="from" class="form-label small fw-semibold text-secondary mb-1">{{ __('dashboard.date_from') }}</label>
            <input id="from" name="from" type="date" value="{{ $dateRange['from'] }}" class="form-control bg-white" required>
        </div>
        <div class="col-sm-4 col-lg-3">
            <label for="to" class="form-label small fw-semibold text-secondary mb-1">{{ __('dashboard.date_to') }}</label>
            <input id="to" name="to" type="date" value="{{ $dateRange['to'] }}" class="form-control bg-white" required>
        </div>
        <div class="col-sm-4 col-lg-3">
            <button type="submit" class="btn btn-shift-dark w-100">
                <i class="fa-solid fa-filter me-1" aria-hidden="true"></i>{{ __('dashboard.apply_dates') }}
            </button>
        </div>
    </div>
</form>

@unless ($hasPaidAmount)
    <div class="alert alert-info mb-4">
        This database does not store payment amounts. Orders marked paid are counted as fully paid; other statuses are counted as unpaid.
    </div>
@endunless

<!-- 4 Modern KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="report-kpi-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="text-muted small fw-semibold">{{ __('dashboard.sales_short') }}</span>
                <span class="report-kpi-icon" style="background: #eef4f0; color: #1e4433;" aria-hidden="true">
                    <i class="fa-solid fa-receipt"></i>
                </span>
            </div>
            <div>
                <div class="report-kpi-value" style="color: #1e4433;">{{ number_format((int) $summary->total_orders) }}</div>
                <div class="small text-muted mt-1">{{ __('dashboard.orders_in_period') }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="report-kpi-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="text-muted small fw-semibold">{{ __('dashboard.net_sales_label') }}</span>
                <span class="report-kpi-icon" style="background: #e6f5ed; color: #157347;" aria-hidden="true">
                    <i class="fa-solid fa-chart-line"></i>
                </span>
            </div>
            <div>
                <div class="report-kpi-value" style="color: #157347;">${{ number_format($netSalesVal, 2) }}</div>
                <div class="small text-muted mt-1 report-num">{{ __('dashboard.returns_inline', ['amount' => number_format($returnedVal, 2)]) }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="report-kpi-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="text-muted small fw-semibold">{{ __('dashboard.payments_collected_label') }}</span>
                <span class="report-kpi-icon" style="background: #fbf2e4; color: #b57b38;" aria-hidden="true">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
            <div>
                <div class="report-kpi-value" style="color: #1e4433;">${{ number_format($collectedVal, 2) }}</div>
                <div class="small text-muted mt-1 report-num">{{ __('dashboard.collection_rate') }}: <strong>{{ $collectionRate }}%</strong></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        @php
            $hasDue = $balanceVal > 0;
        @endphp
        <div class="report-kpi-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="text-muted small fw-semibold">{{ __('dashboard.outstanding_balance_label') }}</span>
                <span class="report-kpi-icon"
                      style="background: {{ $hasDue ? '#fdecec' : '#e6f5ed' }}; color: {{ $hasDue ? '#c81e1e' : '#157347' }};"
                      aria-hidden="true">
                    <i class="fa-solid {{ $hasDue ? 'fa-clock' : 'fa-check-double' }}"></i>
                </span>
            </div>
            <div>
                <div class="report-kpi-value" style="color: {{ $hasDue ? '#c81e1e' : '#157347' }};">${{ number_format($balanceVal, 2) }}</div>
                <div class="small text-muted mt-1">{{ $hasDue ? __('dashboard.awaiting_collection') : __('dashboard.all_settled') }}</div>
            </div>
        </div>
    </div>
</div>

<!-- 2-Column Collection Donut + Financial Overview -->
<section class="report-section-card mb-4">
    <div class="p-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-color: #efeae0 !important;">
        <h3 class="h6 fw-bold mb-0" style="font-size: 16px;">{{ __('dashboard.sales_overview_heading') }}</h3>
        <span class="badge rounded-pill px-3 py-2 report-num" style="background: #f5f0e5; color: #4f5b53; font-weight: 600;">
            <i class="fa-regular fa-calendar me-1" aria-hidden="true"></i>
            {{ __('dashboard.date_range_to', ['from' => $dateRange['from'], 'to' => $dateRange['to']]) }}
        </span>
    </div>

    <div class="p-4">
        <div class="row g-4 align-items-center">
            <div class="col-lg-4 text-center">
                <div class="report-donut-wrap">
                    <svg viewBox="0 0 100 100" class="report-donut-svg" role="img" aria-label="{{ __('dashboard.collection_rate') }}">
                        <circle cx="50" cy="50" r="36" fill="none" stroke="#ece6da" stroke-width="11"></circle>
                        @if ($netSalesVal > 0)
                            @if ($balanceArc > 0)
                                <circle cx="50" cy="50" r="36" fill="none" stroke="#D9A05B" stroke-width="11"
                                        stroke-dasharray="{{ number_format($balanceArc, 3, '.', '') }} {{ number_format($circumference, 3, '.', '') }}"
                                        stroke-dashoffset="{{ number_format(-$collectedArc, 3, '.', '') }}"></circle>
                            @endif
                            @if ($collectedArc > 0)
                                <circle cx="50" cy="50" r="36" fill="none" stroke="#1E4433" stroke-width="11"
                                        stroke-dasharray="{{ number_format($collectedArc, 3, '.', '') }} {{ number_format($circumference, 3, '.', '') }}"
                                        stroke-dashoffset="0"></circle>
                            @endif
                        @endif
                    </svg>
                    <div class="report-donut-center">
                        <div class="fw-bold report-num" style="font-size: 26px; color: #1e4433; line-height: 1.1;">
                            {{ $collectionRate }}%
                        </div>
                        <div class="text-muted small mt-1" style="font-size: 11.5px;">
                            {{ __('dashboard.collection_rate') }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                @foreach ($salesChartValues as $chartValue)
                    <div class="{{ $loop->last ? '' : 'mb-3' }}">
                        <div class="d-flex justify-content-between align-items-center gap-3 mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <span class="rounded-circle" style="width: 10px; height: 10px; background: {{ $chartValue['color'] }};"></span>
                                <span class="fw-semibold" style="font-size: 13.5px;">{{ $chartValue['label'] }}</span>
                            </div>
                            <strong class="report-num text-nowrap" style="font-size: 13.5px;">${{ number_format($chartValue['value'], 2) }}</strong>
                        </div>
                        <div class="report-progress-track"
                             role="progressbar"
                             aria-label="{{ $chartValue['label'] }}"
                             aria-valuenow="{{ $chartValue['value'] }}"
                             aria-valuemin="0"
                             aria-valuemax="{{ $maxSalesChartValue }}">
                            <div class="report-progress-fill"
                                 style="width: {{ ($chartValue['value'] / $maxSalesChartValue) * 100 }}%; background: {{ $chartValue['color'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- Invoices Table -->
<section class="report-section-card overflow-hidden">
    <div class="p-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-color: #efeae0 !important;">
        <div class="d-flex align-items-center gap-2">
            <h3 class="h6 fw-bold mb-0" style="font-size: 16px;">{{ __('dashboard.invoices_heading') }}</h3>
            <span class="badge rounded-pill report-num" style="background: #efeae0; color: #3d4841; font-weight: 700;">
                {{ number_format($orders->total()) }}
            </span>
        </div>
        <span class="text-muted small report-num">{{ __('dashboard.date_range_to', ['from' => $dateRange['from'], 'to' => $dateRange['to']]) }}</span>
    </div>

    <div class="table-responsive">
        <table class="table report-table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('dashboard.invoice') }}</th>
                    <th>{{ __('dashboard.date') }}</th>
                    <th>{{ __('dashboard.customer') }}</th>
                    <th>{{ __('dashboard.cashier') }}</th>
                    <th class="text-center">{{ __('dashboard.col_items') }}</th>
                    <th class="text-end">{{ __('dashboard.col_returned') }}</th>
                    <th class="text-end">{{ __('dashboard.col_net_total') }}</th>
                    <th class="text-end">{{ __('dashboard.col_net_paid') }}</th>
                    <th class="text-end">{{ __('dashboard.balance') }}</th>
                    <th class="text-center">{{ __('dashboard.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    @php
                        $invoiceCode = 'INV-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
                        $rowBalance = (float) $order->report_balance_due;
                        $rowReturned = (float) $order->report_returned_amount;
                        $statusBadgeClass = match ($order->status) {
                            'paid' => 'status-soft-paid',
                            'partial' => 'status-soft-partial',
                            'unpaid' => 'status-soft-unpaid',
                            default => 'status-soft-neutral',
                        };
                        $statusLabel = match ($order->status) {
                            'paid' => __('dashboard.status_paid'),
                            'partial' => __('dashboard.status_partial'),
                            'unpaid' => __('dashboard.status_unpaid'),
                            default => ucfirst($order->status),
                        };
                    @endphp
                    <tr>
                        <td class="text-nowrap">
                            @if ($canViewInvoices && (auth()->user()->hasRole('admin') || (int) $order->user_id === (int) auth()->id()))
                                <a href="{{ route('sales.show', ['order' => $order->id]) }}"
                                   class="fw-bold text-decoration-none report-num"
                                   style="color: #1e4433;">
                                    {{ $invoiceCode }}
                                </a>
                            @else
                                <span class="fw-bold report-num">{{ $invoiceCode }}</span>
                            @endif
                        </td>
                        <td class="text-muted small text-nowrap report-num">{{ $order->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td class="fw-medium">{{ $hasCustomerRelation ? ($order->customer?->name ?? $order->customer_name) : $order->customer_name }}</td>
                        <td class="text-muted">{{ $hasCashierRelation ? ($order->cashier?->name ?? '—') : '—' }}</td>
                        <td class="text-center report-num">{{ $order->items_count ?? 0 }}</td>
                        <td class="text-end report-num {{ $rowReturned > 0 ? 'text-danger fw-medium' : 'text-muted' }}">
                            ${{ number_format($rowReturned, 2) }}
                        </td>
                        <td class="text-end fw-semibold report-num">${{ number_format((float) $order->report_net_total, 2) }}</td>
                        <td class="text-end report-num" style="color: #157347;">${{ number_format((float) $order->report_amount_paid, 2) }}</td>
                        <td class="text-end report-num {{ $rowBalance > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                            ${{ number_format($rowBalance, 2) }}
                        </td>
                        <td class="text-center">
                            <span class="badge rounded-pill px-2 py-1 {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-5">
                            <i class="fa-regular fa-file-lines d-block mb-2" style="font-size: 22px; opacity: 0.55;" aria-hidden="true"></i>
                            {{ __('dashboard.no_sales_for_dates') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($orders->hasPages())
        <div class="p-3 border-top no-print" style="border-color: #efeae0 !important;">
            {{ $orders->links() }}
        </div>
    @endif
</section>
@endsection

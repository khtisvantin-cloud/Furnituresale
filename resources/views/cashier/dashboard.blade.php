@extends('layouts.admin')

@section('page-title', __('dashboard.title_cashier_dashboard'))

@push('styles')
<style>
    .monthly-summary-card {
        background: #ffffff !important;
        border: 1px solid #EAE6DF !important;
        border-radius: 16px !important;
        box-shadow: 0 4px 20px rgb(20 58 40 / 5%) !important;
    }

    .monthly-date-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #F6F3EC;
        color: #5C5952;
        border: 1px solid #EAE4D7;
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 12px;
        font-weight: 600;
    }

    .monthly-donut-layout {
        display: grid;
        grid-template-columns: 152px minmax(0, 1fr);
        align-items: center;
        gap: 18px;
    }

    .monthly-donut-wrap {
        position: relative;
        width: 148px;
        height: 148px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .monthly-donut-svg {
        width: 148px;
        height: 148px;
        overflow: visible;
    }

    .monthly-donut-slice {
        cursor: pointer;
        transition: stroke-width .18s ease, opacity .18s ease, filter .18s ease;
    }

    .monthly-donut-slice:hover,
    .monthly-donut-slice.is-active {
        stroke-width: 18.5;
        filter: drop-shadow(0 3px 6px rgb(20 58 40 / 18%));
    }

    .monthly-donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        pointer-events: none;
        padding: 18px;
    }

    .monthly-donut-rate {
        font-size: 24px;
        font-weight: 800;
        line-height: 1.05;
        letter-spacing: -.02em;
        color: #143A28;
        font-variant-numeric: tabular-nums;
    }

    .monthly-donut-sublabel {
        font-size: 10.5px;
        font-weight: 600;
        color: #6B675E;
        margin-top: 3px;
        line-height: 1.2;
        max-width: 88px;
    }

    .monthly-donut-tooltip {
        position: absolute;
        top: -10px;
        left: 50%;
        transform: translate(-50%, -100%);
        background: #17221b;
        color: #ffffff;
        padding: 6px 11px;
        border-radius: 9px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
        box-shadow: 0 8px 20px rgb(0 0 0 / 18%);
        pointer-events: none;
        opacity: 0;
        visibility: hidden;
        transition: opacity .15s ease, transform .15s ease, visibility .15s ease;
        z-index: 20;
        font-variant-numeric: tabular-nums;
    }

    .monthly-donut-tooltip.is-visible {
        opacity: 1;
        visibility: visible;
        transform: translate(-50%, -108%);
    }

    .monthly-legend-card {
        border-radius: 12px;
        border: 1px solid #ECE8E0;
        background: #ffffff;
        padding: 11px 13px;
        transition: border-color .16s ease, box-shadow .16s ease, transform .16s ease;
        cursor: pointer;
    }

    .monthly-legend-card:hover,
    .monthly-legend-card.is-active {
        border-color: #D9A05B;
        box-shadow: 0 4px 12px rgb(20 58 40 / 6%);
        transform: translateY(-1px);
    }

    .monthly-legend-dot {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        flex-shrink: 0;
    }

    .monthly-legend-value {
        font-size: 15px;
        font-weight: 700;
        color: #17221b;
        font-variant-numeric: tabular-nums;
    }

    .monthly-rate-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .monthly-rate-pill-collected {
        background: #ECFDF5;
        color: #065F46;
        border: 1px solid #C6F0DC;
    }

    .monthly-rate-pill-outstanding {
        background: #FDF4E7;
        color: #9A5B13;
        border: 1px solid #F3DEC0;
    }

    .monthly-rate-pill-neutral {
        background: #F3F4F6;
        color: #6B7280;
        border: 1px solid #E5E7EB;
    }

    .monthly-metric-strip {
        background: #F6F3EC;
        border: 1px solid #ECE6DA;
        border-radius: 12px;
        padding: 14px 16px;
        margin-top: 18px;
    }

    .monthly-metric-col {
        padding: 0 12px;
    }

    .monthly-metric-col:first-child {
        padding-left: 2px;
    }

    .monthly-metric-col:last-child {
        padding-right: 2px;
    }

    .monthly-metric-col + .monthly-metric-col {
        border-left: 1px solid #E4DDD0;
    }

    .monthly-metric-icon {
        width: 24px;
        height: 24px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11.5px;
        background: #ffffff;
        color: #143A28;
        border: 1px solid #E8E1D3;
        flex-shrink: 0;
    }

    .monthly-metric-number {
        font-size: 20px;
        font-weight: 800;
        color: #17221b;
        letter-spacing: -.02em;
        font-variant-numeric: tabular-nums;
        line-height: 1.2;
    }

    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }

    @media (max-width: 575.98px) {
        .monthly-donut-layout {
            grid-template-columns: 1fr;
        }

        .monthly-metric-col {
            padding: 8px 0;
        }

        .monthly-metric-col + .monthly-metric-col {
            border-left: 0;
            border-top: 1px solid #E4DDD0;
        }
    }
</style>
@endpush

@section('content')
<!-- Greeting & Scanner + Action Toolbar -->
<div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1" style="font-size: 26px; letter-spacing: -.02em;">{{ __('dashboard.welcome_user', ['name' => auth()->user()->name]) }}</h2>
        <p class="text-secondary mb-0" style="font-size: 14px;">{{ __('dashboard.cashier_subtitle') }}</p>
    </div>

    <div class="text-end">
        <div class="mb-2">
            <span class="scanner-status">
                <span>{{ __('dashboard.scanner_connected') }}</span>
                <span class="scanner-dot" aria-hidden="true"></span>
            </span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
            @if ($activeShift)
                <a href="{{ route('cashier.shifts.index') }}" class="btn btn-shift-dark text-decoration-none">
                    <i class="fa-solid fa-door-open me-1" aria-hidden="true"></i> {{ __('dashboard.cashier_shift') }}
                </a>
            @else
                <a href="{{ route('cashier.shifts.index') }}" class="btn btn-shift-dark text-decoration-none">
                    <i class="fa-solid fa-door-open me-1" aria-hidden="true"></i> {{ __('dashboard.open_cashier_shift') }}
                </a>
            @endif

            <a href="{{ route('sales.index') }}" class="btn btn-history-outline text-decoration-none">
                <i class="fa-solid fa-clock-rotate-left me-1" aria-hidden="true"></i> {{ __('dashboard.sales_history') }}
            </a>

            @if ($activeShift)
                <a href="{{ route('sales.create') }}" class="btn btn-new-sale-amber text-decoration-none">
                    <i class="fa-solid fa-cart-shopping me-1" aria-hidden="true"></i> {{ __('dashboard.new_sale') }}
                </a>
            @endif
        </div>
    </div>
</div>

<!-- Row 1: 4 Circular KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <span class="stat-circle stat-circle-purple" aria-hidden="true">
                <i class="fa-solid fa-cart-shopping"></i>
            </span>
            <div>
                <div class="stat-label">{{ __('dashboard.sales_today') }}</div>
                <div class="stat-number">{{ number_format($todaySalesCount) }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex flex-column justify-content-center">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                <span class="stat-label mb-0">{{ __('dashboard.todays_sales_total') }}</span>
                <span class="trend-pill">
                    {{ ($todaySalesTrendPercent ?? 0) >= 0 ? '+' : '' }}{{ number_format((float) ($todaySalesTrendPercent ?? 0), 1) }}% ↗
                </span>
            </div>
            <div class="stat-number">${{ number_format((float) $todaySalesTotal, 2) }}</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card-white d-flex align-items-center gap-3">
            <span class="stat-circle stat-circle-green" aria-hidden="true">
                <i class="fa-solid fa-money-bill-wave"></i>
            </span>
            <div>
                <div class="stat-label">{{ __('dashboard.payments_collected_net') }}</div>
                <div class="stat-number">${{ number_format($todayPaymentsReceived, 2) }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card-white d-flex align-items-center gap-3">
            <span class="stat-circle stat-circle-amber" aria-hidden="true">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </span>
            <div>
                <div class="stat-label">{{ __('dashboard.outstanding_payments') }}</div>
                <div class="stat-number">${{ number_format($pendingBalance, 2) }}</div>
                @if ($pendingPaymentsCount > 0)
                    <div class="text-muted" style="font-size: 11.5px;">{{ __('dashboard.sales_due', ['count' => number_format($pendingPaymentsCount)]) }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Monthly Summary + Low Stock Alert (Left) & Sales Trend Chart (Right) -->
@php
    $monthlySalesCount = (int) ($monthSalesCount ?? 0);
    $monthlyValue = max(0.0, (float) ($monthSalesTotal ?? 0));
    $collectedAmount = max(0.0, (float) ($monthPaymentsReceived ?? 0));
    $outstandingAmount = max(0.0, $monthlyValue - $collectedAmount);
    $collectionRate = $monthlyValue > 0
        ? (int) min(100, max(0, round(($collectedAmount / $monthlyValue) * 100)))
        : 0;
    $outstandingRate = $monthlyValue > 0 ? max(0, 100 - $collectionRate) : 0;

    $donutRadius = 58;
    $donutCircumference = 2 * M_PI * $donutRadius;
    $hasCollectedSlice = $monthlyValue > 0 && $collectedAmount > 0.004;
    $hasOutstandingSlice = $monthlyValue > 0 && $outstandingAmount > 0.004;
    $hasBothSlices = $hasCollectedSlice && $hasOutstandingSlice;
    $sliceGap = $hasBothSlices ? 18.0 : 0.0;
    $usableCircumference = max(0.0, $donutCircumference - $sliceGap);
    $collectedRatio = $monthlyValue > 0 ? min(1.0, max(0.0, $collectedAmount / $monthlyValue)) : 0.0;

    $collectedDash = $hasBothSlices
        ? max(8.0, round($usableCircumference * $collectedRatio, 2))
        : ($hasCollectedSlice ? round($donutCircumference, 2) : 0.0);

    $outstandingDash = $hasBothSlices
        ? max(8.0, round($usableCircumference - $collectedDash, 2))
        : ($hasOutstandingSlice ? round($donutCircumference, 2) : 0.0);

    $outstandingOffset = $hasBothSlices
        ? -round($collectedDash + ($sliceGap / 2), 2)
        : 0.0;
@endphp
<div class="row g-3 mb-4 align-items-stretch">
    <div class="col-xl-5 d-flex flex-column gap-3">
        <section class="card monthly-summary-card border-0 flex-grow-1" id="thisMonthSummaryCard">
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <!-- 1. Header Row -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h2 class="h6 mb-0 fw-bold" style="font-size: 16px; color: #17221b;">{{ __('dashboard.this_months_summary') }}</h2>
                    <span class="monthly-date-pill">
                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                        <span>{{ now()->locale(app()->getLocale())->translatedFormat('F Y') }}</span>
                    </span>
                </div>

                <!-- 2. Center Section: Interactive Donut Chart & Modern Legend -->
                <div class="monthly-donut-layout my-auto py-1">
                    <div class="monthly-donut-wrap">
                        <div id="monthlyDonutTooltip" class="monthly-donut-tooltip" role="status" aria-live="polite"></div>

                        <svg class="monthly-donut-svg"
                             viewBox="0 0 156 156"
                             role="img"
                             aria-label="{{ __('dashboard.this_months_summary') }} — {{ __('dashboard.collection_rate') }} {{ $collectionRate }}%">
                            <!-- Empty / Base Ring -->
                            <circle cx="78"
                                    cy="78"
                                    r="{{ $donutRadius }}"
                                    fill="none"
                                    stroke="#E5E7EB"
                                    stroke-width="16"></circle>

                            @if ($hasOutstandingSlice)
                                <circle class="monthly-donut-slice"
                                        cx="78"
                                        cy="78"
                                        r="{{ $donutRadius }}"
                                        fill="none"
                                        stroke="#D9A05B"
                                        stroke-width="16"
                                        stroke-linecap="{{ $hasBothSlices ? 'round' : 'butt' }}"
                                        stroke-dasharray="{{ $outstandingDash }} {{ round($donutCircumference, 2) }}"
                                        stroke-dashoffset="{{ $outstandingOffset }}"
                                        transform="rotate(-90 78 78)"
                                        data-segment="outstanding"
                                        data-label="{{ __('dashboard.outstanding_short') }}"
                                        data-amount="${{ number_format($outstandingAmount, 2) }}"
                                        data-rate="{{ $outstandingRate }}%"
                                        data-color="#D9A05B"></circle>
                            @endif

                            @if ($hasCollectedSlice)
                                <circle class="monthly-donut-slice"
                                        cx="78"
                                        cy="78"
                                        r="{{ $donutRadius }}"
                                        fill="none"
                                        stroke="#143A28"
                                        stroke-width="16"
                                        stroke-linecap="{{ $hasBothSlices ? 'round' : 'butt' }}"
                                        stroke-dasharray="{{ $collectedDash }} {{ round($donutCircumference, 2) }}"
                                        stroke-dashoffset="0"
                                        transform="rotate(-90 78 78)"
                                        data-segment="collected"
                                        data-label="{{ __('dashboard.collected_short') }}"
                                        data-amount="${{ number_format($collectedAmount, 2) }}"
                                        data-rate="{{ $collectionRate }}%"
                                        data-color="#143A28"></circle>
                            @endif
                        </svg>

                        <div class="monthly-donut-center"
                             id="monthlyDonutCenter"
                             data-default-rate="{{ $collectionRate }}%"
                             data-default-label="{{ __('dashboard.collection_rate') }}">
                            <div id="monthlyDonutCenterRate" class="monthly-donut-rate">{{ $collectionRate }}%</div>
                            <div id="monthlyDonutCenterLabel" class="monthly-donut-sublabel">{{ __('dashboard.collection_rate') }}</div>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <!-- Collected Breakdown Card -->
                        <div class="monthly-legend-card d-flex align-items-center justify-content-between gap-2"
                             data-segment="collected"
                             data-label="{{ __('dashboard.collected_short') }}"
                             data-amount="${{ number_format($collectedAmount, 2) }}"
                             data-rate="{{ $collectionRate }}%"
                             data-color="#143A28">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="monthly-legend-dot" style="background: #143A28;" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <div class="small text-secondary fw-semibold text-truncate" style="font-size: 12px;">
                                        {{ __('dashboard.collected_short') }}
                                    </div>
                                    <div class="monthly-legend-value">${{ number_format($collectedAmount, 2) }}</div>
                                </div>
                            </div>
                            <span class="monthly-rate-pill monthly-rate-pill-collected">{{ $collectionRate }}%</span>
                        </div>

                        <!-- Outstanding Breakdown Card -->
                        <div class="monthly-legend-card d-flex align-items-center justify-content-between gap-2"
                             data-segment="outstanding"
                             data-label="{{ __('dashboard.outstanding_short') }}"
                             data-amount="${{ number_format($outstandingAmount, 2) }}"
                             data-rate="{{ $outstandingRate }}%"
                             data-color="#D9A05B">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="monthly-legend-dot" style="background: #D9A05B;" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <div class="small text-secondary fw-semibold text-truncate" style="font-size: 12px;">
                                        {{ __('dashboard.outstanding_short') }}
                                    </div>
                                    <div class="monthly-legend-value">${{ number_format($outstandingAmount, 2) }}</div>
                                </div>
                            </div>
                            <span class="monthly-rate-pill {{ $outstandingAmount > 0.004 ? 'monthly-rate-pill-outstanding' : 'monthly-rate-pill-neutral' }}">
                                {{ $outstandingRate }}%
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 3. Bottom Metric Strip -->
                <div class="monthly-metric-strip">
                    <div class="row g-0 align-items-center">
                        <div class="col-sm-4 monthly-metric-col">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="monthly-metric-icon" aria-hidden="true">
                                    <i class="fa-solid fa-bag-shopping"></i>
                                </span>
                                <span class="small text-secondary fw-semibold">{{ __('dashboard.sales_short') }}</span>
                            </div>
                            <span class="visually-hidden">{{ __('dashboard.sales_this_month') }}</span>
                            <div class="monthly-metric-number">{{ number_format($monthlySalesCount) }}</div>
                        </div>

                        <div class="col-sm-4 monthly-metric-col">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="monthly-metric-icon" aria-hidden="true">
                                    <i class="fa-solid fa-dollar-sign"></i>
                                </span>
                                <span class="small text-secondary fw-semibold">{{ __('dashboard.value_short') }}</span>
                            </div>
                            <span class="visually-hidden">{{ __('dashboard.sales_value_this_month') }}</span>
                            <div class="monthly-metric-number">${{ number_format($monthlyValue, 2) }}</div>
                        </div>

                        <div class="col-sm-4 monthly-metric-col">
                            <div class="d-flex align-items-center gap-2 mb-1" title="{{ __('dashboard.payments_collected_this_month') }}">
                                <span class="monthly-metric-icon" aria-hidden="true">
                                    <i class="fa-regular fa-circle-check"></i>
                                </span>
                                <span class="small text-secondary fw-semibold">{{ __('dashboard.collected_short') }}</span>
                            </div>
                            <span class="visually-hidden">{{ __('dashboard.payments_collected_this_month') }}</span>
                            <div class="monthly-metric-number">${{ number_format($collectedAmount, 2) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if ($lowStockCount > 0)
            <section class="low-stock-banner d-flex align-items-center justify-content-between flex-wrap gap-3" role="alert">
                <div class="d-flex align-items-start gap-2" style="max-width: 260px;">
                    <i class="fa-solid fa-triangle-exclamation mt-1" style="color: #d47b16; font-size: 18px;" aria-hidden="true"></i>
                    <div>
                        <div class="fw-bold" style="font-size: 13.5px;">{{ __('dashboard.low_stock_products_count', ['count' => number_format($lowStockCount)]) }}</div>
                        <div class="small text-secondary lh-sm mt-1">
                            @foreach ($lowStockProducts as $product)
                                <span>
                                    {{ $product->name }}
                                    ({{ $product->stock === 0 ? __('dashboard.out_of_stock') : __('dashboard.left_units', ['count' => $product->stock]) }})@if (! $loop->last), @endif
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <div class="d-none d-sm-flex align-items-center gap-1">
                        @foreach ($lowStockProducts->take(3) as $thumbProduct)
                            @include('showroom.partials.product-image', ['product' => $thumbProduct, 'width' => 38, 'height' => 38, 'class' => 'rounded-2 bg-white'])
                        @endforeach
                    </div>
                    <a href="{{ route('showroom.inventory') }}" class="btn btn-sm btn-history-outline py-1 px-3 text-nowrap">
                        {{ __('dashboard.order_more') }}
                    </a>
                </div>
            </section>
        @else
            <section class="low-stock-banner d-flex align-items-center justify-content-between gap-2" style="background: #eaf5ee; border-color: #cbe5d4;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-circle-check text-success" aria-hidden="true"></i>
                    <span class="small fw-semibold text-dark">{{ __('dashboard.all_items_well_stocked') }}</span>
                </div>
                <a href="{{ route('showroom.inventory') }}" class="btn btn-sm btn-outline-success py-1 px-3 text-nowrap">{{ __('dashboard.nav_inventory') }}</a>
            </section>
        @endif
    </div>

    <div class="col-xl-7">
        @include('showroom.partials.sales-trend-chart', ['salesTrend' => $salesTrend])
    </div>
</div>

<!-- Row 3: Full-Width Horizontal Cards (Recent Sales, Payments to Process, Products Search & Catalog) -->
<div class="row g-3">
    <!-- Card 1: My Recent Sales -->
    <div class="col-12">
        <section class="card border-0">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 mb-0 fw-bold" style="font-size: 16px;">{{ __('dashboard.my_recent_sales') }}</h2>
                    <a href="{{ route('sales.index') }}" class="small fw-semibold text-decoration-none" style="color: #244b3a;">{{ __('dashboard.view_all') }}</a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('dashboard.invoice') }}</th>
                                <th>{{ __('dashboard.date') }}</th>
                                <th>{{ __('dashboard.customer') }}</th>
                                <th class="text-end">{{ __('dashboard.total') }}</th>
                                <th class="text-end">{{ __('dashboard.paid') }}</th>
                                <th class="text-end">{{ __('dashboard.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentSales as $order)
                                @php
                                    $statusClass = match ($order->status) {
                                        'paid' => 'pill-completed',
                                        'partial' => 'pill-pending',
                                        default => 'pill-unpaid',
                                    };
                                    $statusText = match ($order->status) {
                                        'paid' => __('dashboard.status_completed'),
                                        'partial' => __('dashboard.status_pending'),
                                        'unpaid' => __('dashboard.status_unpaid'),
                                        default => ucfirst($order->status),
                                    };
                                    $custInitial = mb_strtoupper(mb_substr(trim((string) $order->customer_name), 0, 1)) ?: 'C';
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('sales.show', $order) }}" class="fw-semibold text-dark text-decoration-none">
                                            #{{ $order->id }}
                                        </a>
                                    </td>
                                    <td class="text-muted small text-nowrap">{{ $order->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="customer-mini-avatar" aria-hidden="true">{{ $custInitial }}</span>
                                            <span class="text-truncate" style="max-width: 260px;">{{ $order->customer_name }}</span>
                                        </div>
                                    </td>
                                    <td class="text-end fw-semibold text-nowrap">${{ number_format((float) $order->netTotal(), 2) }}</td>
                                    <td class="text-end text-muted text-nowrap">${{ number_format((float) ($order->amount_paid ?? 0), 2) }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('sales.show', $order) }}" class="text-decoration-none">
                                            <span class="{{ $statusClass }}">{{ $statusText }}</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state py-3">
                                            <span class="empty-state-icon" aria-hidden="true"><i class="fa-solid fa-receipt"></i></span>
                                            <div class="text-muted small">{{ __('dashboard.no_sales_yet') }}</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <!-- Card 2: Payments to Process -->
    <div class="col-12">
        <section class="card border-0">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 mb-0 fw-bold" style="font-size: 16px;">{{ __('dashboard.payments_to_process') }}</h2>
                    @if ($pendingPaymentsCount > 0)
                        <span class="badge rounded-pill bg-warning text-dark">{{ number_format($pendingPaymentsCount) }}</span>
                    @endif
                </div>

                @if ($pendingPayments->isNotEmpty())
                    <div class="row g-3">
                        @foreach ($pendingPayments as $order)
                            <div class="col-md-6 col-xl-4">
                                <div class="d-flex align-items-center justify-content-between gap-2 p-3 rounded-3 border bg-white h-100" style="border-color: #ece6da !important;">
                                    <div class="d-flex align-items-start gap-2 min-w-0">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded mt-1"
                                              style="width: 18px; height: 18px; flex: 0 0 18px; background: {{ $loop->first ? '#1e4433' : '#fff' }}; border: 1.5px solid #1e4433; color: #fff; font-size: 10px;"
                                              aria-hidden="true">
                                            @if ($loop->first)
                                                <i class="fa-solid fa-check"></i>
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-truncate" style="font-size: 13.5px;">{{ $order->customer_name }}</div>
                                            <a href="{{ route('sales.show', $order) }}" class="small text-decoration-none" style="color: #1e4433; font-size: 12px;">
                                                INV-{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }} · {{ __('dashboard.process_payment') }}
                                            </a>
                                        </div>
                                    </div>
                                    <strong class="text-nowrap" style="font-size: 14px;">${{ number_format((float) $order->balanceDue(), 2) }}</strong>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="d-flex align-items-center justify-content-center gap-2 py-2">
                        <span class="empty-state-icon mb-0" style="width: 34px; height: 34px; font-size: 14px;" aria-hidden="true">
                            <i class="fa-solid fa-circle-check text-success"></i>
                        </span>
                        <div class="text-muted small">{{ __('dashboard.no_payments_due') }}</div>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <!-- Card 3: Products Search & Catalog -->
    <div class="col-12">
        <section class="card border-0" id="products">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 mb-0 fw-bold" style="font-size: 16px;">{{ __('dashboard.products_search_catalog') }}</h2>
                    <span class="small text-muted">{{ __('dashboard.items_count', ['count' => number_format($products->total())]) }}</span>
                </div>

                @include('showroom.partials.product-filters')

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('dashboard.col_image') }}</th>
                                <th>{{ __('dashboard.col_barcode') }}</th>
                                <th>{{ __('dashboard.col_category') }}</th>
                                <th>{{ __('dashboard.col_price') }}</th>
                                <th class="text-center">{{ __('dashboard.col_status') }}</th>
                                <th class="text-end">{{ __('dashboard.col_action') }}</th>
                            </tr>
                        </thead>
                        <tbody id="cashierProductTableBody">
                            @forelse ($products as $product)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <a href="{{ route('showroom.show', $product->id) }}" class="text-decoration-none flex-shrink-0">
                                                @include('showroom.partials.product-image', ['product' => $product, 'width' => 44, 'height' => 44, 'class' => 'rounded-2'])
                                            </a>
                                            <a href="{{ route('showroom.show', $product->id) }}"
                                               class="fw-semibold text-dark text-decoration-none"
                                               style="font-size: 13px; line-height: 1.25;">
                                                {{ $product->name }}
                                            </a>
                                        </div>
                                    </td>
                                    <td class="text-secondary font-monospace" style="font-size: 12px;">
                                        @if ($hasBarcodeColumn && filled($product->barcode))
                                            #{{ $product->barcode }}
                                        @else
                                            {{ $product->displaySku() }}
                                        @endif
                                    </td>
                                    <td style="font-size: 12.5px;">{{ $product->category?->name ?? __('dashboard.uncategorized') }}</td>
                                    <td>
                                        @if (($hasDiscountColumn ?? false) && $product->hasDiscount())
                                            <div class="fw-bold text-success" style="font-size: 13px;">${{ $product->effectivePrice() }}</div>
                                            <del class="text-muted" style="font-size: 11px;">${{ number_format((float) $product->price, 2) }}</del>
                                        @else
                                            <span class="fw-semibold" style="font-size: 13px;">${{ number_format((float) $product->price, 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @php($badgeBg = $product->stockStatusBadgeClass($hasReorderLevel))
                                        <div class="d-inline-flex flex-column align-items-center gap-1">
                                            <span class="badge rounded-pill {{ $badgeBg }}" style="font-size: 10.5px; padding: 2px 8px;">
                                                {{ $product->stock }}
                                            </span>
                                            <span class="badge rounded-pill {{ $badgeBg }}" style="font-size: 10.5px; padding: 3px 8px;">
                                                {{ $product->stockStatusLabel($hasReorderLevel) }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if ($product->stock > 0)
                                            <a href="{{ route('sales.create', ['product_id' => $product->id]) }}"
                                               class="btn btn-sell-outline text-nowrap">
                                                <i class="fa-solid fa-cart-shopping me-1" aria-hidden="true"></i>{{ __('dashboard.sell') }}
                                            </a>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled>{{ __('dashboard.unavailable') }}</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <span class="empty-state-icon" aria-hidden="true"><i class="fa-solid fa-couch"></i></span>
                                            <div class="text-muted small">{{ __('dashboard.no_products_found') }}</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="cashierProductPagination" class="mt-3">{{ $products->links() }}</div>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const summaryCard = document.getElementById('thisMonthSummaryCard');
        if (summaryCard) {
            const tooltip = document.getElementById('monthlyDonutTooltip');
            const centerEl = document.getElementById('monthlyDonutCenter');
            const centerRateEl = document.getElementById('monthlyDonutCenterRate');
            const centerLabelEl = document.getElementById('monthlyDonutCenterLabel');
            const interactiveNodes = summaryCard.querySelectorAll('[data-segment]');

            const activateSegment = (node) => {
                const segment = node.dataset.segment;
                const label = node.dataset.label || '';
                const amount = node.dataset.amount || '$0.00';
                const rate = node.dataset.rate || '0%';
                const color = node.dataset.color || '#143A28';

                interactiveNodes.forEach((item) => {
                    item.classList.toggle('is-active', item.dataset.segment === segment);
                });

                if (tooltip) {
                    tooltip.textContent = `${label}: ${amount} (${rate})`;
                    tooltip.classList.add('is-visible');
                }

                if (centerRateEl && centerLabelEl) {
                    centerRateEl.textContent = rate;
                    centerRateEl.style.color = color;
                    centerLabelEl.textContent = label;
                }
            };

            const resetSegment = () => {
                interactiveNodes.forEach((item) => item.classList.remove('is-active'));
                if (tooltip) {
                    tooltip.classList.remove('is-visible');
                }
                if (centerEl && centerRateEl && centerLabelEl) {
                    centerRateEl.textContent = centerEl.dataset.defaultRate || '0%';
                    centerRateEl.style.color = '#143A28';
                    centerLabelEl.textContent = centerEl.dataset.defaultLabel || '';
                }
            };

            interactiveNodes.forEach((node) => {
                node.addEventListener('mouseenter', () => activateSegment(node));
                node.addEventListener('mouseleave', resetSegment);
                node.addEventListener('focus', () => activateSegment(node));
                node.addEventListener('blur', resetSegment);
            });
        }

        const productFilterForm = document.getElementById('productFilterForm');
        const cashierProductSearch = document.getElementById('productSearchInput');
        if (!productFilterForm || !cashierProductSearch) {
            return;
        }

        let cashierSearchTimeout;
        let activeCashierSearch = null;

        const refreshCashierProducts = () => {
            window.clearTimeout(cashierSearchTimeout);
            if (activeCashierSearch) {
                activeCashierSearch.abort();
            }

            cashierSearchTimeout = window.setTimeout(async () => {
                const controller = new AbortController();
                activeCashierSearch = controller;
                const url = new URL(productFilterForm.action);
                new FormData(productFilterForm).forEach((value, name) => {
                    if (typeof value === 'string' && value.trim() !== '') {
                        url.searchParams.set(name, value.trim());
                    }
                });

                try {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: controller.signal,
                    });
                    if (!response.ok) {
                        throw new Error(`Product search failed with status ${response.status}`);
                    }

                    const parsedDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const results = parsedDocument.getElementById('cashierProductTableBody');
                    const pagination = parsedDocument.getElementById('cashierProductPagination');

                    if (!results || !pagination) {
                        return;
                    }

                    document.getElementById('cashierProductTableBody').innerHTML = results.innerHTML;
                    document.getElementById('cashierProductPagination').innerHTML = pagination.innerHTML;
                    window.history.replaceState(null, '', url);
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        console.error(error);
                    }
                }
            }, 250);
        };

        cashierProductSearch.addEventListener('input', refreshCashierProducts);
        productFilterForm.querySelectorAll('select').forEach((select) => {
            select.addEventListener('change', refreshCashierProducts);
        });
    })();
</script>
@endpush

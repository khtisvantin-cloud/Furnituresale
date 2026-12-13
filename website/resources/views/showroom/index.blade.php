@extends('layouts.admin')

@section('page-title', __('dashboard.title_showroom_dashboard'))

@push('styles')
<style>
    .inv-overview-card {
        background: #ffffff !important;
        border: 1px solid #EAE6DF !important;
        border-radius: 16px !important;
        box-shadow: 0 4px 20px rgb(20 58 40 / 5%) !important;
    }

    .inv-overview-date-pill {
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

    .inv-donut-layout {
        display: grid;
        grid-template-columns: 152px minmax(0, 1fr);
        align-items: center;
        gap: 18px;
    }

    .inv-donut-wrap {
        position: relative;
        width: 148px;
        height: 148px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .inv-donut-svg {
        width: 148px;
        height: 148px;
        overflow: visible;
    }

    .inv-donut-slice {
        cursor: pointer;
        transition: stroke-width .18s ease, filter .18s ease, opacity .18s ease;
    }

    .inv-donut-slice:hover,
    .inv-donut-slice.is-active {
        stroke-width: 18.5;
        filter: drop-shadow(0 3px 6px rgb(20 58 40 / 18%));
    }

    .inv-donut-center {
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

    .inv-donut-rate {
        font-size: 24px;
        font-weight: 800;
        line-height: 1.05;
        letter-spacing: -.02em;
        color: #143A28;
        font-variant-numeric: tabular-nums;
    }

    .inv-donut-sublabel {
        font-size: 10.5px;
        font-weight: 600;
        color: #6B675E;
        margin-top: 3px;
        line-height: 1.2;
        max-width: 88px;
    }

    .inv-donut-tooltip {
        position: absolute;
        top: -8px;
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

    .inv-donut-tooltip.is-visible {
        opacity: 1;
        visibility: visible;
        transform: translate(-50%, -106%);
    }

    .inv-legend-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        border-radius: 11px;
        border: 1px solid #ECE8E0;
        background: #ffffff;
        padding: 8px 11px;
        text-decoration: none;
        color: inherit;
        transition: border-color .16s ease, box-shadow .16s ease, transform .16s ease;
    }

    .inv-legend-card:hover,
    .inv-legend-card.is-active {
        border-color: #D9A05B;
        box-shadow: 0 4px 12px rgb(20 58 40 / 6%);
        transform: translateY(-1px);
        color: inherit;
    }

    .inv-legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 999px;
        flex-shrink: 0;
    }

    .inv-legend-count {
        font-size: 13.5px;
        font-weight: 700;
        color: #17221b;
        font-variant-numeric: tabular-nums;
    }

    .inv-rate-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .inv-cat-bar-track {
        display: flex;
        width: 100%;
        height: 8px;
        border-radius: 999px;
        background: #EFECE4;
        overflow: hidden;
        gap: 2px;
    }

    .inv-cat-bar-seg {
        height: 100%;
        border-radius: 999px;
        transition: opacity .15s ease;
    }

    .inv-metric-strip {
        background: #F6F3EC;
        border: 1px solid #ECE6DA;
        border-radius: 12px;
        padding: 13px 15px;
    }

    .inv-metric-col {
        padding: 0 10px;
    }

    .inv-metric-col:first-child {
        padding-left: 2px;
    }

    .inv-metric-col:last-child {
        padding-right: 2px;
    }

    .inv-metric-col + .inv-metric-col {
        border-left: 1px solid #E4DDD0;
    }

    .inv-metric-icon {
        width: 23px;
        height: 23px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        background: #ffffff;
        color: #143A28;
        border: 1px solid #E8E1D3;
        flex-shrink: 0;
    }

    .inv-metric-number {
        font-size: 19px;
        font-weight: 800;
        color: #17221b;
        letter-spacing: -.02em;
        font-variant-numeric: tabular-nums;
        line-height: 1.2;
    }

    @media (max-width: 575.98px) {
        .inv-donut-layout {
            grid-template-columns: 1fr;
        }
        .inv-metric-col {
            padding: 7px 0;
        }
        .inv-metric-col + .inv-metric-col {
            border-left: 0;
            border-top: 1px solid #E4DDD0;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <!-- Greeting & Quick Action Toolbar -->
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1" style="font-size: 26px; letter-spacing: -.02em;">{{ __('dashboard.welcome_user', ['name' => auth()->user()->name]) }}</h2>
            <p class="text-secondary mb-0" style="font-size: 14px;">{{ __('dashboard.admin_subtitle') }}</p>
        </div>

        <div class="text-end">
            <div class="mb-2">
                <span class="scanner-status">
                    <span>{{ __('dashboard.scanner_connected') }}</span>
                    <span class="scanner-dot" aria-hidden="true"></span>
                </span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
                @if (auth()->user()->hasRole('admin'))
                    <a href="{{ route('showroom.create') }}" class="btn btn-shift-dark text-decoration-none">
                        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> {{ __('dashboard.add_product') }}
                    </a>
                @endif
                <a href="{{ route('reports.sales') }}" class="btn btn-history-outline text-decoration-none">
                    <i class="fa-solid fa-chart-line me-1" aria-hidden="true"></i> {{ __('dashboard.nav_sales_report') }}
                </a>
                <a href="{{ route('sales.create') }}" class="btn btn-new-sale-amber text-decoration-none">
                    <i class="fa-solid fa-cart-shopping me-1" aria-hidden="true"></i> {{ __('dashboard.new_sale') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Row 1: 4 Circular KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card d-flex align-items-center gap-3">
                <span class="stat-circle stat-circle-purple" aria-hidden="true">
                    <i class="fa-solid fa-couch"></i>
                </span>
                <div>
                    <div class="stat-label">{{ __('dashboard.total_products') }}</div>
                    <div class="stat-number">{{ $totalProducts }}</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="stat-card d-flex align-items-center gap-3">
                <span class="stat-circle stat-circle-forest" aria-hidden="true">
                    <i class="fa-solid fa-layer-group"></i>
                </span>
                <div>
                    <div class="stat-label">{{ __('dashboard.categories') }}</div>
                    <div class="stat-number">{{ $totalCategories }}</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="stat-card-white d-flex align-items-center gap-3">
                <span class="stat-circle stat-circle-green" aria-hidden="true">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </span>
                <div>
                    <div class="stat-label">{{ __('dashboard.units_in_stock') }}</div>
                    <div class="stat-number">{{ number_format($inventoryUnits) }}</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="stat-card-white d-flex align-items-center gap-3">
                <span class="stat-circle stat-circle-amber" aria-hidden="true">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
                <div>
                    <div class="stat-label">{{ __('dashboard.low_stock_products_label', ['mode' => $hasReorderLevel ? __('dashboard.custom_alert_levels') : __('dashboard.five_or_fewer')]) }}</div>
                    <div class="stat-number">{{ $lowStockCount }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 2: Inventory Overview + Low Stock Alert (Left) & Sales Trend Chart (Right) -->
    @php
        $inStockCnt = (int) ($stockBreakdown['in_stock'] ?? max(0, (int) $totalProducts - (int) $lowStockCount));
        $lowStockOnlyCnt = (int) ($stockBreakdown['low_stock'] ?? (int) $lowStockCount);
        $outOfStockCnt = (int) ($stockBreakdown['out_of_stock'] ?? 0);
        $totalCatalogCnt = max(0, $inStockCnt + $lowStockOnlyCnt + $outOfStockCnt);

        $inStockPct = $totalCatalogCnt > 0 ? (int) round(($inStockCnt / $totalCatalogCnt) * 100) : 0;
        $lowStockPct = $totalCatalogCnt > 0 ? (int) round(($lowStockOnlyCnt / $totalCatalogCnt) * 100) : 0;
        $outOfStockPct = $totalCatalogCnt > 0 ? max(0, 100 - $inStockPct - $lowStockPct) : 0;

        $invRadius = 56;
        $invCircumference = 2 * M_PI * $invRadius;
        $rawSegments = [
            [
                'key' => 'in_stock',
                'label' => __('dashboard.in_stock'),
                'count' => $inStockCnt,
                'pct' => $inStockPct,
                'color' => '#1E4433',
                'pill_bg' => '#ECFDF5',
                'pill_fg' => '#065F46',
                'pill_border' => '#C6F0DC',
                'url' => route('showroom.inventory', ['stock_status' => 'in_stock']),
            ],
            [
                'key' => 'low_stock',
                'label' => __('dashboard.low_stock'),
                'count' => $lowStockOnlyCnt,
                'pct' => $lowStockPct,
                'color' => '#D9A05B',
                'pill_bg' => '#FDF4E7',
                'pill_fg' => '#9A5B13',
                'pill_border' => '#F3DEC0',
                'url' => route('showroom.inventory', ['stock_status' => 'low_stock']),
            ],
            [
                'key' => 'out_of_stock',
                'label' => __('dashboard.out_of_stock'),
                'count' => $outOfStockCnt,
                'pct' => $outOfStockPct,
                'color' => '#D9483B',
                'pill_bg' => '#FEF2F2',
                'pill_fg' => '#B42318',
                'pill_border' => '#F7C5C0',
                'url' => route('showroom.inventory', ['stock_status' => 'out_of_stock']),
            ],
        ];

        $nonZeroSegments = array_values(array_filter($rawSegments, static fn (array $s): bool => $s['count'] > 0));
        $segCount = count($nonZeroSegments);
        $gapPerSeg = $segCount > 1 ? 7.0 : 0.0;
        $usableCirc = max(0.0, $invCircumference - ($gapPerSeg * $segCount));
        $runningArcOffset = 0.0;
        $invDonutArcs = [];

        foreach ($nonZeroSegments as $seg) {
            $share = $totalCatalogCnt > 0 ? ($seg['count'] / $totalCatalogCnt) : 0.0;
            $dash = $segCount === 1 ? round($invCircumference, 2) : max(6.0, round($usableCirc * $share, 2));
            $invDonutArcs[] = array_merge($seg, [
                'dash' => $dash,
                'offset' => -round($runningArcOffset, 2),
            ]);
            $runningArcOffset += $dash + $gapPerSeg;
        }

        $catPalette = ['#1E4433', '#D9A05B', '#2D6A4F', '#B57B38', '#64746B'];
        $topCategories = collect($categoryStockBreakdown ?? [])
            ->filter(static fn ($c): bool => (int) ($c->products_sum_stock ?? 0) > 0)
            ->values();
        $topCatUnitsSum = max(1, (int) $topCategories->sum(static fn ($c): int => (int) ($c->products_sum_stock ?? 0)));
    @endphp
    <div class="row g-3 mb-4 align-items-stretch">
        <div class="col-xl-5 d-flex flex-column gap-3">
            <section class="card inv-overview-card border-0 flex-grow-1" id="inventoryOverviewCard">
                <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                    <!-- 1. Header -->
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h2 class="h6 mb-0 fw-bold" style="font-size: 16px; color: #17221b;">{{ __('dashboard.inventory_overview') }}</h2>
                        <span class="inv-overview-date-pill">
                            <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                            <span>{{ now()->locale(app()->getLocale())->translatedFormat('F Y') }}</span>
                        </span>
                    </div>

                    <!-- 2. Interactive Donut Chart & Status Legend -->
                    <div class="inv-donut-layout my-auto">
                        <div class="inv-donut-wrap">
                            <div id="invOverviewTooltip" class="inv-donut-tooltip" role="status" aria-live="polite"></div>

                            <svg class="inv-donut-svg"
                                 viewBox="0 0 152 152"
                                 role="img"
                                 aria-label="{{ __('dashboard.inventory_overview') }} — {{ $inStockPct }}% {{ __('dashboard.stock_health_rate') }}">
                                <circle cx="76"
                                        cy="76"
                                        r="{{ $invRadius }}"
                                        fill="none"
                                        stroke="#ECE7DC"
                                        stroke-width="15"></circle>

                                @foreach ($invDonutArcs as $arc)
                                    <circle class="inv-donut-slice"
                                            cx="76"
                                            cy="76"
                                            r="{{ $invRadius }}"
                                            fill="none"
                                            stroke="{{ $arc['color'] }}"
                                            stroke-width="15"
                                            stroke-linecap="{{ $segCount > 1 ? 'round' : 'butt' }}"
                                            stroke-dasharray="{{ $arc['dash'] }} {{ round($invCircumference, 2) }}"
                                            stroke-dashoffset="{{ $arc['offset'] }}"
                                            transform="rotate(-90 76 76)"
                                            data-segment="{{ $arc['key'] }}"
                                            data-label="{{ $arc['label'] }}"
                                            data-count="{{ __('dashboard.items_count', ['count' => number_format($arc['count'])]) }}"
                                            data-rate="{{ $arc['pct'] }}%"
                                            data-color="{{ $arc['color'] }}"></circle>
                                @endforeach
                            </svg>

                            <div class="inv-donut-center"
                                 id="invOverviewCenter"
                                 data-default-rate="{{ $inStockPct }}%"
                                 data-default-label="{{ __('dashboard.stock_health_rate') }}">
                                <div id="invOverviewCenterRate" class="inv-donut-rate">{{ $inStockPct }}%</div>
                                <div id="invOverviewCenterLabel" class="inv-donut-sublabel">{{ __('dashboard.stock_health_rate') }}</div>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2">
                            @foreach ($rawSegments as $seg)
                                <a href="{{ $seg['url'] }}"
                                   class="inv-legend-card"
                                   data-segment="{{ $seg['key'] }}"
                                   data-label="{{ $seg['label'] }}"
                                   data-count="{{ __('dashboard.items_count', ['count' => number_format($seg['count'])]) }}"
                                   data-rate="{{ $seg['pct'] }}%"
                                   data-color="{{ $seg['color'] }}">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="inv-legend-dot" style="background: {{ $seg['color'] }};" aria-hidden="true"></span>
                                        <span class="small text-secondary fw-semibold text-truncate" style="font-size: 12px;">{{ $seg['label'] }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <span class="inv-legend-count">{{ number_format($seg['count']) }}</span>
                                        <span class="inv-rate-pill"
                                              style="background: {{ $seg['pill_bg'] }}; color: {{ $seg['pill_fg'] }}; border: 1px solid {{ $seg['pill_border'] }};">
                                            {{ $seg['pct'] }}%
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- 3. Category Stock Distribution Mini-Bar -->
                    @if ($topCategories->isNotEmpty())
                        <div class="pt-1">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small text-secondary fw-semibold" style="font-size: 11.5px;">{{ __('dashboard.stock_by_category') }}</span>
                                <a href="{{ route('reports.index') }}" class="small text-decoration-none fw-semibold" style="font-size: 11.5px; color: #1E4433;">
                                    {{ __('dashboard.view_all') }} →
                                </a>
                            </div>
                            <div class="inv-cat-bar-track" aria-hidden="true">
                                @foreach ($topCategories as $cIdx => $catItem)
                                    @php
                                        $catUnits = max(0, (int) ($catItem->products_sum_stock ?? 0));
                                        $catWidthPct = max(4.0, round(($catUnits / $topCatUnitsSum) * 100, 1));
                                        $catColor = $catPalette[$cIdx % count($catPalette)];
                                    @endphp
                                    <div class="inv-cat-bar-seg"
                                         style="width: {{ $catWidthPct }}%; background: {{ $catColor }};"
                                         title="{{ $catItem->name }}: {{ number_format($catUnits) }}"></div>
                                @endforeach
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                @foreach ($topCategories->take(4) as $cIdx => $catItem)
                                    @php
                                        $catColor = $catPalette[$cIdx % count($catPalette)];
                                    @endphp
                                    <span class="d-inline-flex align-items-center gap-1 text-secondary" style="font-size: 11px;">
                                        <span style="width: 7px; height: 7px; border-radius: 99px; background: {{ $catColor }}; display: inline-block;"></span>
                                        <span class="fw-medium">{{ $catItem->name }}</span>
                                        <strong class="text-dark">{{ number_format((int) ($catItem->products_sum_stock ?? 0)) }}</strong>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- 4. Bottom Metric Strip -->
                    <div class="inv-metric-strip">
                        <div class="row g-0 align-items-center">
                            <div class="col-sm-4 inv-metric-col">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="inv-metric-icon" aria-hidden="true">
                                        <i class="fa-solid fa-couch"></i>
                                    </span>
                                    <span class="small text-secondary fw-semibold">{{ __('dashboard.products_short') }}</span>
                                </div>
                                <div class="inv-metric-number">{{ number_format($totalProducts) }}</div>
                            </div>
                            <div class="col-sm-4 inv-metric-col">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="inv-metric-icon" aria-hidden="true">
                                        <i class="fa-solid fa-boxes-stacked"></i>
                                    </span>
                                    <span class="small text-secondary fw-semibold">{{ __('dashboard.units_short') }}</span>
                                </div>
                                <div class="inv-metric-number">{{ number_format($inventoryUnits) }}</div>
                            </div>
                            <div class="col-sm-4 inv-metric-col">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="inv-metric-icon" aria-hidden="true" style="color: {{ $lowStockCount > 0 ? '#C26D0E' : '#143A28' }};">
                                        <i class="fa-solid fa-triangle-exclamation"></i>
                                    </span>
                                    <span class="small text-secondary fw-semibold">{{ __('dashboard.low_stock_short') }}</span>
                                </div>
                                <div class="inv-metric-number">{{ number_format($lowStockCount) }}</div>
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
                            <div class="fw-bold" style="font-size: 13.5px;">{{ __('dashboard.low_stock_alert') }}</div>
                            <div class="small text-secondary lh-sm mt-1">
                                {{ __('dashboard.low_stock_threshold_notice', ['count' => $lowStockCount]) }}
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <div class="d-none d-sm-flex align-items-center gap-1">
                            @foreach (($lowStockProducts ?? collect())->take(3) as $thumbProduct)
                                @include('showroom.partials.product-image', ['product' => $thumbProduct, 'width' => 38, 'height' => 38, 'class' => 'rounded-2 bg-white'])
                            @endforeach
                        </div>
                        <a href="{{ route('showroom.inventory') }}" class="btn btn-sm btn-history-outline py-1 px-3 text-nowrap">
                            {{ __('dashboard.review_inventory') }}
                        </a>
                    </div>
                </section>
            @endif
        </div>

        <div class="col-xl-7">
            @include('showroom.partials.sales-trend-chart', ['salesTrend' => $salesTrend ?? []])
        </div>
    </div>

    <!-- Products Search & Catalog -->
    <section class="card border-0" id="products">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-0 fw-bold">{{ __('dashboard.products_search_catalog') }}</h2>
                    <span class="small text-muted">{{ __('dashboard.admin_catalog_subtitle') }}</span>
                </div>
                <span class="badge rounded-pill bg-light text-secondary border px-3 py-2">
                    {{ __('dashboard.items_count', ['count' => number_format($products->total())]) }}
                </span>
            </div>

            @include('showroom.partials.product-filters')

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('dashboard.col_image') }}</th>
                            <th>{{ __('dashboard.col_product_details') }}</th>
                            <th>{{ __('dashboard.col_sku_barcode') }}</th>
                            <th>{{ __('dashboard.col_category') }}</th>
                            <th>{{ __('dashboard.col_price_discount') }}</th>
                            <th>{{ __('dashboard.col_alert_at') }}</th>
                            <th class="text-center">{{ __('dashboard.col_status') }}</th>
                            <th class="text-end">{{ __('dashboard.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody id="productTableBody">
                        @forelse ($products as $product)
                            <tr>
                                <td>
                                    <a href="{{ route('showroom.show', $product->id) }}" class="text-decoration-none">
                                        @include('showroom.partials.product-image', ['product' => $product, 'width' => 48, 'height' => 48, 'class' => 'rounded-2'])
                                    </a>
                                </td>
                                <td style="max-width: 260px;">
                                    <a href="{{ route('showroom.show', $product->id) }}" class="fw-semibold text-dark text-decoration-none d-block">
                                        {{ $product->name }}
                                    </a>
                                    @if (filled($product->description))
                                        <div class="small text-muted text-truncate" title="{{ $product->description }}">
                                            {{ $product->description }}
                                        </div>
                                    @else
                                        <a href="{{ route('showroom.show', $product->id) }}" class="small text-muted text-decoration-none">
                                            {{ __('dashboard.view_details') }}
                                        </a>
                                    @endif
                                </td>
                                <td>
                                    <div class="small font-monospace fw-semibold text-dark">{{ $product->displaySku() }}</div>
                                    @if ($hasBarcodeColumn)
                                        <div class="small text-muted font-monospace">
                                            {{ filled($product->barcode) ? '#'.$product->barcode : '—' }}
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $product->category?->name ?? __('dashboard.uncategorized') }}</td>
                                <td>
                                    @if (($hasDiscountColumn ?? false) && $product->hasDiscount())
                                        <div class="fw-bold text-success">${{ $product->effectivePrice() }}</div>
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <del class="small text-muted">${{ number_format((float) $product->price, 2) }}</del>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                -{{ $product->formattedDiscountPercent() }}%
                                            </span>
                                        </div>
                                    @else
                                        <span class="fw-semibold">${{ number_format((float) $product->price, 2) }}</span>
                                    @endif
                                </td>
                                <td>{{ $product->reorderThreshold($hasReorderLevel) }}</td>
                                <td class="text-center">
                                    @php
                                        $badgeBg = $product->stockStatusBadgeClass($hasReorderLevel);
                                    @endphp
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
                                           class="btn btn-sell-outline"
                                           title="{{ __('dashboard.sell') }} {{ $product->name }}">
                                            <i class="fa-solid fa-cart-shopping me-1" aria-hidden="true"></i>{{ __('dashboard.sell') }}
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled>{{ __('dashboard.unavailable') }}</button>
                                    @endif

                                    <a href="{{ route('showroom.show', $product->id) }}"
                                       class="btn btn-sm btn-outline-secondary"
                                       title="{{ __('dashboard.details') }}"
                                       aria-label="{{ __('dashboard.details') }} {{ $product->name }}">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                    </a>

                                    @if (auth()->user()->hasRole('admin'))
                                        <a href="{{ route('showroom.edit', $product->id) }}"
                                           class="btn btn-sm btn-outline-primary"
                                           aria-label="Edit {{ $product->name }}">
                                            <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                        </a>
                                        <form action="{{ route('showroom.destroy', $product->id) }}"
                                              method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('{{ __('dashboard.confirm_delete_product') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger"
                                                    aria-label="Delete {{ $product->name }}">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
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
            <div id="productPagination" class="mt-3">{{ $products->links() }}</div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const productFilterForm = document.getElementById('productFilterForm');
        const searchInput = document.getElementById('productSearchInput');
        if (!productFilterForm || !searchInput) {
            return;
        }

        let searchTimeout;
        let activeProductSearch = null;

        const refreshProducts = () => {
            window.clearTimeout(searchTimeout);
            if (activeProductSearch) {
                activeProductSearch.abort();
            }

            searchTimeout = window.setTimeout(async () => {
                const controller = new AbortController();
                activeProductSearch = controller;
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
                        throw new Error(`Search failed with status ${response.status}`);
                    }

                    const parsedDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const results = parsedDocument.getElementById('productTableBody');
                    const pagination = parsedDocument.getElementById('productPagination');
                    if (!results || !pagination) {
                        return;
                    }

                    document.getElementById('productTableBody').innerHTML = results.innerHTML;
                    document.getElementById('productPagination').innerHTML = pagination.innerHTML;
                    window.history.replaceState(null, '', url);
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        console.error(error);
                    }
                }
            }, 250);
        };

        searchInput.addEventListener('input', refreshProducts);
        productFilterForm.querySelectorAll('select').forEach((select) => {
            select.addEventListener('change', refreshProducts);
        });
    })();

    (() => {
        const card = document.getElementById('inventoryOverviewCard');
        if (!card) return;

        const slices = Array.from(card.querySelectorAll('.inv-donut-slice'));
        const legends = Array.from(card.querySelectorAll('.inv-legend-card'));
        const center = document.getElementById('invOverviewCenter');
        const centerRate = document.getElementById('invOverviewCenterRate');
        const centerLabel = document.getElementById('invOverviewCenterLabel');
        const tooltip = document.getElementById('invOverviewTooltip');

        const activateSegment = (el) => {
            const seg = el.dataset.segment || '';
            slices.forEach((s) => s.classList.toggle('is-active', s.dataset.segment === seg));
            legends.forEach((l) => l.classList.toggle('is-active', l.dataset.segment === seg));

            if (centerRate && el.dataset.rate) {
                centerRate.textContent = el.dataset.rate;
                centerRate.style.color = el.dataset.color || '#143A28';
            }
            if (centerLabel && el.dataset.label) {
                centerLabel.textContent = el.dataset.label;
            }
            if (tooltip) {
                tooltip.textContent = `${el.dataset.label || ''}: ${el.dataset.count || ''} (${el.dataset.rate || ''})`;
                tooltip.classList.add('is-visible');
            }
        };

        const resetSegment = () => {
            slices.forEach((s) => s.classList.remove('is-active'));
            legends.forEach((l) => l.classList.remove('is-active'));
            if (center && centerRate && centerLabel) {
                centerRate.textContent = center.dataset.defaultRate || '0%';
                centerRate.style.color = '#143A28';
                centerLabel.textContent = center.dataset.defaultLabel || '';
            }
            tooltip?.classList.remove('is-visible');
        };

        [...slices, ...legends].forEach((el) => {
            el.addEventListener('mouseenter', () => activateSegment(el));
            el.addEventListener('mouseleave', resetSegment);
            el.addEventListener('focus', () => activateSegment(el));
            el.addEventListener('blur', resetSegment);
        });
    })();
</script>
@endpush

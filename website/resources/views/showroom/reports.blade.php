@extends('layouts.admin')

@section('page-title', __('dashboard.title_reports'))

@push('styles')
    @include('showroom.partials.report-styles')
@endpush

@section('content')
@php
    $brandPalette = ['#1E4433', '#D9A05B', '#2D6A4F', '#B57B38', '#4A7C59', '#8C6239', '#64746B'];
    $totalStockUnits = max(0, (int) $categories->sum(fn ($c) => (int) ($c->products_sum_stock ?? 0)));
    $maxCategoryStock = max(1, (int) $categories->max('products_sum_stock'));
    $circumference = 2 * M_PI * 36; // r = 36 -> ~226.19
    $runningOffset = 0.0;
    $categorySlices = [];

    foreach ($categories->values() as $idx => $category) {
        $stock = max(0, (int) ($category->products_sum_stock ?? 0));
        $pct = $totalStockUnits > 0 ? round(($stock / $totalStockUnits) * 100, 1) : 0.0;
        $arc = $totalStockUnits > 0 ? ($stock / $totalStockUnits) * $circumference : 0.0;
        $color = $brandPalette[$idx % count($brandPalette)];

        $categorySlices[] = [
            'index' => $idx,
            'name' => $category->name,
            'products_count' => (int) $category->products_count,
            'stock' => $stock,
            'percent' => $pct,
            'arc' => $arc,
            'offset' => -$runningOffset,
            'color' => $color,
        ];
        $runningOffset += $arc;
    }
@endphp

<div class="container-fluid px-0">
    <div class="d-none d-print-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
        <img src="{{ asset('images/brand-logo.png') }}?v=2" alt="{{ config('store.name', 'FurnitureStore') }}" style="height: 68px; width: auto; object-fit: contain;">
        <span class="small text-muted">{{ now()->format('Y-m-d H:i') }}</span>
    </div>

    <!-- Top Header & Actions -->
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1" style="color: #17221b;">{{ __('dashboard.inv_report_heading') }}</h2>
            <p class="text-muted small mb-0">{{ __('dashboard.inv_report_subtitle') }}</p>
        </div>
        <div class="report-actions d-flex align-items-center gap-2 no-print">
            <a href="{{ route('reports.export') }}" class="btn-report-export">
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
    <div class="mb-4 report-actions no-print">
        <nav class="report-tab-bar" aria-label="{{ __('dashboard.title_reports') }}">
            <a class="report-tab-pill active" href="{{ route('reports.index') }}" aria-current="page">
                <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                <span>{{ __('dashboard.tab_inventory_report') }}</span>
            </a>
            <a class="report-tab-pill" href="{{ route('reports.sales') }}">
                <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                <span>{{ __('dashboard.tab_sales_report') }}</span>
            </a>
        </nav>
    </div>

    <!-- 4 Modern KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="report-kpi-card">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <span class="text-muted small fw-semibold">{{ __('dashboard.total_products') }}</span>
                    <span class="report-kpi-icon" style="background: #eef4f0; color: #1e4433;" aria-hidden="true">
                        <i class="fa-solid fa-couch"></i>
                    </span>
                </div>
                <div>
                    <div class="report-kpi-value" style="color: #1e4433;">{{ number_format($summary->total_products) }}</div>
                    <div class="small text-muted mt-1">{{ __('dashboard.inv_total_products_sub', ['count' => $categories->count()]) }}</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="report-kpi-card">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <span class="text-muted small fw-semibold">{{ __('dashboard.units_in_stock') }}</span>
                    <span class="report-kpi-icon" style="background: #e6f5ed; color: #157347;" aria-hidden="true">
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </span>
                </div>
                <div>
                    <div class="report-kpi-value" style="color: #157347;">{{ number_format($summary->inventory_units) }}</div>
                    <div class="small text-muted mt-1">{{ __('dashboard.inv_units_sub') }}</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="report-kpi-card">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <span class="text-muted small fw-semibold">{{ __('dashboard.inv_value_label') }}</span>
                    <span class="report-kpi-icon" style="background: #fbf2e4; color: #b57b38;" aria-hidden="true">
                        <i class="fa-solid fa-sack-dollar"></i>
                    </span>
                </div>
                <div>
                    <div class="report-kpi-value" style="color: #9e6523;">${{ number_format((float) $summary->inventory_value, 2) }}</div>
                    <div class="small text-muted mt-1">{{ __('dashboard.inv_value_sub') }}</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            @php
                $hasLowStock = (int) $summary->low_stock_count > 0;
            @endphp
            <div class="report-kpi-card">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <span class="text-muted small fw-semibold">{{ __('dashboard.inv_low_stock_label') }}</span>
                    <span class="report-kpi-icon"
                          style="background: {{ $hasLowStock ? '#fdecec' : '#e6f5ed' }}; color: {{ $hasLowStock ? '#c81e1e' : '#157347' }};"
                          aria-hidden="true">
                        <i class="fa-solid {{ $hasLowStock ? 'fa-triangle-exclamation' : 'fa-circle-check' }}"></i>
                    </span>
                </div>
                <div>
                    <div class="report-kpi-value" style="color: {{ $hasLowStock ? '#c81e1e' : '#157347' }};">
                        {{ number_format($summary->low_stock_count) }}
                    </div>
                    <div class="small text-muted mt-1">
                        {{ $hasLowStock ? __('dashboard.inv_low_stock_sub_alert') : __('dashboard.inv_low_stock_sub_ok') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Combined 2-Column Donut Chart + Category Breakdown -->
    <section class="report-section-card mb-4" id="invCategoryDistributionCard">
        <div class="p-4 border-bottom" style="border-color: #efeae0 !important;">
            <h3 class="h6 fw-bold mb-1" style="font-size: 16px;">{{ __('dashboard.inv_category_section_title') }}</h3>
            <p class="small text-muted mb-0">{{ __('dashboard.inv_category_section_sub') }}</p>
        </div>

        <div class="p-4">
            @if (count($categorySlices) > 0)
                <div class="row g-4 align-items-center">
                    <!-- Left: Interactive Donut Chart -->
                    <div class="col-lg-4 text-center">
                        <div class="report-donut-wrap">
                            <svg viewBox="0 0 100 100" class="report-donut-svg" role="img" aria-label="{{ __('dashboard.inv_category_section_title') }}">
                                <circle cx="50" cy="50" r="36" fill="none" stroke="#ece6da" stroke-width="11"></circle>
                                @foreach ($categorySlices as $slice)
                                    @if ($slice['arc'] > 0)
                                        <circle cx="50"
                                                cy="50"
                                                r="36"
                                                fill="none"
                                                stroke="{{ $slice['color'] }}"
                                                stroke-width="11"
                                                stroke-dasharray="{{ number_format($slice['arc'], 3, '.', '') }} {{ number_format($circumference, 3, '.', '') }}"
                                                stroke-dashoffset="{{ number_format($slice['offset'], 3, '.', '') }}"
                                                class="report-donut-slice"
                                                data-cat-idx="{{ $slice['index'] }}"
                                                data-cat-name="{{ $slice['name'] }}"
                                                data-cat-units="{{ number_format($slice['stock']) }}"
                                                data-cat-pct="{{ $slice['percent'] }}%"
                                                data-cat-color="{{ $slice['color'] }}">
                                        </circle>
                                    @endif
                                @endforeach
                            </svg>
                            <div class="report-donut-center">
                                <div id="invDonutCenterValue"
                                     class="fw-bold report-num"
                                     style="font-size: 24px; color: #1e4433; line-height: 1.1;"
                                     data-default="{{ number_format($totalStockUnits) }}">
                                    {{ number_format($totalStockUnits) }}
                                </div>
                                <div id="invDonutCenterLabel"
                                     class="text-muted small mt-1 text-truncate w-100"
                                     style="font-size: 11.5px;"
                                     data-default="{{ __('dashboard.units_in_stock') }}">
                                    {{ __('dashboard.units_in_stock') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Category Breakdown Grid -->
                    <div class="col-lg-8">
                        <div class="row g-2">
                            @foreach ($categorySlices as $slice)
                                <div class="col-md-6">
                                    <div class="report-cat-row h-100"
                                         data-cat-idx="{{ $slice['index'] }}"
                                         data-cat-name="{{ $slice['name'] }}"
                                         data-cat-units="{{ number_format($slice['stock']) }}"
                                         data-cat-pct="{{ $slice['percent'] }}%"
                                         data-cat-color="{{ $slice['color'] }}">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                <span class="rounded-circle flex-shrink-0"
                                                      style="width: 10px; height: 10px; background: {{ $slice['color'] }};"></span>
                                                <span class="fw-bold text-truncate" style="font-size: 13.5px;">{{ $slice['name'] }}</span>
                                            </div>
                                            <span class="badge rounded-pill report-num"
                                                  style="background: #efeae0; color: #3d4841; font-weight: 700; font-size: 11px;">
                                                {{ $slice['percent'] }}%
                                            </span>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center small text-muted mb-2" style="font-size: 12px;">
                                            <span>{{ __('dashboard.inv_products_count', ['count' => number_format($slice['products_count'])]) }}</span>
                                            <strong class="text-dark report-num">{{ __('dashboard.inv_units_label', ['count' => number_format($slice['stock'])]) }}</strong>
                                        </div>

                                        <div class="report-progress-track"
                                             role="progressbar"
                                             aria-label="{{ $slice['name'] }} stock"
                                             aria-valuenow="{{ $slice['stock'] }}"
                                             aria-valuemin="0"
                                             aria-valuemax="{{ $maxCategoryStock }}">
                                            <div class="report-progress-fill"
                                                 style="width: {{ ($slice['stock'] / $maxCategoryStock) * 100 }}%; background: {{ $slice['color'] }};"></div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                <div class="empty-state py-4">
                    <span class="empty-state-icon" aria-hidden="true"><i class="fa-solid fa-layer-group"></i></span>
                    <p class="text-muted small mb-0">{{ __('dashboard.inv_no_category_data') }}</p>
                </div>
            @endif
        </div>
    </section>

    <!-- Low-Stock Products Table -->
    <section class="report-section-card overflow-hidden">
        <div class="p-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-color: #efeae0 !important;">
            <div class="d-flex align-items-center gap-2">
                <h3 class="h6 fw-bold mb-0" style="font-size: 16px;">
                    {{ $hasReorderLevel ? __('dashboard.inv_low_stock_heading_custom') : __('dashboard.inv_low_stock_heading_default') }}
                </h3>
                @if ($summary->low_stock_count > 0)
                    <span class="badge rounded-pill status-soft-unpaid report-num">{{ number_format($summary->low_stock_count) }}</span>
                @endif
            </div>
            <a href="{{ route('showroom.inventory', ['stock_status' => 'low_stock']) }}"
               class="btn btn-sm btn-outline-secondary no-print"
               style="border-radius: 8px; font-size: 12.5px;">
                <i class="fa-solid fa-warehouse me-1" aria-hidden="true"></i>{{ __('dashboard.review_inventory') }}
            </a>
        </div>

        <div class="p-0">
            @unless ($hasReorderLevel)
                <div class="alert alert-info m-3 mb-0 small">
                    Custom per-product alert levels are not enabled in this database; the default is {{ \App\Models\Product::DEFAULT_REORDER_LEVEL }} units.
                </div>
            @endunless

            <div class="table-responsive">
                <table class="table report-table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('dashboard.col_product') }}</th>
                            <th>{{ __('dashboard.col_category') }}</th>
                            <th class="text-end">{{ __('dashboard.col_price') }}</th>
                            <th class="text-center">{{ __('dashboard.col_quantity') }}</th>
                            <th class="text-center">{{ __('dashboard.col_alert_at') }}</th>
                            <th class="text-end no-print">{{ __('dashboard.col_action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lowStockProducts as $product)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="no-print flex-shrink-0">
                                            @include('showroom.partials.product-image', ['product' => $product, 'width' => 40, 'height' => 40, 'class' => 'rounded-2'])
                                        </div>
                                        <div class="min-w-0">
                                            <a href="{{ route('showroom.show', $product->id) }}" class="fw-semibold text-dark text-decoration-none d-block text-truncate">
                                                {{ $product->name }}
                                            </a>
                                            <span class="text-muted font-monospace" style="font-size: 11.5px;">{{ $product->displaySku() }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge rounded-pill" style="background: #f3efe6; color: #434f47; font-weight: 600;">
                                        {{ $product->category?->name ?? __('dashboard.uncategorized') }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold report-num">${{ number_format((float) $product->price, 2) }}</td>
                                <td class="text-center">
                                    @if ($product->stock === 0)
                                        <span class="badge rounded-pill status-soft-unpaid">{{ __('dashboard.out_of_stock') }}</span>
                                    @else
                                        <span class="badge rounded-pill status-soft-partial report-num">
                                            {{ __('dashboard.left_units', ['count' => $product->stock]) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center text-muted report-num">
                                    {{ $hasReorderLevel ? $product->reorder_level : \App\Models\Product::DEFAULT_REORDER_LEVEL }}
                                </td>
                                <td class="text-end no-print">
                                    @if (auth()->user()?->isAdmin())
                                        <a href="{{ route('showroom.edit', $product->id) }}" class="btn btn-sm btn-outline-dark py-1 px-2" style="border-radius: 8px; font-size: 12px;">
                                            <i class="fa-solid fa-pen-to-square me-1" aria-hidden="true"></i>{{ __('dashboard.customer_edit') }}
                                        </a>
                                    @else
                                        <a href="{{ route('showroom.show', $product->id) }}" class="btn btn-sm btn-outline-secondary py-1 px-2" style="border-radius: 8px; font-size: 12px;">
                                            {{ __('dashboard.details') }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="fa-solid fa-circle-check text-success d-block mb-2" style="font-size: 22px;" aria-hidden="true"></i>
                                    {{ __('dashboard.inv_no_low_stock') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($lowStockProducts->hasPages())
                <div class="p-3 border-top no-print" style="border-color: #efeae0 !important;">
                    {{ $lowStockProducts->links() }}
                </div>
            @endif
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const card = document.getElementById('invCategoryDistributionCard');
    if (!card) return;

    const centerVal = document.getElementById('invDonutCenterValue');
    const centerLbl = document.getElementById('invDonutCenterLabel');
    const allInteractive = card.querySelectorAll('[data-cat-idx]');

    const activate = (node) => {
        const idx = node.dataset.catIdx;
        allInteractive.forEach((el) => el.classList.toggle('is-active', el.dataset.catIdx === idx));
        if (centerVal && centerLbl) {
            centerVal.textContent = `${node.dataset.catUnits} (${node.dataset.catPct})`;
            centerVal.style.fontSize = '18px';
            centerVal.style.color = node.dataset.catColor || '#1e4433';
            centerLbl.textContent = node.dataset.catName || '';
        }
    };

    const reset = () => {
        allInteractive.forEach((el) => el.classList.remove('is-active'));
        if (centerVal && centerLbl) {
            centerVal.textContent = centerVal.dataset.default || '0';
            centerVal.style.fontSize = '24px';
            centerVal.style.color = '#1e4433';
            centerLbl.textContent = centerLbl.dataset.default || '';
        }
    };

    allInteractive.forEach((node) => {
        node.addEventListener('mouseenter', () => activate(node));
        node.addEventListener('mouseleave', reset);
    });
})();
</script>
@endpush

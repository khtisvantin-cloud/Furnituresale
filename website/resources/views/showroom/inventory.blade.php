@extends('layouts.admin')

@section('page-title', __('dashboard.title_inventory'))

@push('styles')
<style>
    .inv-card {
        background: #ffffff;
        border: 1px solid #e7e1d6 !important;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgb(24 36 28 / 5%) !important;
    }

    .inv-card-header {
        background: #ffffff !important;
        border-bottom: 1px solid #f0ebe2;
        padding: 20px 24px;
        border-top-left-radius: 16px !important;
        border-top-right-radius: 16px !important;
    }

    .inv-card-body {
        padding: 24px;
    }

    .inv-kpi-link {
        text-decoration: none;
        color: inherit;
        display: block;
        height: 100%;
    }

    .inv-kpi-card {
        background: #ffffff;
        border: 1px solid #e7e1d6;
        border-radius: 16px;
        padding: 19px 20px;
        box-shadow: 0 4px 18px rgb(24 36 28 / 5%);
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
        height: 100%;
    }

    .inv-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgb(24 36 28 / 8%);
        border-color: #d4c4a5;
    }

    .inv-kpi-card.is-active {
        border-color: #1e4433;
        box-shadow: 0 6px 20px rgb(30 68 51 / 12%), 0 0 0 2px rgb(30 68 51 / 14%);
    }

    .inv-kpi-icon {
        width: 45px;
        height: 45px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex-shrink: 0;
    }

    .inv-kpi-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #5c6860;
        line-height: 1.3;
    }

    .inv-kpi-value {
        font-size: 24px;
        font-weight: 800;
        letter-spacing: -.02em;
        color: #17221b;
        line-height: 1.15;
    }

    .btn-inv-forest {
        background: #1e4433;
        color: #ffffff;
        border: 1.5px solid #1e4433;
        border-radius: 10px;
        padding: 8px 15px;
        font-weight: 600;
        font-size: 13px;
        text-decoration: none;
        transition: all .18s ease;
    }

    .btn-inv-forest:hover,
    .btn-inv-forest:focus-visible {
        background: #163527;
        border-color: #d9b574;
        color: #f9eed4;
        box-shadow: 0 6px 16px rgb(30 68 51 / 20%);
        transform: translateY(-1px);
    }

    .btn-inv-export {
        background: #f8f2e4;
        color: #1e4433;
        border: 1px solid #dec99c;
        border-radius: 10px;
        font-weight: 600;
        font-size: 13px;
        padding: 8px 14px;
        text-decoration: none;
        transition: all .15s ease;
    }

    .btn-inv-export:hover {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
    }

    .btn-inv-soft {
        background: #ffffff;
        color: #2f3b34;
        border: 1px solid #d7d0c3;
        border-radius: 10px;
        font-weight: 600;
        font-size: 13px;
        padding: 8px 13px;
        text-decoration: none;
        transition: all .15s ease;
    }

    .btn-inv-soft:hover {
        background: #f5efe3;
        border-color: #c8b38a;
        color: #1e4433;
    }

    .inv-toolbar {
        background: #faf7f1;
        border: 1px solid #ece5d8;
        border-radius: 13px;
        padding: 14px 16px;
    }

    .inv-toolbar .form-control,
    .inv-toolbar .form-select {
        border-color: #ddd7cb;
        border-radius: 10px;
        font-size: 13px;
        background: #ffffff;
    }

    .inv-toolbar .form-control:focus,
    .inv-toolbar .form-select:focus {
        border-color: #1e4433;
        box-shadow: 0 0 0 3px rgb(233 214 171 / 45%);
    }

    .inv-quick-pills {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        padding-bottom: 12px;
        margin-bottom: 12px;
        border-bottom: 1px dashed #e6decb;
    }

    .inv-filter-pill {
        border: 1px solid #e1d8c5;
        background: #ffffff;
        color: #46544c;
        border-radius: 999px;
        padding: 5px 13px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all .15s ease;
    }

    .inv-filter-pill:hover {
        border-color: #1e4433;
        color: #1e4433;
        background: #f5efe2;
    }

    .inv-filter-pill.is-active {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
        box-shadow: 0 3px 10px rgb(30 68 51 / 18%);
    }

    .inv-pill-count {
        font-size: 11px;
        font-weight: 700;
        padding: 1px 7px;
        border-radius: 999px;
        background: rgb(30 68 51 / 9%);
        color: inherit;
    }

    .inv-filter-pill.is-active .inv-pill-count {
        background: rgb(255 255 255 / 18%);
        color: #ffffff;
    }

    .inv-table thead th {
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #5c6860;
        background: #faf8f4;
        border-bottom: 1px solid #ebe4d8;
        padding-top: 12px;
        padding-bottom: 12px;
        white-space: nowrap;
    }

    .inv-table tbody td {
        padding-top: 13px;
        padding-bottom: 13px;
        border-bottom-color: #f2ece2;
    }

    .inv-thumb-link {
        display: inline-block;
        border-radius: 11px;
        overflow: hidden;
        border: 1px solid #ebe4d7;
        background: #faf7f1;
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }

    .inv-thumb-link:hover {
        transform: scale(1.05);
        border-color: #d4b06a;
        box-shadow: 0 4px 12px rgb(24 36 28 / 12%);
    }

    .inv-sku-badge {
        display: inline-block;
        font-size: 11.5px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 6px;
        background: #f4f1ea;
        color: #24332b;
        border: 1px solid #e5dfd2;
    }

    .inv-category-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        background: #f6f1e5;
        color: #1e4433;
        border: 1px solid #e6dac0;
        white-space: nowrap;
    }

    .inv-stock-meter {
        width: 68px;
        height: 5px;
        border-radius: 999px;
        background: #ece7dc;
        overflow: hidden;
        margin-top: 5px;
    }

    .inv-stock-fill {
        height: 100%;
        border-radius: 999px;
        transition: width .25s ease;
    }

    .inv-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .inv-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 999px;
        display: inline-block;
    }

    .inv-status-in {
        background: #eaf6ef;
        color: #15623c;
        border: 1px solid #c6e6d3;
    }

    .inv-status-in .inv-status-dot {
        background: #17824d;
    }

    .inv-status-low {
        background: #fef5e3;
        color: #945d07;
        border: 1px solid #edd099;
    }

    .inv-status-low .inv-status-dot {
        background: #d4880f;
    }

    .inv-status-out {
        background: #fef1f0;
        color: #b42318;
        border: 1px solid #f5c3bf;
    }

    .inv-status-out .inv-status-dot {
        background: #d92d20;
    }

    .btn-inv-action {
        height: 31px;
        padding: 0 10px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        text-decoration: none;
        transition: all .15s ease;
    }

    .btn-inv-sell {
        background: #eaf4ee;
        color: #155d38;
        border: 1px solid #c3dfd0;
    }

    .btn-inv-sell:hover {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
    }

    .btn-inv-unavailable {
        background: #f5f3ef;
        color: #939b96;
        border: 1px solid #e4dfd6;
        cursor: not-allowed;
    }

    .btn-inv-details {
        background: #ffffff;
        color: #2f3b34;
        border: 1px solid #d4dcd7;
    }

    .btn-inv-details:hover {
        background: #f3f6f4;
        border-color: #1e4433;
        color: #1e4433;
    }

    .btn-inv-adjust {
        background: #f9f2e3;
        color: #1e4433;
        border: 1px solid #dec798;
    }

    .btn-inv-adjust:hover {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
    }

    .inv-pagination-links .pagination {
        margin-bottom: 0;
    }

    .inv-pagination-links .page-link {
        color: #1e4433;
        border-color: #e3dcd0;
    }

    .inv-pagination-links .page-item.active .page-link {
        background-color: #1e4433;
        border-color: #1e4433;
        color: #ffffff;
    }

    @media (max-width: 991.98px) {
        .inv-card-header {
            padding: 16px 20px;
        }
        .inv-card-body {
            padding: 20px;
        }
    }
</style>
@endpush

@section('content')
@php
    $activeSearch = (string) ($search ?? '');
    $activeCategory = isset($filters['category_id']) ? (string) $filters['category_id'] : '';
    $activeStatus = (string) ($filters['stock_status'] ?? '');
    $activePerPage = (int) ($filters['per_page'] ?? 20);

    $totalProductsKpi = (int) ($inventoryKpis['total_products'] ?? $products->total());
    $totalUnitsKpi = (int) ($inventoryKpis['total_units'] ?? 0);
    $inStockKpi = (int) ($inventoryKpis['in_stock_count'] ?? 0);
    $lowStockKpi = (int) ($inventoryKpis['low_stock_count'] ?? 0);
    $outOfStockKpi = (int) ($inventoryKpis['out_of_stock_count'] ?? 0);

    $baseQueryParams = array_filter([
        'search' => $activeSearch,
        'category_id' => $activeCategory,
        'per_page' => $activePerPage !== 20 ? (string) $activePerPage : '',
    ], static fn (string $v): bool => $v !== '');

    $allStatusUrl = route('showroom.inventory', $baseQueryParams);
    $inStockUrl = route('showroom.inventory', array_merge($baseQueryParams, ['stock_status' => 'in_stock']));
    $lowStockUrl = route('showroom.inventory', array_merge($baseQueryParams, ['stock_status' => 'low_stock']));
    $outOfStockUrl = route('showroom.inventory', array_merge($baseQueryParams, ['stock_status' => 'out_of_stock']));
@endphp

{{-- 4 Clickable Inventory KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <a href="{{ $allStatusUrl }}" class="inv-kpi-link">
            <div class="inv-kpi-card d-flex align-items-center gap-3 {{ $activeStatus === '' ? 'is-active' : '' }}">
                <div class="inv-kpi-icon" style="background: #e9f1ec; color: #1e4433;" aria-hidden="true">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
                <div class="min-w-0">
                    <div class="inv-kpi-label">{{ __('dashboard.total_products') }}</div>
                    <div class="inv-kpi-value mt-1">{{ number_format($totalProductsKpi) }}</div>
                    <div class="small text-muted mt-1">{{ __('dashboard.inv_kpi_total_units_sub', ['count' => number_format($totalUnitsKpi)]) }}</div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="{{ $inStockUrl }}" class="inv-kpi-link">
            <div class="inv-kpi-card d-flex align-items-center gap-3 {{ $activeStatus === 'in_stock' ? 'is-active' : '' }}">
                <div class="inv-kpi-icon" style="background: #e7f5ee; color: #157347;" aria-hidden="true">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div class="min-w-0">
                    <div class="inv-kpi-label">{{ __('dashboard.in_stock') }}</div>
                    <div class="inv-kpi-value mt-1" style="color: #155d38;">{{ number_format($inStockKpi) }}</div>
                    <div class="small text-muted mt-1">{{ __('dashboard.inv_kpi_in_stock_sub') }}</div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="{{ $lowStockUrl }}" class="inv-kpi-link">
            <div class="inv-kpi-card d-flex align-items-center gap-3 {{ $activeStatus === 'low_stock' ? 'is-active' : '' }}">
                <div class="inv-kpi-icon" style="background: #fdf3dc; color: #9a670f;" aria-hidden="true">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div class="min-w-0">
                    <div class="inv-kpi-label">{{ __('dashboard.low_stock') }}</div>
                    <div class="inv-kpi-value mt-1" style="color: {{ $lowStockKpi > 0 ? '#b4690e' : '#17221b' }};">{{ number_format($lowStockKpi) }}</div>
                    <div class="small text-muted mt-1">{{ __('dashboard.inv_kpi_low_stock_sub') }}</div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="{{ $outOfStockUrl }}" class="inv-kpi-link">
            <div class="inv-kpi-card d-flex align-items-center gap-3 {{ $activeStatus === 'out_of_stock' ? 'is-active' : '' }}">
                <div class="inv-kpi-icon" style="background: {{ $outOfStockKpi > 0 ? '#fef2f2' : '#eef6f1' }}; color: {{ $outOfStockKpi > 0 ? '#b42318' : '#1e6a45' }};" aria-hidden="true">
                    <i class="fa-solid fa-box-open"></i>
                </div>
                <div class="min-w-0">
                    <div class="inv-kpi-label">{{ __('dashboard.out_of_stock') }}</div>
                    <div class="inv-kpi-value mt-1 {{ $outOfStockKpi > 0 ? 'text-danger' : '' }}">{{ number_format($outOfStockKpi) }}</div>
                    <div class="small text-muted mt-1">{{ __('dashboard.inv_kpi_out_stock_sub') }}</div>
                </div>
            </div>
        </a>
    </div>
</div>

<section class="card inv-card border-0">
    <div class="card-header inv-card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                  style="width: 40px; height: 40px; background: #f4ead6; color: #1e4433;"
                  aria-hidden="true">
                <i class="fa-solid fa-warehouse"></i>
            </span>
            <div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h2 class="h5 mb-0 fw-bold">{{ __('dashboard.title_inventory') }}</h2>
                    <span class="badge rounded-pill bg-light text-secondary border px-3 py-1">
                        {{ __('dashboard.items_count', ['count' => number_format($products->total())]) }}
                    </span>
                </div>
                <span class="small text-muted">{{ __('dashboard.inventory_subtitle') }}</span>
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2">
            <a href="{{ route('stock-movements.index') }}" class="btn-inv-soft d-inline-flex align-items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                <span>{{ __('dashboard.nav_stock_movements') }}</span>
            </a>

            <a href="{{ route('reports.export') }}" class="btn-inv-export d-inline-flex align-items-center gap-2">
                <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                <span>{{ __('dashboard.export_to_excel') }}</span>
            </a>

            @if (auth()->user()->hasRole('admin'))
                <a href="{{ route('showroom.create') }}" class="btn-inv-forest d-inline-flex align-items-center gap-2">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>{{ __('dashboard.add_product') }}</span>
                </a>
            @endif
        </div>
    </div>

    <div class="card-body inv-card-body">
        @unless ($hasReorderLevel)
            <div class="alert alert-info mb-3">
                Custom per-product alert levels are not enabled in this database; the default is {{ \App\Models\Product::DEFAULT_REORDER_LEVEL }} units.
            </div>
        @endunless

        <form id="inventoryFilterForm" action="{{ route('showroom.inventory') }}" method="GET" class="inv-toolbar mb-4">
            <div class="inv-quick-pills" role="group" aria-label="{{ __('dashboard.stock_status') }}">
                <a href="{{ $allStatusUrl }}" class="inv-filter-pill {{ $activeStatus === '' ? 'is-active' : '' }}">
                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                    <span>{{ __('dashboard.inv_quick_all') }}</span>
                    <span class="inv-pill-count">{{ number_format($totalProductsKpi) }}</span>
                </a>

                <a href="{{ $inStockUrl }}" class="inv-filter-pill {{ $activeStatus === 'in_stock' ? 'is-active' : '' }}">
                    <i class="fa-solid fa-circle-check text-success" aria-hidden="true"></i>
                    <span>{{ __('dashboard.in_stock') }}</span>
                    <span class="inv-pill-count">{{ number_format($inStockKpi) }}</span>
                </a>

                <a href="{{ $lowStockUrl }}" class="inv-filter-pill {{ $activeStatus === 'low_stock' ? 'is-active' : '' }}">
                    <i class="fa-solid fa-triangle-exclamation" style="color: #c88a2e;" aria-hidden="true"></i>
                    <span>{{ __('dashboard.low_stock') }}</span>
                    <span class="inv-pill-count">{{ number_format($lowStockKpi) }}</span>
                </a>

                <a href="{{ $outOfStockUrl }}" class="inv-filter-pill {{ $activeStatus === 'out_of_stock' ? 'is-active' : '' }}">
                    <i class="fa-solid fa-circle-xmark text-danger" aria-hidden="true"></i>
                    <span>{{ __('dashboard.out_of_stock') }}</span>
                    <span class="inv-pill-count">{{ number_format($outOfStockKpi) }}</span>
                </a>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-xl-4 col-md-6">
                    <label class="form-label small fw-semibold mb-1" for="inventorySearch">{{ __('dashboard.search_by_name_sku_barcode') }}</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white text-muted border-end-0" style="border-color: #ddd7cb; border-top-left-radius: 10px; border-bottom-left-radius: 10px;">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        </span>
                        <input id="inventorySearch"
                               type="search"
                               name="search"
                               value="{{ $activeSearch }}"
                               placeholder="{{ __('dashboard.search_placeholder_barcode') }}"
                               class="form-control form-control-sm border-start-0 ps-0 bg-white"
                               style="border-top-left-radius: 0; border-bottom-left-radius: 0;"
                               autocomplete="off">
                    </div>
                </div>

                @if (($categories ?? collect())->isNotEmpty())
                    <div class="col-xl-2 col-md-6">
                        <label class="form-label small fw-semibold mb-1" for="inventoryCategory">{{ __('dashboard.category') }}</label>
                        <select id="inventoryCategory" name="category_id" class="form-select form-select-sm bg-white js-inv-autosubmit">
                            <option value="">{{ __('dashboard.all_categories') }}</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected($activeCategory === (string) $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="{{ ($categories ?? collect())->isNotEmpty() ? 'col-xl-2 col-sm-6' : 'col-xl-4 col-sm-6' }}">
                    <label class="form-label small fw-semibold mb-1" for="inventoryStatus">{{ __('dashboard.stock_status') }}</label>
                    <select id="inventoryStatus" name="stock_status" class="form-select form-select-sm bg-white js-inv-autosubmit">
                        <option value="">{{ __('dashboard.any_status') }}</option>
                        <option value="in_stock" @selected($activeStatus === 'in_stock')>{{ __('dashboard.in_stock') }}</option>
                        <option value="low_stock" @selected($activeStatus === 'low_stock')>{{ __('dashboard.low_stock') }}</option>
                        <option value="out_of_stock" @selected($activeStatus === 'out_of_stock')>{{ __('dashboard.out_of_stock') }}</option>
                    </select>
                </div>

                <div class="col-xl-2 col-sm-6">
                    <label class="form-label small fw-semibold mb-1" for="inventoryPerPage">{{ __('dashboard.per_page') }}</label>
                    <select id="inventoryPerPage" name="per_page" class="form-select form-select-sm bg-white js-inv-autosubmit">
                        @foreach ([10, 20, 50] as $size)
                            <option value="{{ $size }}" @selected($activePerPage === $size)>{{ __('dashboard.per_page_option', ['size' => $size]) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xl-2 col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-inv-forest flex-grow-1 py-1" style="height: 33px;">
                        <i class="fa-solid fa-sliders me-1" aria-hidden="true"></i>{{ __('dashboard.filter') }}
                    </button>
                    <a href="{{ route('showroom.inventory') }}"
                       class="btn btn-sm btn-outline-secondary bg-white d-inline-flex align-items-center justify-content-center px-2"
                       style="height: 33px; border-radius: 10px;"
                       title="{{ __('dashboard.reset') }}">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span class="visually-hidden">{{ __('dashboard.reset') }}</span>
                    </a>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 inv-table">
                <thead>
                    <tr>
                        <th>{{ __('dashboard.col_image') }}</th>
                        <th>{{ __('dashboard.col_product') }}</th>
                        <th>{{ __('dashboard.col_sku_barcode') }}</th>
                        <th>{{ __('dashboard.col_category') }}</th>
                        <th>{{ __('dashboard.col_price_discount') }}</th>
                        <th>{{ __('dashboard.col_quantity') }}</th>
                        <th>{{ __('dashboard.col_alert_at') }}</th>
                        <th>{{ __('dashboard.col_status') }}</th>
                        <th class="text-end">{{ __('dashboard.col_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $threshold = $product->reorderThreshold($hasReorderLevel);
                            $statusKey = $product->stockStatus($hasReorderLevel);
                            $statusPillClass = match ($statusKey) {
                                \App\Models\Product::STATUS_OUT_OF_STOCK => 'inv-status-out',
                                \App\Models\Product::STATUS_LOW_STOCK => 'inv-status-low',
                                default => 'inv-status-in',
                            };
                            $meterColor = match ($statusKey) {
                                \App\Models\Product::STATUS_OUT_OF_STOCK => '#d92d20',
                                \App\Models\Product::STATUS_LOW_STOCK => '#d4880f',
                                default => '#17824d',
                            };
                            $meterScaleMax = max($threshold * 3, 10);
                            $meterPercent = $product->stock <= 0
                                ? 0
                                : min(100, max(12, (int) round(($product->stock / $meterScaleMax) * 100)));
                        @endphp
                        <tr>
                            <td style="width: 62px;">
                                <a href="{{ route('showroom.show', $product->id) }}" class="inv-thumb-link text-decoration-none">
                                    @include('showroom.partials.product-image', ['product' => $product, 'width' => 48, 'height' => 48, 'class' => 'd-block'])
                                </a>
                            </td>

                            <td style="min-width: 210px;">
                                <a href="{{ route('showroom.show', $product->id) }}" class="fw-semibold text-dark text-decoration-none d-block">
                                    {{ $product->name }}
                                </a>
                                @if (filled($product->description))
                                    <div class="small text-muted text-truncate" style="max-width: 240px;" title="{{ $product->description }}">
                                        {{ $product->description }}
                                    </div>
                                @endif
                            </td>

                            <td class="text-nowrap">
                                <span class="inv-sku-badge font-monospace">{{ $product->displaySku() }}</span>
                                @if ($hasBarcodeColumn ?? false)
                                    <div class="small text-muted font-monospace mt-1">{{ $product->barcode ?? '—' }}</div>
                                @endif
                            </td>

                            <td>
                                <span class="inv-category-pill">
                                    {{ $product->category?->name ?? __('dashboard.uncategorized') }}
                                </span>
                            </td>

                            <td class="text-nowrap">
                                @if (($hasDiscountColumn ?? false) && $product->hasDiscount())
                                    <div class="fw-bold" style="color: #157347;">${{ $product->effectivePrice() }}</div>
                                    <div class="small">
                                        <del class="text-muted">${{ number_format((float) $product->price, 2) }}</del>
                                        <span class="badge rounded-pill bg-danger-subtle text-danger ms-1">
                                            -{{ $product->formattedDiscountPercent() }}%
                                        </span>
                                    </div>
                                @else
                                    <span class="fw-semibold text-dark">${{ number_format((float) $product->price, 2) }}</span>
                                @endif
                            </td>

                            <td class="text-nowrap">
                                <div class="fw-bold {{ $product->stock <= 0 ? 'text-danger' : 'text-dark' }}">
                                    {{ number_format((int) $product->stock) }}
                                </div>
                                <div class="inv-stock-meter" aria-hidden="true">
                                    <div class="inv-stock-fill" style="width: {{ $meterPercent }}%; background: {{ $meterColor }};"></div>
                                </div>
                            </td>

                            <td class="text-secondary fw-medium text-nowrap">
                                {{ $threshold }}
                            </td>

                            <td class="text-nowrap">
                                <span class="inv-status-pill {{ $statusPillClass }}">
                                    <span class="inv-status-dot" aria-hidden="true"></span>
                                    <span>{{ $product->stockStatusLabel($hasReorderLevel) }}</span>
                                </span>
                            </td>

                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1">
                                    @if ($product->stock > 0)
                                        <a href="{{ route('sales.create', ['product_id' => $product->id]) }}"
                                           class="btn-inv-action btn-inv-sell">
                                            <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                                            <span>{{ __('dashboard.sell') }}</span>
                                        </a>
                                    @else
                                        <button type="button" class="btn-inv-action btn-inv-unavailable" disabled>
                                            <span>{{ __('dashboard.unavailable') }}</span>
                                        </button>
                                    @endif

                                    <a href="{{ route('showroom.show', $product->id) }}"
                                       class="btn-inv-action btn-inv-details">
                                        <span>{{ __('dashboard.details') }}</span>
                                    </a>

                                    @if (auth()->user()->hasRole('admin'))
                                        <a href="{{ route('showroom.edit', $product->id) }}"
                                           class="btn-inv-action btn-inv-adjust">
                                            <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                                            <span>{{ __('dashboard.adjust_stock') }}</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                                      style="width: 48px; height: 48px; background: #f4efe4; color: #1e4433;"
                                      aria-hidden="true">
                                    <i class="fa-solid fa-boxes-stacked"></i>
                                </span>
                                <div class="text-muted small">{{ __('dashboard.no_inventory_records') }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->total() > 0)
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                <div class="small text-muted">
                    {{ __('dashboard.showing_results', [
                        'from' => number_format((int) $products->firstItem()),
                        'to' => number_format((int) $products->lastItem()),
                        'total' => number_format($products->total()),
                    ]) }}
                </div>
                <div class="inv-pagination-links">
                    {{ $products->links() }}
                </div>
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('inventoryFilterForm');
    if (!form) return;
    form.querySelectorAll('.js-inv-autosubmit').forEach((select) => {
        select.addEventListener('change', () => form.submit());
    });
})();
</script>
@endpush

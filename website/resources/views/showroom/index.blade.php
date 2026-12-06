@extends('layouts.admin')

@section('page-title', __('dashboard.title_showroom_dashboard'))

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
    <div class="row g-3 mb-4 align-items-stretch">
        <div class="col-xl-5 d-flex flex-column gap-3">
            <section class="card border-0 flex-grow-1">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 mb-0 fw-bold" style="font-size: 16px;">{{ __('dashboard.inventory_overview') }}</h2>
                        <span class="small text-secondary fw-medium">{{ now()->format('F Y') }}</span>
                    </div>

                    <div class="summary-strip">
                        <div class="row g-3">
                            <div class="col-4">
                                <div class="small text-secondary fw-medium mb-1">{{ __('dashboard.products_short') }}</div>
                                <div class="fw-bold" style="font-size: 22px;">{{ number_format($totalProducts) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="small text-secondary fw-medium mb-1">{{ __('dashboard.units_short') }}</div>
                                <div class="fw-bold" style="font-size: 22px;">{{ number_format($inventoryUnits) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="small text-secondary fw-medium mb-1">{{ __('dashboard.low_stock_short') }}</div>
                                <div class="fw-bold" style="font-size: 22px;">{{ number_format($lowStockCount) }}</div>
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
</script>
@endpush

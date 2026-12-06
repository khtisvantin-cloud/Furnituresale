@extends('layouts.admin')

@section('page-title', __('dashboard.title_inventory'))

@section('content')
<section class="card border-0">
    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h5 mb-0 fw-bold">{{ __('dashboard.title_inventory') }}</h2>
            <span class="small text-muted">{{ __('dashboard.inventory_subtitle') }}</span>
        </div>
        @if (auth()->user()->hasRole('admin'))
            <a href="{{ route('showroom.create') }}" class="btn btn-shift-dark btn-sm text-decoration-none">
                <i class="fa-solid fa-plus me-1"></i> {{ __('dashboard.add_product') }}
            </a>
        @endif
    </div>
    <div class="card-body p-4">
        @unless ($hasReorderLevel)
            <div class="alert alert-info">
                Custom per-product alert levels are not enabled in this database; the default is {{ \App\Models\Product::DEFAULT_REORDER_LEVEL }} units.
            </div>
        @endunless

        <form action="{{ route('showroom.inventory') }}" method="GET" class="row g-2 align-items-end mb-3">
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1" for="inventorySearch">{{ __('dashboard.search_by_name_sku_barcode') }}</label>
                <input id="inventorySearch"
                       type="search"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="{{ __('dashboard.search_placeholder_barcode') }}"
                       class="form-control form-control-sm bg-white"
                       autocomplete="off">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1" for="inventoryStatus">{{ __('dashboard.stock_status') }}</label>
                <select id="inventoryStatus" name="stock_status" class="form-select form-select-sm bg-white">
                    <option value="">{{ __('dashboard.any_status') }}</option>
                    <option value="in_stock" @selected(($filters['stock_status'] ?? '') === 'in_stock')>{{ __('dashboard.in_stock') }}</option>
                    <option value="low_stock" @selected(($filters['stock_status'] ?? '') === 'low_stock')>{{ __('dashboard.low_stock') }}</option>
                    <option value="out_of_stock" @selected(($filters['stock_status'] ?? '') === 'out_of_stock')>{{ __('dashboard.out_of_stock') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1" for="inventoryPerPage">{{ __('dashboard.per_page') }}</label>
                <select id="inventoryPerPage" name="per_page" class="form-select form-select-sm bg-white">
                    @foreach ([10, 20, 50] as $size)
                        <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 20) === $size)>{{ __('dashboard.per_page_option', ['size' => $size]) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm text-white w-100" style="background:#1e4433;border-color:#1e4433;">{{ __('dashboard.filter') }}</button>
                <a href="{{ route('showroom.inventory') }}" class="btn btn-outline-secondary btn-sm bg-white">{{ __('dashboard.reset') }}</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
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
                        <tr>
                            <td>
                                <a href="{{ route('showroom.show', $product->id) }}" class="text-decoration-none">
                                    @include('showroom.partials.product-image', ['product' => $product, 'width' => 48, 'height' => 48, 'class' => 'rounded-2'])
                                </a>
                            </td>
                            <td>
                                <a href="{{ route('showroom.show', $product->id) }}" class="fw-semibold text-dark text-decoration-none d-block">
                                    {{ $product->name }}
                                </a>
                                @if (filled($product->description))
                                    <div class="small text-muted text-truncate" style="max-width: 220px;">{{ $product->description }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="small font-monospace fw-semibold">{{ $product->displaySku() }}</div>
                                @if ($hasBarcodeColumn ?? false)
                                    <div class="small text-muted font-monospace">{{ $product->barcode ?? '—' }}</div>
                                @endif
                            </td>
                            <td>{{ $product->category?->name ?? __('dashboard.uncategorized') }}</td>
                            <td>
                                @if (($hasDiscountColumn ?? false) && $product->hasDiscount())
                                    <div class="fw-bold text-success">${{ $product->effectivePrice() }}</div>
                                    <div class="small">
                                        <del class="text-muted">${{ number_format((float) $product->price, 2) }}</del>
                                        <span class="badge bg-danger-subtle text-danger">
                                            -{{ $product->formattedDiscountPercent() }}%
                                        </span>
                                    </div>
                                @else
                                    <span>${{ number_format((float) $product->price, 2) }}</span>
                                @endif
                            </td>
                            <td class="fw-semibold">{{ $product->stock }}</td>
                            <td>{{ $product->reorderThreshold($hasReorderLevel) }}</td>
                            <td>
                                <span class="badge rounded-pill {{ $product->stockStatusBadgeClass($hasReorderLevel) }}">
                                    {{ $product->stockStatusLabel($hasReorderLevel) }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                @if ($product->stock > 0)
                                    <a href="{{ route('sales.create', ['product_id' => $product->id]) }}"
                                       class="btn btn-sell-outline">
                                        <i class="fa-solid fa-cart-shopping me-1" aria-hidden="true"></i>{{ __('dashboard.sell') }}
                                    </a>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled>{{ __('dashboard.unavailable') }}</button>
                                @endif

                                <a href="{{ route('showroom.show', $product->id) }}" class="btn btn-sm btn-outline-secondary">{{ __('dashboard.details') }}</a>

                                @if (auth()->user()->hasRole('admin'))
                                    <a href="{{ route('showroom.edit', $product->id) }}" class="btn btn-sm btn-outline-primary">{{ __('dashboard.adjust_stock') }}</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">{{ __('dashboard.no_inventory_records') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $products->links() }}</div>
    </div>
</section>
@endsection

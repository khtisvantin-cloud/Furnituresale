@extends('layouts.admin')

@section('page-title', __('dashboard.title_product_details'))

@push('styles')
<style>
    .product-detail-image-frame {
        display: flex;
        min-height: clamp(360px, 58vh, 540px);
        align-items: center;
        justify-content: center;
        overflow: hidden;
        padding: 12px;
        background: #f4f1ea;
        border: 1px solid #e8e1d5;
        border-radius: 18px;
    }

    .product-detail-image {
        display: block;
        width: 100%;
        max-height: min(68vh, 560px);
        object-fit: contain;
        border: 0 !important;
        box-shadow: 0 12px 28px rgb(23 39 32 / 12%);
    }

    @media (max-width: 767.98px) {
        .product-detail-image-frame {
            min-height: 320px;
        }

        .product-detail-image {
            max-height: 54vh;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <a href="{{ route('showroom.index') }}" class="btn btn-outline-secondary btn-sm bg-white">
            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> {{ __('dashboard.back_to_products') }}
        </a>
        <div class="d-flex align-items-center gap-2">
            @if ($product->stock > 0)
                <a href="{{ route('sales.create', ['product_id' => $product->id]) }}"
                   class="btn btn-new-sale-amber btn-sm text-decoration-none">
                    <i class="fa-solid fa-cart-plus me-1" aria-hidden="true"></i> {{ __('dashboard.sell') }}
                </a>
            @else
                <button type="button" class="btn btn-outline-secondary btn-sm" disabled>{{ __('dashboard.unavailable') }}</button>
            @endif
            @if (auth()->user()->hasRole('admin'))
                <a href="{{ route('showroom.edit', $product->id) }}" class="btn btn-shift-dark btn-sm text-decoration-none">
                    <i class="fa-solid fa-pen me-1" aria-hidden="true"></i> {{ __('dashboard.edit_product') }}
                </a>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    @php($imageUrl = $product->imageUrl())
                    @if ($imageUrl)
                        <img src="{{ $imageUrl }}"
                             alt="{{ $product->name }}"
                             class="product-detail-image rounded-4"
                             onerror="this.classList.add('d-none'); document.getElementById('detail-img-fallback')?.classList.remove('d-none'); document.getElementById('detail-img-fallback')?.classList.add('d-flex');">
                        <div id="detail-img-fallback"
                             class="product-detail-image-frame d-none flex-column"
                             style="color: #244b3a;"
                             aria-label="No image">
                            <i class="fa-solid fa-couch fa-4x mb-2" aria-hidden="true"></i>
                            <span class="small text-muted">{{ __('dashboard.no_image_available') }}</span>
                        </div>
                    @else
                        <div class="product-detail-image-frame flex-column"
                             style="color: #244b3a;"
                             aria-label="No image">
                            <i class="fa-solid fa-couch fa-4x mb-2" aria-hidden="true"></i>
                            <span class="small text-muted">{{ __('dashboard.no_image_available') }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <section class="card border-0 h-100">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-light text-dark border">
                            <i class="fa-solid fa-tag me-1 text-muted" aria-hidden="true"></i>
                            {{ $product->category?->name ?? __('dashboard.uncategorized') }}
                        </span>
                        <span class="badge rounded-pill {{ $product->stockStatusBadgeClass($hasReorderLevel) }}">
                            {{ $product->stockStatusLabel($hasReorderLevel) }}
                        </span>
                        @if ($hasDiscountColumn && $product->hasDiscount())
                            <span class="badge bg-danger">
                                -{{ $product->formattedDiscountPercent() }}% OFF
                            </span>
                        @endif
                    </div>

                    <h2 class="h3 fw-bold mb-3">{{ $product->name }}</h2>

                    <div class="p-3 rounded-3 mb-4" style="background: #f4eee3; border: 1px solid #e6dfd2;">
                        @if ($hasDiscountColumn && $product->hasDiscount())
                            <div class="d-flex align-items-baseline gap-3 flex-wrap">
                                <span class="fs-2 fw-bold text-success">${{ $product->effectivePrice() }}</span>
                                <del class="fs-5 text-muted">${{ number_format((float) $product->price, 2) }}</del>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    {{ __('dashboard.save_amount', ['amount' => $product->discountSavings(), 'percent' => $product->formattedDiscountPercent()]) }}
                                </span>
                            </div>
                        @else
                            <div class="fs-2 fw-bold" style="color: #1e4433;">
                                ${{ number_format((float) $product->price, 2) }}
                            </div>
                        @endif
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div class="border rounded-3 p-3 h-100 bg-white">
                                <div class="text-muted small">SKU</div>
                                <div class="fw-semibold font-monospace">{{ $product->displaySku() }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="border rounded-3 p-3 h-100 bg-white">
                                <div class="text-muted small">{{ __('dashboard.col_barcode') }}</div>
                                <div class="fw-semibold font-monospace">
                                    @if ($hasBarcodeColumn && filled($product->barcode))
                                        <i class="fa-solid fa-barcode me-1 text-muted" aria-hidden="true"></i>{{ $product->barcode }}
                                    @else
                                        —
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="border rounded-3 p-3 h-100 bg-white">
                                <div class="text-muted small">{{ __('dashboard.available_stock') }}</div>
                                <div class="fw-bold fs-5">{{ __('dashboard.units_suffix', ['count' => number_format($product->stock)]) }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="border rounded-3 p-3 h-100 bg-white">
                                <div class="text-muted small">{{ __('dashboard.low_stock_alert_threshold') }}</div>
                                <div class="fw-semibold fs-5">{{ __('dashboard.units_suffix', ['count' => $product->reorderThreshold($hasReorderLevel)]) }}</div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h3 class="h6 fw-bold text-uppercase text-muted small mb-2">{{ __('dashboard.product_description') }}</h3>
                        <p class="mb-0 text-secondary" style="white-space: pre-line;">{{ filled($product->description) ? $product->description : __('dashboard.no_description_yet') }}</p>
                    </div>
                </div>
            </section>
        </div>
    </div>

    @if ($recentMovements->isNotEmpty())
        <section class="card border-0 mt-4">
            <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
                <h3 class="h6 mb-0 fw-bold">{{ __('dashboard.recent_stock_movements') }}</h3>
                <a href="{{ route('stock-movements.index', ['product_id' => $product->id]) }}" class="small text-decoration-none">
                    {{ __('dashboard.view_full_history') }}
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('dashboard.date') }}</th>
                                <th>{{ __('dashboard.movement_type') }}</th>
                                <th>{{ __('dashboard.movement_change') }}</th>
                                <th>{{ __('dashboard.movement_before_after') }}</th>
                                <th>{{ __('dashboard.movement_by') }}</th>
                                <th>{{ __('dashboard.movement_reason') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentMovements as $movement)
                                <tr>
                                    <td class="small">{{ $movement->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            {{ \App\Models\StockMovement::TYPE_LABELS[$movement->movement_type] ?? ucfirst(str_replace('_', ' ', (string) $movement->movement_type)) }}
                                        </span>
                                    </td>
                                    <td class="fw-semibold {{ $movement->quantity_delta >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $movement->quantity_delta > 0 ? '+'.$movement->quantity_delta : $movement->quantity_delta }}
                                    </td>
                                    <td>{{ $movement->stock_before }} → {{ $movement->stock_after }}</td>
                                    <td>{{ $movement->user_name ?? '—' }}</td>
                                    <td class="small text-muted">{{ $movement->reason ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
</div>
@endsection

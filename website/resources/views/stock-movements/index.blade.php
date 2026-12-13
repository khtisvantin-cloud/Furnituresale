@extends('layouts.admin')

@section('page-title', __('dashboard.nav_stock_movements'))

@push('styles')
<style>
    .sm-card {
        background: #ffffff;
        border: 1px solid #e7e1d6 !important;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgb(24 36 28 / 5%) !important;
    }

    .sm-kpi-card {
        background: #ffffff;
        border: 1px solid #e7e1d6;
        border-radius: 16px;
        padding: 19px 20px;
        box-shadow: 0 4px 18px rgb(24 36 28 / 5%);
        height: 100%;
        transition: transform .15s ease, box-shadow .15s ease;
    }

    .sm-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgb(24 36 28 / 8%);
    }

    .sm-kpi-icon {
        width: 45px;
        height: 45px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex-shrink: 0;
    }

    .sm-kpi-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #5c6860;
    }

    .sm-kpi-value {
        font-size: 24px;
        font-weight: 800;
        letter-spacing: -.02em;
        color: #17221b;
        line-height: 1.15;
    }

    .sm-toolbar {
        background: #faf7f1;
        border: 1px solid #ece5d8;
        border-radius: 13px;
        padding: 14px 16px;
    }

    .sm-toolbar .form-control,
    .sm-toolbar .form-select {
        border-color: #ddd7cb;
        border-radius: 10px;
        font-size: 13px;
        background: #ffffff;
    }

    .sm-toolbar .form-control:focus,
    .sm-toolbar .form-select:focus {
        border-color: #1e4433;
        box-shadow: 0 0 0 3px rgb(233 214 171 / 45%);
    }

    .sm-quick-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        padding-bottom: 12px;
        margin-bottom: 12px;
        border-bottom: 1px dashed #e6decb;
    }

    .sm-filter-pill {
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

    .sm-filter-pill:hover {
        border-color: #1e4433;
        color: #1e4433;
        background: #f5efe2;
    }

    .sm-filter-pill.is-active {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
        box-shadow: 0 3px 10px rgb(30 68 51 / 18%);
    }

    .btn-sm-forest {
        background: #1e4433;
        color: #ffffff;
        border: 1.5px solid #1e4433;
        border-radius: 10px;
        font-weight: 600;
        font-size: 13px;
        transition: all .18s ease;
    }

    .btn-sm-forest:hover,
    .btn-sm-forest:focus-visible {
        background: #163527;
        border-color: #d9b574;
        color: #f9eed4;
    }

    .btn-sm-export {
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

    .btn-sm-export:hover {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
    }

    .sm-table thead th {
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

    .sm-table tbody td {
        padding-top: 12px;
        padding-bottom: 12px;
        border-bottom-color: #f2ece2;
    }

    .sm-type-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
        border: 1px solid transparent;
    }

    .sm-type-sale { background: #fdf3dc; color: #8a5609; border-color: #ecd29b; }
    .sm-type-purchase { background: #e7f5ee; color: #15623c; border-color: #c4e3d1; }
    .sm-type-return { background: #eaf0fa; color: #2c4a77; border-color: #cbd8ee; }
    .sm-type-adjustment { background: #f3eefa; color: #5b3d8a; border-color: #ddd0f0; }
    .sm-type-initial { background: #eef4f0; color: #2c5441; border-color: #d1e2d7; }
    .sm-type-deleted { background: #fef1f0; color: #b42318; border-color: #f5c3bf; }

    .sm-ref-link {
        font-size: 12px;
        color: #6b756f;
        text-decoration: none;
    }

    a.sm-ref-link:hover {
        color: #1e4433;
        text-decoration: underline;
    }

    .sm-delta {
        display: inline-flex;
        min-width: 44px;
        justify-content: center;
        padding: 3px 9px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 800;
    }

    .sm-delta-in { background: #e7f5ee; color: #157347; }
    .sm-delta-out { background: #fef1f0; color: #c4320a; }

    .sm-stock-flow {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 999px;
        background: #f4f1ea;
        border: 1px solid #e5dfd2;
        font-size: 12px;
        font-weight: 600;
        color: #3a463f;
        white-space: nowrap;
    }

    .sm-stock-flow i {
        font-size: 10px;
        color: #a39c8e;
    }

    .sm-user-avatar {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #e9f1ec;
        color: #1e4433;
        border: 1px solid #c7ddd0;
        font-size: 10.5px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sm-pagination .pagination { margin-bottom: 0; }
    .sm-pagination .page-link { color: #1e4433; border-color: #e3dcd0; }
    .sm-pagination .page-item.active .page-link {
        background-color: #1e4433;
        border-color: #1e4433;
        color: #ffffff;
    }
</style>
@endpush

@section('content')
@php
    $activeProduct = (string) ($filters['product_id'] ?? '');
    $activeType = (string) ($filters['movement_type'] ?? '');
    $activeFrom = (string) ($filters['date_from'] ?? '');
    $activeTo = (string) ($filters['date_to'] ?? '');

    $baseParams = array_filter([
        'product_id' => $activeProduct,
        'date_from' => $activeFrom,
        'date_to' => $activeTo,
    ], static fn (string $value): bool => $value !== '');

    $exportParams = array_filter(array_merge($baseParams, ['movement_type' => $activeType]), static fn (string $value): bool => $value !== '');

    $quickTypes = [
        ['type' => '', 'label' => __('dashboard.sm_quick_all'), 'icon' => 'fa-layer-group'],
        ['type' => \App\Models\StockMovement::TYPE_SALE, 'label' => $movementTypes[\App\Models\StockMovement::TYPE_SALE] ?? 'Sale', 'icon' => 'fa-cart-shopping'],
        ['type' => \App\Models\StockMovement::TYPE_PURCHASE, 'label' => $movementTypes[\App\Models\StockMovement::TYPE_PURCHASE] ?? 'Purchase', 'icon' => 'fa-truck-ramp-box'],
        ['type' => \App\Models\StockMovement::TYPE_RETURN, 'label' => $movementTypes[\App\Models\StockMovement::TYPE_RETURN] ?? 'Return', 'icon' => 'fa-rotate-left'],
        ['type' => \App\Models\StockMovement::TYPE_ADJUSTMENT, 'label' => $movementTypes[\App\Models\StockMovement::TYPE_ADJUSTMENT] ?? 'Adjustment', 'icon' => 'fa-sliders'],
    ];

    $typeStyles = [
        \App\Models\StockMovement::TYPE_SALE => ['class' => 'sm-type-sale', 'icon' => 'fa-cart-shopping'],
        \App\Models\StockMovement::TYPE_PURCHASE => ['class' => 'sm-type-purchase', 'icon' => 'fa-truck-ramp-box'],
        \App\Models\StockMovement::TYPE_RETURN => ['class' => 'sm-type-return', 'icon' => 'fa-rotate-left'],
        \App\Models\StockMovement::TYPE_ADJUSTMENT => ['class' => 'sm-type-adjustment', 'icon' => 'fa-sliders'],
        \App\Models\StockMovement::TYPE_INITIAL_STOCK => ['class' => 'sm-type-initial', 'icon' => 'fa-box'],
        \App\Models\StockMovement::TYPE_OPENING_BALANCE => ['class' => 'sm-type-initial', 'icon' => 'fa-flag'],
        \App\Models\StockMovement::TYPE_PRODUCT_DELETED => ['class' => 'sm-type-deleted', 'icon' => 'fa-trash-can'],
    ];

    $totalMovements = (int) ($movementKpis['total_movements'] ?? 0);
    $unitsIn = (int) ($movementKpis['units_in'] ?? 0);
    $unitsOut = (int) ($movementKpis['units_out'] ?? 0);
    $todayCount = (int) ($movementKpis['today_count'] ?? 0);
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">{{ __('dashboard.sm_heading') }}</h2>
        <p class="text-muted mb-0">{{ __('dashboard.sm_subtitle') }}</p>
    </div>
    <a href="{{ route('stock-movements.export', $exportParams) }}" class="btn-sm-export d-inline-flex align-items-center gap-2">
        <i class="fa-solid fa-file-csv" aria-hidden="true"></i>
        <span>{{ __('dashboard.sm_export_csv') }}</span>
    </a>
</div>

{{-- KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sm-kpi-card d-flex align-items-center gap-3">
            <div class="sm-kpi-icon" style="background: #e9f1ec; color: #1e4433;" aria-hidden="true">
                <i class="fa-solid fa-arrows-left-right"></i>
            </div>
            <div class="min-w-0">
                <div class="sm-kpi-label">{{ __('dashboard.sm_kpi_total') }}</div>
                <div class="sm-kpi-value mt-1">{{ number_format($totalMovements) }}</div>
                <div class="small text-muted mt-1">{{ __('dashboard.sm_kpi_total_sub') }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sm-kpi-card d-flex align-items-center gap-3">
            <div class="sm-kpi-icon" style="background: #e7f5ee; color: #157347;" aria-hidden="true">
                <i class="fa-solid fa-arrow-trend-up"></i>
            </div>
            <div class="min-w-0">
                <div class="sm-kpi-label">{{ __('dashboard.sm_kpi_in') }}</div>
                <div class="sm-kpi-value mt-1" style="color: #157347;">+{{ number_format($unitsIn) }}</div>
                <div class="small text-muted mt-1">{{ __('dashboard.sm_kpi_in_sub') }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sm-kpi-card d-flex align-items-center gap-3">
            <div class="sm-kpi-icon" style="background: #fef2f2; color: #c4320a;" aria-hidden="true">
                <i class="fa-solid fa-arrow-trend-down"></i>
            </div>
            <div class="min-w-0">
                <div class="sm-kpi-label">{{ __('dashboard.sm_kpi_out') }}</div>
                <div class="sm-kpi-value mt-1" style="color: #c4320a;">&minus;{{ number_format($unitsOut) }}</div>
                <div class="small text-muted mt-1">{{ __('dashboard.sm_kpi_out_sub') }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="sm-kpi-card d-flex align-items-center gap-3">
            <div class="sm-kpi-icon" style="background: #fdf3dc; color: #9a670f;" aria-hidden="true">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
            <div class="min-w-0">
                <div class="sm-kpi-label">{{ __('dashboard.sm_kpi_today') }}</div>
                <div class="sm-kpi-value mt-1">{{ number_format($todayCount) }}</div>
                <div class="small text-muted mt-1">{{ __('dashboard.sm_kpi_today_sub') }}</div>
            </div>
        </div>
    </div>
</div>

<section class="card sm-card border-0">
    <div class="card-body p-4">
        <form id="stockMovementFilterForm" action="{{ route('stock-movements.index') }}" method="GET" class="sm-toolbar mb-4">
            <div class="sm-quick-pills" role="group" aria-label="{{ __('dashboard.sm_movement_type') }}">
                @foreach ($quickTypes as $quick)
                    @php
                        $pillParams = $quick['type'] === '' ? $baseParams : array_merge($baseParams, ['movement_type' => $quick['type']]);
                    @endphp
                    <a href="{{ route('stock-movements.index', $pillParams) }}"
                       class="sm-filter-pill {{ $activeType === $quick['type'] ? 'is-active' : '' }}">
                        <i class="fa-solid {{ $quick['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $quick['label'] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-xl-4 col-md-6">
                    <label for="product_id" class="form-label small fw-semibold mb-1">{{ __('dashboard.sm_product') }}</label>
                    <select id="product_id" name="product_id" class="form-select form-select-sm js-sm-autosubmit">
                        <option value="">{{ __('dashboard.sm_all_products') }}</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected($activeProduct === (string) $product->id)>
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-xl-3 col-md-6">
                    <label for="movement_type" class="form-label small fw-semibold mb-1">{{ __('dashboard.sm_movement_type') }}</label>
                    <select id="movement_type" name="movement_type" class="form-select form-select-sm js-sm-autosubmit">
                        <option value="">{{ __('dashboard.sm_all_types') }}</option>
                        @foreach ($movementTypes as $type => $label)
                            <option value="{{ $type }}" @selected($activeType === $type)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-xl-2 col-sm-6">
                    <label for="date_from" class="form-label small fw-semibold mb-1">{{ __('dashboard.date_from') }}</label>
                    <input id="date_from" type="date" name="date_from" value="{{ $activeFrom }}" class="form-control form-control-sm">
                </div>
                <div class="col-xl-2 col-sm-6">
                    <label for="date_to" class="form-label small fw-semibold mb-1">{{ __('dashboard.date_to') }}</label>
                    <input id="date_to" type="date" name="date_to" value="{{ $activeTo }}" class="form-control form-control-sm">
                </div>
                <div class="col-xl-1 col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-sm-forest flex-grow-1" style="height: 33px;" title="{{ __('dashboard.filter') }}">
                        <i class="fa-solid fa-sliders d-none d-xl-inline" aria-hidden="true"></i>
                        <span class="d-xl-none">{{ __('dashboard.filter') }}</span>
                        <span class="visually-hidden d-none d-xl-inline">{{ __('dashboard.filter') }}</span>
                    </button>
                    <a href="{{ route('stock-movements.index') }}"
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
            <table class="table table-hover align-middle mb-0 sm-table">
                <thead>
                    <tr>
                        <th>{{ __('dashboard.sm_col_date') }}</th>
                        <th>{{ __('dashboard.sm_product') }}</th>
                        <th>{{ __('dashboard.sm_col_type_ref') }}</th>
                        <th class="text-center">{{ __('dashboard.sm_col_change') }}</th>
                        <th>{{ __('dashboard.sm_col_stock') }}</th>
                        <th>{{ __('dashboard.sm_col_reason') }}</th>
                        <th>{{ __('dashboard.sm_col_recorded_by') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        @php
                            $style = $typeStyles[$movement->movement_type] ?? ['class' => 'sm-type-initial', 'icon' => 'fa-circle'];
                            $typeLabel = $movementTypes[$movement->movement_type] ?? ucfirst(str_replace('_', ' ', (string) $movement->movement_type));
                            $isDeleted = $movement->movement_type === \App\Models\StockMovement::TYPE_PRODUCT_DELETED;
                            $productExists = $movement->product_id && $movement->product !== null;

                            $refType = (string) ($movement->reference_type ?? '');
                            $refId = $movement->reference_id;
                            $refLabel = null;
                            $refUrl = null;
                            if ($refType !== '' && $refId) {
                                $refLabel = match ($refType) {
                                    'sale' => __('dashboard.sm_ref_sale', ['id' => $refId]),
                                    'return' => __('dashboard.sm_ref_return', ['id' => $refId]),
                                    'purchase' => __('dashboard.sm_ref_purchase', ['id' => $refId]),
                                    'product' => __('dashboard.sm_ref_product', ['id' => $refId]),
                                    default => ucfirst($refType).' #'.$refId,
                                };
                                if ($refType === 'sale') {
                                    $refUrl = route('sales.show', $refId);
                                } elseif ($refType === 'product' && $productExists) {
                                    $refUrl = route('showroom.show', $refId);
                                }
                            }

                            $userName = trim((string) ($movement->user_name ?? ''));
                            $userWords = preg_split('/\s+/u', $userName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                            $userInitials = count($userWords) >= 2
                                ? mb_strtoupper(mb_substr($userWords[0], 0, 1).mb_substr($userWords[1], 0, 1))
                                : ($userName !== '' ? mb_strtoupper(mb_substr($userName, 0, 2)) : '—');
                            $delta = (int) $movement->quantity_delta;
                        @endphp
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-semibold small text-dark">{{ $movement->created_at?->format('Y-m-d') }}</div>
                                <div class="small text-muted"><i class="fa-regular fa-clock me-1" aria-hidden="true"></i>{{ $movement->created_at?->format('H:i') }}</div>
                            </td>
                            <td style="min-width: 200px;">
                                @if ($productExists)
                                    <a href="{{ route('showroom.show', $movement->product_id) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ $movement->product_name }}
                                    </a>
                                @else
                                    <div class="fw-semibold">{{ $movement->product_name }}</div>
                                @endif
                                @if ($isDeleted)
                                    <div class="small text-danger">{{ __('dashboard.sm_removed_from_catalog') }}</div>
                                @elseif ($movement->product_id)
                                    <div class="small text-muted">{{ __('dashboard.sm_product_ref', ['id' => $movement->product_id]) }}</div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <span class="sm-type-pill {{ $style['class'] }}">
                                    <i class="fa-solid {{ $style['icon'] }}" aria-hidden="true"></i>
                                    <span>{{ $typeLabel }}</span>
                                </span>
                                @if ($refLabel)
                                    <div class="mt-1">
                                        @if ($refUrl)
                                            <a href="{{ $refUrl }}" class="sm-ref-link">
                                                <i class="fa-solid fa-link me-1" aria-hidden="true"></i>{{ $refLabel }}
                                            </a>
                                        @else
                                            <span class="sm-ref-link">{{ $refLabel }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="sm-delta {{ $delta > 0 ? 'sm-delta-in' : 'sm-delta-out' }}">
                                    {{ $delta > 0 ? '+' : '' }}{{ number_format($delta) }}
                                </span>
                            </td>
                            <td>
                                <span class="sm-stock-flow">
                                    <span>{{ number_format((int) $movement->stock_before) }}</span>
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    <span class="fw-bold">{{ number_format((int) $movement->stock_after) }}</span>
                                </span>
                            </td>
                            <td class="small text-secondary" style="max-width: 260px;">
                                <div class="text-truncate" title="{{ $movement->reason }}">{{ $movement->reason ?: '—' }}</div>
                            </td>
                            <td class="text-nowrap">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="sm-user-avatar" aria-hidden="true">{{ $userInitials }}</span>
                                    <span class="small fw-medium">{{ $movement->user_name }}</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                                      style="width: 48px; height: 48px; background: #f4efe4; color: #1e4433;"
                                      aria-hidden="true">
                                    <i class="fa-solid fa-arrows-left-right"></i>
                                </span>
                                <div class="text-muted small">{{ __('dashboard.sm_no_movements') }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movements->total() > 0)
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                <div class="small text-muted">
                    {{ __('dashboard.showing_results', [
                        'from' => number_format((int) $movements->firstItem()),
                        'to' => number_format((int) $movements->lastItem()),
                        'total' => number_format($movements->total()),
                    ]) }}
                </div>
                <div class="sm-pagination">{{ $movements->links() }}</div>
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('stockMovementFilterForm');
    if (!form) return;
    form.querySelectorAll('.js-sm-autosubmit').forEach((select) => {
        select.addEventListener('change', () => form.submit());
    });
})();
</script>
@endpush

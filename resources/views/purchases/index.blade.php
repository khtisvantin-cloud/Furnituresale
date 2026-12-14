@extends('layouts.admin')

@section('page-title', __('dashboard.title_purchases'))

@push('styles')
<style>
    .pur-card {
        background: #ffffff;
        border: 1px solid #e7e1d6 !important;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgb(24 36 28 / 5%) !important;
    }

    .pur-card-header {
        background: #ffffff !important;
        border-bottom: 1px solid #f0ebe2;
        padding: 18px 22px;
        border-top-left-radius: 16px !important;
        border-top-right-radius: 16px !important;
    }

    .btn-pur-forest {
        background: #1e4433;
        color: #ffffff;
        border: 1.5px solid #1e4433;
        border-radius: 10px;
        padding: 8px 16px;
        font-weight: 600;
        font-size: 13.5px;
        text-decoration: none;
        transition: all .18s ease;
    }

    .btn-pur-forest:hover,
    .btn-pur-forest:focus-visible {
        background: #163527;
        border-color: #d9b574;
        color: #f9eed4;
    }

    .pur-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 24px;
        padding: 0 9px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        background: #eaf4ee;
        color: #1e4433;
        border: 1px solid #c7ddd0;
    }

    .pur-receipt-code {
        font-weight: 700;
        color: #1e4433;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <section class="card pur-card border-0">
        <div class="card-header pur-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                      style="width: 32px; height: 32px; background: #f4ead6; color: #1e4433;"
                      aria-hidden="true">
                    <i class="fa-solid fa-boxes-packing"></i>
                </span>
                <h2 class="h6 mb-0 fw-bold">{{ __('dashboard.pur_list_title') }}</h2>
                <span class="badge rounded-pill bg-light text-secondary border px-3 py-1 ms-1">
                    {{ __('dashboard.items_count', ['count' => number_format($purchases->total())]) }}
                </span>
            </div>
            <a href="{{ route('purchases.create') }}" class="btn btn-pur-forest btn-sm">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> {{ __('dashboard.pur_receive_btn') }}
            </a>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('dashboard.pur_col_receipt') }}</th>
                            <th>{{ __('dashboard.pur_col_date_received') }}</th>
                            <th>{{ __('dashboard.pur_col_supplier') }}</th>
                            <th>{{ __('dashboard.pur_col_reference') }}</th>
                            <th class="text-center">{{ __('dashboard.pur_col_items') }}</th>
                            <th class="text-end">{{ __('dashboard.pur_col_total_cost') }}</th>
                            <th>{{ __('dashboard.pur_col_received_by') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($purchases as $purchase)
                            <tr>
                                <td class="pur-receipt-code">PUR-{{ str_pad((string) $purchase->id, 6, '0', STR_PAD_LEFT) }}</td>
                                <td class="text-secondary small text-nowrap">{{ $purchase->received_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td class="fw-medium text-dark">{{ $purchase->supplier?->name ?? '—' }}</td>
                                <td class="text-secondary small">{{ $purchase->reference ?: '—' }}</td>
                                <td class="text-center">
                                    <span class="pur-count-pill">{{ $purchase->items_count }}</span>
                                </td>
                                <td class="text-end fw-semibold text-dark">${{ number_format((float) $purchase->total_amount, 2) }}</td>
                                <td class="text-secondary small">{{ $purchase->receiver?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">{{ __('dashboard.pur_empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $purchases->links() }}</div>
        </div>
    </section>
</div>
@endsection

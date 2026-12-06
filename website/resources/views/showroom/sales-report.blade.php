@extends('layouts.admin')

@section('page-title', 'Sales Report')

@push('styles')
<style>
    @media print {
        @page {
            size: landscape;
            margin: 12mm;
        }

        .sidebar, .main-content > header, .no-print, .pagination, .alert {
            display: none !important;
        }

        .app-shell { display: block !important; }
        .main-content { padding: 0 !important; }
        body { background: #fff !important; font-size: 12px; }
        .card { border: 1px solid #dee2e6 !important; box-shadow: none !important; }
    }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Sales report</h2>
        <p class="text-muted mb-0">Sales, payments, and outstanding balances for the selected dates.</p>
    </div>
    <div class="d-flex gap-2 no-print">
        <a href="{{ route('reports.sales.export', $dateRange) }}" class="btn btn-success">
            <i class="fa-solid fa-file-excel me-1"></i> Export to Excel
        </a>
        <button type="button" class="btn btn-outline-primary" onclick="window.print()">
            <i class="fa-solid fa-print me-1"></i> Print
        </button>
    </div>
</div>

<ul class="nav nav-tabs mb-4 no-print">
    <li class="nav-item">
        <a class="nav-link" href="{{ route('reports.index') }}">Inventory report</a>
    </li>
    <li class="nav-item">
        <a class="nav-link active" href="{{ route('reports.sales') }}" aria-current="page">Sales report</a>
    </li>
</ul>

<form action="{{ route('reports.sales') }}" method="GET" class="card border-0 shadow-sm mb-4 no-print">
    <div class="card-body row g-3 align-items-end">
        <div class="col-sm-4 col-lg-3">
            <label for="from" class="form-label">From</label>
            <input id="from" name="from" type="date" value="{{ $dateRange['from'] }}" class="form-control" required>
        </div>
        <div class="col-sm-4 col-lg-3">
            <label for="to" class="form-label">To</label>
            <input id="to" name="to" type="date" value="{{ $dateRange['to'] }}" class="form-control" required>
        </div>
        <div class="col-sm-4 col-lg-3">
            <button type="submit" class="btn btn-primary w-100">Apply dates</button>
        </div>
    </div>
</form>

@unless ($hasPaidAmount)
    <div class="alert alert-info">
        This database does not store payment amounts. Orders marked paid are counted as fully paid; other statuses are counted as unpaid.
    </div>
@endunless

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Sales</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format((int) $summary->total_orders) }}</div>
                <div class="small text-muted">orders in period</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Net sales</div>
                <div class="fs-3 fw-bold text-success">${{ number_format((float) $summary->net_sales, 2) }}</div>
                <div class="small text-muted">Returns: ${{ number_format((float) $summary->returned_amount, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Payments collected</div>
                <div class="fs-3 fw-bold text-info">${{ number_format((float) $summary->amount_collected, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Outstanding balance</div>
                <div class="fs-3 fw-bold text-danger">${{ number_format((float) $summary->balance_due, 2) }}</div>
            </div>
        </div>
    </div>
</div>

@php
    $salesChartValues = [
        ['label' => 'Net sales', 'value' => (float) $summary->net_sales, 'color' => '#198754'],
        ['label' => 'Payments collected', 'value' => (float) $summary->amount_collected, 'color' => '#0dcaf0'],
        ['label' => 'Outstanding balance', 'value' => (float) $summary->balance_due, 'color' => '#dc3545'],
        ['label' => 'Returns', 'value' => (float) $summary->returned_amount, 'color' => '#ffc107'],
    ];
    $maxSalesChartValue = max(1, ...array_column($salesChartValues, 'value'));
@endphp
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h3 class="h5 mb-0 fw-bold">Sales overview</h3>
    </div>
    <div class="card-body">
        @foreach ($salesChartValues as $chartValue)
            <div class="mb-3">
                <div class="d-flex justify-content-between gap-3 mb-1">
                    <span class="fw-semibold">{{ $chartValue['label'] }}</span>
                    <span class="text-muted text-nowrap">${{ number_format($chartValue['value'], 2) }}</span>
                </div>
                <div role="progressbar"
                    aria-label="{{ $chartValue['label'] }}"
                    aria-valuenow="{{ $chartValue['value'] }}"
                    aria-valuemin="0"
                    aria-valuemax="{{ $maxSalesChartValue }}"
                    style="height: 1.25rem; background-color: #e9ecef; border-radius: 999px; overflow: hidden">
                    <div style="width: {{ ($chartValue['value'] / $maxSalesChartValue) * 100 }}%; height: 100%; min-height: 1.25rem; background-color: {{ $chartValue['color'] }}; border-radius: 999px"></div>
                </div>
            </div>
        @endforeach
        <p class="small text-muted mb-0">{{ $dateRange['from'] }} to {{ $dateRange['to'] }}</p>
    </div>
</section>

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h3 class="h5 mb-0 fw-bold">Invoices</h3>
        <span class="text-muted small">{{ $dateRange['from'] }} to {{ $dateRange['to'] }}</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Invoice</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Cashier</th>
                        <th>Items</th>
                        <th>Returned</th>
                        <th>Net total</th>
                        <th>Net paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                @if ($canViewInvoices && (auth()->user()->hasRole('admin') || (int) $order->user_id === (int) auth()->id()))
                                    <a href="{{ route('sales.show', ['order' => $order->id]) }}" class="fw-semibold">
                                        INV-{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}
                                    </a>
                                @else
                                    <span class="fw-semibold">INV-{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</span>
                                @endif
                            </td>
                            <td>{{ $order->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>{{ $hasCustomerRelation ? ($order->customer?->name ?? $order->customer_name) : $order->customer_name }}</td>
                            <td>{{ $hasCashierRelation ? ($order->cashier?->name ?? '—') : '—' }}</td>
                            <td>{{ $order->items_count ?? 0 }}</td>
                            <td>${{ number_format((float) $order->report_returned_amount, 2) }}</td>
                            <td>${{ number_format((float) $order->report_net_total, 2) }}</td>
                            <td>${{ number_format((float) $order->report_amount_paid, 2) }}</td>
                            <td>${{ number_format((float) $order->report_balance_due, 2) }}</td>
                            <td>
                                @php($badge = ['paid' => 'success', 'partial' => 'warning', 'unpaid' => 'danger'][$order->status] ?? 'secondary')
                                <span class="badge bg-{{ $badge }}">{{ ucfirst($order->status) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">No sales found for these dates.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3 no-print">{{ $orders->links() }}</div>
    </div>
</section>
@endsection

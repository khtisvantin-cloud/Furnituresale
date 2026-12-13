@extends('layouts.admin')

@section('page-title', 'Receipt')

@push('styles')
<style>
    @page {
        size: auto;
        margin: 3mm;
    }

    @media print {
        html,
        body {
            width: 74mm !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        .sidebar,
        .main-content > header,
        .no-print,
        .alert {
            display: none !important;
        }

        .app-shell {
            display: block !important;
            min-height: 0 !important;
            width: 74mm !important;
        }

        .main-content {
            width: 74mm !important;
            max-width: 74mm !important;
            min-width: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        #receipt {
            width: 74mm !important;
            max-width: 74mm !important;
            margin: 0 !important;
            border: 0 !important;
            box-shadow: none !important;
            font-family: monospace;
        }

        #receipt .card-body {
            padding: 0 !important;
        }

        #receipt .table-responsive {
            overflow: visible !important;
        }

        #receipt .table {
            width: 100%;
            table-layout: fixed;
        }

        #receipt .table th,
        #receipt .table td {
            padding: 3px 1px !important;
            font-size: 10px !important;
            vertical-align: top !important;
        }

        #receipt .receipt-item-name {
            overflow-wrap: anywhere;
        }

        #receipt .receipt-item-details,
        #receipt .receipt-meta,
        #receipt .receipt-footer {
            font-size: 9px !important;
        }

        #receipt .receipt-logo {
            max-width: 35mm !important;
            max-height: 18mm !important;
        }

        #receipt .receipt-divider {
            border-color: #000 !important;
            border-style: dashed !important;
        }

        #receipt .badge {
            color: #000 !important;
            background: transparent !important;
            border: 1px solid #000 !important;
        }
    }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to sales
    </a>
    <div class="text-end">
        @can('recordReturn', $order)
            @if ($hasReturnableItems && ! in_array($order->status, ['cancelled', 'returned'], true))
                <a href="{{ route('sales.returns.create', $order) }}" class="btn btn-outline-danger btn-sm me-2">
                    <i class="fa-solid fa-rotate-left me-1"></i> Return items
                </a>
            @endif
        @endcan
        <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.print()">
            <i class="fa-solid fa-print me-1"></i> Print receipt
        </button>
        <div class="small text-muted mt-1">Select 80mm thermal paper in print settings.</div>
    </div>
</div>

<section id="receipt" class="card border-0 shadow-sm">
    <div class="card-body p-3">
        <div class="text-center mb-2">
            @if (config('store.logo'))
                <div class="mb-2">
                    <img src="{{ asset(config('store.logo')) }}" alt="{{ config('store.name') }}"
                         class="receipt-logo" style="width: 190px; max-width: 100%; max-height: 84px; object-fit: contain;">
                </div>
            @endif
            <h2 class="h5 fw-bold mb-0" style="color: #17221b;">{{ config('store.name', 'FurnitureStore') }}</h2>
            @if (config('store.phone'))
                <div class="receipt-meta text-muted small">{{ config('store.phone') }}</div>
            @endif
            @if (config('store.address'))
                <div class="receipt-meta text-muted small">{{ config('store.address') }}</div>
            @endif
            <div class="receipt-meta fw-semibold mt-1">SALES RECEIPT</div>
            <div class="receipt-meta">INV-{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</div>
            <div class="receipt-meta text-muted small">{{ $order->created_at?->format('Y-m-d H:i') ?? '—' }}</div>
            <div class="receipt-meta">Served by: {{ $order->cashier?->name ?? '—' }}</div>
            <span class="badge bg-{{ $order->status === 'paid' ? 'success' : ($order->status === 'partial' ? 'warning text-dark' : 'danger') }} mt-1">
                {{ ucfirst($order->status) }}
            </span>
        </div>

        <hr class="receipt-divider my-2">

        <div class="receipt-meta small mb-2">
            Customer: {{ $order->customer?->name ?? $order->customer_name }}
        </div>

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-2">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>
                                <div class="receipt-item-name">{{ $item->product?->name ?? 'Product unavailable' }}</div>
                                <div class="receipt-item-details text-muted">${{ number_format((float) $item->price, 2) }} each</div>
                            </td>
                            <td class="text-end text-nowrap">{{ $item->quantity }}</td>
                            <td class="text-end fw-semibold text-nowrap">${{ number_format((float) $item->price * $item->quantity, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <hr class="receipt-divider my-2">

        <div class="receipt-meta">
            <div class="d-flex justify-content-between">
                <span class="text-muted">Original total</span>
                <strong>${{ number_format((float) $order->total_amount, 2) }}</strong>
            </div>
            @if ($order->returnedAmountCents() > 0)
                <div class="d-flex justify-content-between text-danger">
                    <span>Returned</span>
                    <span>-${{ number_format((float) $order->returnedAmount(), 2) }}</span>
                </div>
            @endif
            <div class="d-flex justify-content-between">
                <span class="text-muted">Net total</span>
                <strong>${{ number_format((float) $order->netTotal(), 2) }}</strong>
            </div>
            <div class="d-flex justify-content-between">
                <span class="text-muted">Paid</span>
                <span>${{ number_format((float) $order->amount_paid, 2) }}</span>
            </div>
            <div class="d-flex justify-content-between fw-bold {{ $order->balanceDueCents() > 0 ? 'text-danger' : 'text-dark' }}">
                <span>Balance due</span>
                <span>${{ number_format((float) $order->balanceDue(), 2) }}</span>
            </div>
        </div>

        @if ($order->payments->isNotEmpty())
            <hr class="receipt-divider my-2">
            <div class="receipt-meta">
                <div class="fw-semibold small mb-1">Payment method: {{ str_replace('_', ' ', ucfirst($order->payment_method)) }}</div>
                <div class="small text-muted fw-semibold mb-1">Payments</div>
                @foreach ($order->payments as $payment)
                    <div class="d-flex justify-content-between receipt-meta small text-muted">
                        <span>{{ (float) $payment->amount < 0 ? 'Refund: ' : '' }}{{ str_replace('_', ' ', ucfirst($payment->payment_method)) }}{{ $payment->paid_at ? ' - '.$payment->paid_at->format('H:i') : '' }}</span>
                        <span class="fw-medium text-dark">{{ (float) $payment->amount < 0 ? '-' : '' }}${{ number_format(abs((float) $payment->amount), 2) }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <hr class="receipt-divider my-2">

        <div class="text-center receipt-footer">
            Thank you for shopping with us!
        </div>
    </div>
</section>

@if ($order->returns->isNotEmpty())
    <section class="card border-0 shadow-sm mt-4 no-print">
        <div class="card-header bg-white py-3">
            <h2 class="h5 mb-0 fw-bold">Return history</h2>
        </div>
        <div class="card-body">
            @foreach ($order->returns as $orderReturn)
                <div class="{{ $loop->last ? '' : 'border-bottom mb-3 pb-3' }}">
                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                        <div>
                            <strong>{{ $orderReturn->returned_at->format('Y-m-d H:i') }}</strong>
                            <span class="text-muted">by {{ $orderReturn->processor?->name ?? '—' }}</span>
                        </div>
                        <div class="text-end">
                            <span>Returned: ${{ number_format((float) $orderReturn->returned_amount, 2) }}</span>
                            <span class="ms-2">Refund: ${{ number_format((float) $orderReturn->refund_amount, 2) }}</span>
                            @if ($orderReturn->refund_method)
                                <span class="ms-2">via {{ str_replace('_', ' ', ucfirst($orderReturn->refund_method)) }}</span>
                            @endif
                        </div>
                    </div>
                    <p class="mb-2"><strong>Reason:</strong> {{ $orderReturn->reason }}</p>
                    <ul class="mb-0">
                        @foreach ($orderReturn->items as $returnedItem)
                            <li>
                                {{ $returnedItem->orderItem?->product?->name ?? 'Product unavailable' }}
                                — {{ $returnedItem->quantity }} returned,
                                {{ $returnedItem->restock_quantity }} restocked
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>
@endif

@can('recordPayment', $order)
@if ($order->balanceDueCents() > 0 && ! in_array($order->status, ['cancelled', 'returned'], true))
    <section class="card border-0 shadow-sm mt-4 no-print">
        <div class="card-header bg-white py-3"><h2 class="h5 mb-0 fw-bold">Record a payment</h2></div>
        <div class="card-body">
            <form action="{{ route('sales.payments.store', $order) }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label for="amount" class="form-label">Amount (USD)</label>
                    <input id="amount" name="amount" type="number" min="0.01" max="99999999.99" step="0.01" class="form-control" value="{{ old('amount') }}" required>
                </div>
                <div class="col-md-4">
                    <label for="payment_method" class="form-label">Method</label>
                    <select id="payment_method" name="payment_method" class="form-select" required>
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="bank_transfer">Bank transfer</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="reference" class="form-label">Reference (optional)</label>
                    <input id="reference" name="reference" maxlength="255" class="form-control" value="{{ old('reference') }}">
                </div>
                <div class="col-12"><button type="submit" class="btn btn-primary">Record payment</button></div>
            </form>
        </div>
    </section>
@endif
@endcan
@endsection

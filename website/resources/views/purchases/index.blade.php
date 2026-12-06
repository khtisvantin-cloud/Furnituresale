@extends('layouts.admin')

@section('page-title', 'Purchases')

@section('content')
<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h5 mb-0 fw-bold">Supplier purchases and stock receipts</h2>
        <a href="{{ route('purchases.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus me-1"></i> Receive purchase
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Receipt</th><th>Date received</th><th>Supplier</th><th>Reference</th><th>Items</th><th>Total cost</th><th>Received by</th></tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td class="fw-semibold">PUR-{{ str_pad((string) $purchase->id, 6, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $purchase->received_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>{{ $purchase->supplier?->name ?? '—' }}</td>
                            <td>{{ $purchase->reference ?: '—' }}</td>
                            <td>{{ $purchase->items_count }}</td>
                            <td>${{ number_format((float) $purchase->total_amount, 2) }}</td>
                            <td>{{ $purchase->receiver?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No purchases received yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $purchases->links() }}</div>
    </div>
</section>
@endsection

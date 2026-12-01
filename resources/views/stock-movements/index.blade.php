@extends('layouts.admin')

@section('page-title', 'Stock movements')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Stock movement history</h2>
        <p class="text-muted mb-0">Track inventory changes, who made them, and why.</p>
    </div>
</div>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form action="{{ route('stock-movements.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="product_id" class="form-label">Product</label>
                <select id="product_id" name="product_id" class="form-select">
                    <option value="">All products</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected(($filters['product_id'] ?? '') == $product->id)>
                            {{ $product->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label for="movement_type" class="form-label">Movement type</label>
                <select id="movement_type" name="movement_type" class="form-select">
                    <option value="">All movement types</option>
                    @foreach ($movementTypes as $type => $label)
                        <option value="{{ $type }}" @selected(($filters['movement_type'] ?? '') === $type)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                <a href="{{ route('stock-movements.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</section>

<section class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Type / reference</th>
                        <th class="text-end">Change</th>
                        <th>Stock</th>
                        <th>Reason</th>
                        <th>Recorded by</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="text-nowrap">{{ $movement->created_at->format('Y-m-d H:i:s') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $movement->product_name }}</div>
                                @if ($movement->movement_type === \App\Models\StockMovement::TYPE_PRODUCT_DELETED)
                                    <div class="small text-muted">Removed from catalog</div>
                                @elseif ($movement->product_id)
                                    <div class="small text-muted">Product #{{ $movement->product_id }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $movementTypes[$movement->movement_type] ?? ucfirst(str_replace('_', ' ', $movement->movement_type)) }}</div>
                                @if ($movement->reference_type && $movement->reference_id)
                                    <div class="small text-muted">{{ ucfirst($movement->reference_type) }} #{{ $movement->reference_id }}</div>
                                @endif
                            </td>
                            <td class="text-end {{ $movement->quantity_delta > 0 ? 'text-success' : 'text-danger' }}">
                                <strong>{{ $movement->quantity_delta > 0 ? '+' : '' }}{{ number_format($movement->quantity_delta) }}</strong>
                            </td>
                            <td class="text-nowrap">
                                {{ number_format($movement->stock_before) }} &rarr; {{ number_format($movement->stock_after) }}
                            </td>
                            <td>{{ $movement->reason ?: '—' }}</td>
                            <td>{{ $movement->user_name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No stock movements found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $movements->links() }}</div>
    </div>
</section>
@endsection

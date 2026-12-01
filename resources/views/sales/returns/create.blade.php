@extends('layouts.admin')

@section('page-title', 'Return items')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Return items</h2>
        <p class="text-muted mb-0">
            Invoice INV-{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}.
            Returned value reduces any balance due first; only the remaining amount is refunded.
        </p>
    </div>
    <a href="{{ route('sales.show', $order) }}" class="btn btn-outline-secondary">Back to invoice</a>
</div>

<section class="card border-0 shadow-sm">
    <div class="card-body">
        @if ($returnableItems->isEmpty())
            <div class="alert alert-info mb-0">All items on this invoice have already been returned.</div>
        @else
            <form action="{{ route('sales.returns.store', $order) }}" method="POST">
                @csrf
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Unit price</th>
                                <th>Available to return</th>
                                <th>Return quantity</th>
                                <th>Resellable quantity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($returnableItems as $line)
                                @php($item = $line['item'])
                                <tr>
                                    <td>
                                        <input type="hidden" name="items[{{ $item->id }}][order_item_id]" value="{{ $item->id }}">
                                        {{ $item->product?->name ?? 'Product unavailable' }}
                                    </td>
                                    <td>${{ number_format((float) $item->price, 2) }}</td>
                                    <td>{{ $line['remaining_quantity'] }}</td>
                                    <td>
                                        <input type="number" name="items[{{ $item->id }}][quantity]"
                                               min="0" max="{{ $line['remaining_quantity'] }}" step="1"
                                               value="{{ old('items.'.$item->id.'.quantity', 0) }}"
                                               class="form-control" aria-label="Return quantity for {{ $item->product?->name ?? 'product' }}">
                                    </td>
                                    <td>
                                        <input type="number" name="items[{{ $item->id }}][restock_quantity]"
                                               min="0" max="{{ $line['remaining_quantity'] }}" step="1"
                                               value="{{ old('items.'.$item->id.'.restock_quantity', 0) }}"
                                               class="form-control" aria-label="Resellable quantity for {{ $item->product?->name ?? 'product' }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @error('items')
                    <div class="text-danger small mb-3">{{ $message }}</div>
                @enderror

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="reason" class="form-label">Reason for return</label>
                        <textarea id="reason" name="reason" rows="3" maxlength="2000"
                                  class="form-control" required>{{ old('reason') }}</textarea>
                        @error('reason')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="refund_method" class="form-label">Refund method</label>
                        <select id="refund_method" name="refund_method" class="form-select" required>
                            <option value="cash" @selected(old('refund_method', $order->payment_method) === 'cash')>Cash</option>
                            <option value="card" @selected(old('refund_method', $order->payment_method) === 'card')>Card</option>
                            <option value="bank_transfer" @selected(old('refund_method', $order->payment_method) === 'bank_transfer')>Bank transfer</option>
                        </select>
                        @error('refund_method')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-text mt-3">
                    Enter only the returned quantity that is still in sellable condition under “Resellable quantity”.
                    This amount cannot exceed the return quantity. Refunds are limited to money already paid.
                </div>

                <button type="submit" class="btn btn-danger mt-3">Process return</button>
            </form>
        @endif
    </div>
</section>
@endsection

@extends('layouts.admin')

@section('page-title', 'Cashier Shift')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Cashier shift</h2>
        <p class="text-muted mb-0">Open a shift, track cash received, and reconcile your drawer when closing.</p>
    </div>
    <a href="{{ route('showroom.index') }}" class="btn btn-outline-secondary">Back to dashboard</a>
</div>

@if ($activeShift)
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="h5 mb-0 fw-bold">Active shift</h3>
            <span class="badge bg-success">Open since {{ $activeShift->opened_at->format('Y-m-d H:i:s') }}</span>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-sm-4">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Opening cash</div>
                        <div class="fs-4 fw-bold">${{ number_format((float) $activeShift->opening_cash, 2) }}</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Net cash movement</div>
                        <div class="fs-4 fw-bold text-success">${{ number_format((float) $cashReceived, 2) }}</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Expected drawer cash</div>
                        <div class="fs-4 fw-bold text-primary">${{ number_format((float) $expectedCash, 2) }}</div>
                    </div>
                </div>
            </div>

            <form action="{{ route('cashier.shifts.close', $activeShift) }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label for="counted_cash" class="form-label">Cash counted at closing</label>
                    <input id="counted_cash" name="counted_cash" type="number" min="0" step="0.01"
                           value="{{ old('counted_cash') }}" class="form-control" required>
                    @error('counted_cash')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-8">
                    <label for="discrepancy_note" class="form-label">
                        Reason for difference <span class="text-muted">(required if cash does not match)</span>
                    </label>
                    <textarea id="discrepancy_note" name="discrepancy_note" rows="2" maxlength="1000"
                              class="form-control">{{ old('discrepancy_note') }}</textarea>
                    @error('discrepancy_note')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-danger">Close and reconcile shift</button>
                </div>
            </form>
        </div>
    </section>
@else
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h3 class="h5 mb-0 fw-bold">Open a shift</h3>
        </div>
        <div class="card-body">
            <p class="text-muted">Enter the cash already in your drawer. Sales and payment collection require an open shift.</p>
            <form action="{{ route('cashier.shifts.store') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label for="opening_cash" class="form-label">Opening cash</label>
                    <input id="opening_cash" name="opening_cash" type="number" min="0" step="0.01"
                           value="{{ old('opening_cash', '0.00') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary">Open cashier shift</button>
                </div>
            </form>
        </div>
    </section>
@endif

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h3 class="h5 mb-0 fw-bold">Previous shifts</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Opened</th>
                        <th>Closed</th>
                        <th>Opening cash</th>
                        <th>Net cash movement</th>
                        <th>Expected</th>
                        <th>Counted</th>
                        <th>Difference</th>
                        <th>Difference note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shiftHistory as $shift)
                        <tr>
                            <td>{{ $shift->opened_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $shift->closed_at->format('Y-m-d H:i') }}</td>
                            <td>${{ number_format((float) $shift->opening_cash, 2) }}</td>
                            <td>${{ number_format((float) $shift->cash_received, 2) }}</td>
                            <td>${{ number_format((float) $shift->expected_cash, 2) }}</td>
                            <td>${{ number_format((float) $shift->counted_cash, 2) }}</td>
                            <td>
                                @php($differenceClass = (float) $shift->difference === 0.0 ? 'success' : ((float) $shift->difference < 0 ? 'danger' : 'warning text-dark'))
                                <span class="badge bg-{{ $differenceClass }}">
                                    ${{ number_format((float) $shift->difference, 2) }}
                                </span>
                            </td>
                            <td>{{ $shift->discrepancy_note ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No completed shifts yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $shiftHistory->links() }}</div>
    </div>
</section>
@endsection

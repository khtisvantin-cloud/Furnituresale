@extends('layouts.admin')

@section('page-title', 'Suppliers')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0 fw-bold">{{ isset($supplier) ? 'Edit supplier' : 'Add supplier' }}</h2>
                @isset($supplier)
                    <a href="{{ route('suppliers.index') }}" class="btn btn-sm btn-outline-secondary">Cancel</a>
                @endisset
            </div>
            <div class="card-body">
                <form action="{{ isset($supplier) ? route('suppliers.update', $supplier) : route('suppliers.store') }}" method="POST">
                    @csrf
                    @isset($supplier)
                        @method('PUT')
                    @endisset
                    <div class="mb-3">
                        <label for="name" class="form-label">Company name</label>
                        <input id="name" name="name" value="{{ old('name', $supplier->name ?? '') }}" maxlength="255" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="contact_name" class="form-label">Contact person</label>
                        <input id="contact_name" name="contact_name" value="{{ old('contact_name', $supplier->contact_name ?? '') }}" maxlength="255" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input id="phone" name="phone" value="{{ old('phone', $supplier->phone ?? '') }}" maxlength="50" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $supplier->email ?? '') }}" maxlength="255" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea id="address" name="address" rows="2" maxlength="2000" class="form-control">{{ old('address', $supplier->address ?? '') }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="2000" class="form-control">{{ old('notes', $supplier->notes ?? '') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">{{ isset($supplier) ? 'Save changes' : 'Add supplier' }}</button>
                </form>
            </div>
        </section>
    </div>

    <div class="col-lg-8">
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3"><h2 class="h5 mb-0 fw-bold">Supplier directory</h2></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Company</th><th>Contact</th><th>Address</th><th>Purchases</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($suppliers as $record)
                                <tr>
                                    <td class="fw-semibold">{{ $record->name }}</td>
                                    <td>
                                        @if ($record->contact_name)<div>{{ $record->contact_name }}</div>@endif
                                        @if ($record->phone)<div>{{ $record->phone }}</div>@endif
                                        @if ($record->email)<div class="small text-muted">{{ $record->email }}</div>@endif
                                        @if (!$record->contact_name && !$record->phone && !$record->email)<span class="text-muted">—</span>@endif
                                    </td>
                                    <td>{{ $record->address ?: '—' }}</td>
                                    <td><span class="badge bg-secondary">{{ $record->purchases_count }}</span></td>
                                    <td class="text-end"><a href="{{ route('suppliers.edit', $record) }}" class="btn btn-sm btn-outline-primary">Edit</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No suppliers saved yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $suppliers->links() }}</div>
            </div>
        </section>
    </div>
</div>
@endsection

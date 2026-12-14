@extends('layouts.admin')

@section('page-title', __('dashboard.title_suppliers'))

@push('styles')
<style>
    .sup-card {
        background: #ffffff;
        border: 1px solid #e7e1d6 !important;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgb(24 36 28 / 5%) !important;
    }

    .sup-card-header {
        background: #ffffff !important;
        border-bottom: 1px solid #f0ebe2;
        padding: 18px 22px;
        border-top-left-radius: 16px !important;
        border-top-right-radius: 16px !important;
    }

    .btn-sup-forest {
        background: #1e4433;
        color: #ffffff;
        border: 1.5px solid #1e4433;
        border-radius: 10px;
        padding: 10px 18px;
        font-weight: 600;
        font-size: 13.5px;
        transition: all .18s ease;
    }

    .btn-sup-forest:hover,
    .btn-sup-forest:focus-visible {
        background: #163527;
        border-color: #d9b574;
        color: #f9eed4;
    }

    .sup-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 30px;
        height: 24px;
        padding: 0 9px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        background: #eaf4ee;
        color: #1e4433;
        border: 1px solid #c7ddd0;
    }

    .btn-sup-edit {
        background: #f9f2e3;
        color: #1e4433;
        border: 1px solid #dec798;
        border-radius: 8px;
        font-weight: 600;
        font-size: 12.5px;
        padding: 4px 12px;
        text-decoration: none;
        transition: all .15s ease;
    }

    .btn-sup-edit:hover {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <div class="row g-4">
        <div class="col-lg-4">
            <section class="card sup-card border-0">
                <div class="card-header sup-card-header d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                              style="width: 32px; height: 32px; background: #f4ead6; color: #1e4433;"
                              aria-hidden="true">
                            <i class="fa-solid {{ isset($supplier) ? 'fa-pen' : 'fa-truck-field' }}"></i>
                        </span>
                        <h2 class="h6 mb-0 fw-bold">{{ isset($supplier) ? __('dashboard.sup_edit_title') : __('dashboard.sup_add_title') }}</h2>
                    </div>
                    @isset($supplier)
                        <a href="{{ route('suppliers.index') }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px;">
                            {{ __('dashboard.cancel') }}
                        </a>
                    @endisset
                </div>
                <div class="card-body p-4">
                    <form action="{{ isset($supplier) ? route('suppliers.update', $supplier) : route('suppliers.store') }}" method="POST">
                        @csrf
                        @isset($supplier)
                            @method('PUT')
                        @endisset

                        <div class="mb-3">
                            <label for="name" class="form-label small fw-semibold">{{ __('dashboard.sup_company_name') }}</label>
                            <input id="name" name="name" value="{{ old('name', $supplier->name ?? '') }}" maxlength="255"
                                   class="form-control @error('name') is-invalid @enderror"
                                   placeholder="{{ __('dashboard.sup_company_placeholder') }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="contact_name" class="form-label small fw-semibold">{{ __('dashboard.sup_contact_person') }}</label>
                            <input id="contact_name" name="contact_name" value="{{ old('contact_name', $supplier->contact_name ?? '') }}" maxlength="255"
                                   class="form-control @error('contact_name') is-invalid @enderror"
                                   placeholder="{{ __('dashboard.sup_contact_placeholder') }}">
                            @error('contact_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label small fw-semibold">{{ __('dashboard.sup_phone') }}</label>
                            <input id="phone" name="phone" value="{{ old('phone', $supplier->phone ?? '') }}" maxlength="50"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   placeholder="{{ __('dashboard.sup_phone_placeholder') }}">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">{{ __('dashboard.sup_email') }}</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $supplier->email ?? '') }}" maxlength="255"
                                   class="form-control @error('email') is-invalid @enderror"
                                   placeholder="{{ __('dashboard.sup_email_placeholder') }}">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label small fw-semibold">{{ __('dashboard.sup_address') }}</label>
                            <textarea id="address" name="address" rows="2" maxlength="2000"
                                      class="form-control @error('address') is-invalid @enderror"
                                      placeholder="{{ __('dashboard.sup_address_placeholder') }}">{{ old('address', $supplier->address ?? '') }}</textarea>
                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label small fw-semibold">{{ __('dashboard.sup_notes') }}</label>
                            <textarea id="notes" name="notes" rows="2" maxlength="2000"
                                      class="form-control @error('notes') is-invalid @enderror"
                                      placeholder="{{ __('dashboard.sup_notes_placeholder') }}">{{ old('notes', $supplier->notes ?? '') }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <button type="submit" class="btn btn-sup-forest w-100">
                            <i class="fa-solid {{ isset($supplier) ? 'fa-floppy-disk' : 'fa-plus' }} me-1" aria-hidden="true"></i>
                            {{ isset($supplier) ? __('dashboard.sup_save_changes_btn') : __('dashboard.sup_add_btn') }}
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-8">
            <section class="card sup-card border-0">
                <div class="card-header sup-card-header d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                              style="width: 32px; height: 32px; background: #f4ead6; color: #1e4433;"
                              aria-hidden="true">
                            <i class="fa-solid fa-building"></i>
                        </span>
                        <h2 class="h6 mb-0 fw-bold">{{ __('dashboard.sup_directory_title') }}</h2>
                    </div>
                    <span class="badge rounded-pill bg-light text-secondary border px-3 py-1">
                        {{ __('dashboard.items_count', ['count' => number_format($suppliers->total())]) }}
                    </span>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('dashboard.sup_col_company') }}</th>
                                    <th>{{ __('dashboard.sup_col_contact') }}</th>
                                    <th>{{ __('dashboard.sup_col_address') }}</th>
                                    <th class="text-center">{{ __('dashboard.sup_col_purchases') }}</th>
                                    <th class="text-end">{{ __('dashboard.sup_col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($suppliers as $record)
                                    <tr>
                                        <td class="fw-semibold text-dark">{{ $record->name }}</td>
                                        <td>
                                            @if ($record->contact_name)<div class="fw-medium">{{ $record->contact_name }}</div>@endif
                                            @if ($record->phone)<div class="small text-dark">{{ $record->phone }}</div>@endif
                                            @if ($record->email)<div class="small text-muted">{{ $record->email }}</div>@endif
                                            @if (!$record->contact_name && !$record->phone && !$record->email)<span class="text-muted">—</span>@endif
                                        </td>
                                        <td class="text-secondary small">{{ $record->address ?: '—' }}</td>
                                        <td class="text-center">
                                            <span class="sup-count-pill">{{ $record->purchases_count }}</span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('suppliers.edit', $record) }}" class="btn btn-sm btn-sup-edit">
                                                {{ __('dashboard.customer_edit') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">{{ __('dashboard.sup_empty') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $suppliers->links() }}</div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

@extends('layouts.admin')

@section('page-title', __('dashboard.title_customers'))

@push('styles')
<style>
    .customer-card {
        background: #ffffff;
        border: 1px solid #e7e1d6 !important;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgb(24 36 28 / 5%) !important;
    }

    .customer-card-header {
        background: #ffffff !important;
        border-bottom: 1px solid #f0ebe2;
        padding: 20px 24px;
        border-top-left-radius: 16px !important;
        border-top-right-radius: 16px !important;
    }

    .customer-card-body {
        padding: 24px;
    }

    .btn-forest-brand {
        background: #1e4433;
        color: #ffffff;
        border: 1.5px solid #1e4433;
        border-radius: 10px;
        padding: 11px 18px;
        font-weight: 600;
        font-size: 14px;
        transition: background-color .18s ease, border-color .18s ease, color .18s ease, box-shadow .18s ease, transform .18s ease;
    }

    .btn-forest-brand:hover,
    .btn-forest-brand:focus-visible {
        background: #163527;
        border-color: #d9b574;
        color: #f9eed4;
        box-shadow: 0 6px 18px rgb(30 68 51 / 22%), 0 0 0 3px rgb(233 214 171 / 42%);
        transform: translateY(-1px);
    }

    .btn-forest-brand:active {
        transform: translateY(0);
    }

    .btn-forest-outline {
        background: #ffffff;
        color: #1e4433;
        border: 1px solid #cad4ce;
        border-radius: 8px;
        font-weight: 600;
        font-size: 12.5px;
        padding: 5px 10px;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }

    .btn-forest-outline:hover {
        background: #f4ead6;
        border-color: #d4b06a;
        color: #153124;
    }

    .btn-export-brand {
        background: #f8f2e4;
        color: #1e4433;
        border: 1px solid #dec99c;
        border-radius: 9px;
        font-weight: 600;
        font-size: 12.5px;
        padding: 6px 13px;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }

    .btn-export-brand:hover {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
    }

    .btn-customer-action {
        padding: 5px 9px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.25;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .btn-customer-history {
        background: #f4f7f5;
        color: #1e4433;
        border: 1px solid #d4dfd8;
    }

    .btn-customer-history:hover {
        background: #e5efe9;
        border-color: #1e4433;
        color: #143023;
    }

    .btn-customer-delete {
        background: #fff6f5;
        color: #b42318;
        border: 1px solid #f2c8c4;
    }

    .btn-customer-delete:hover {
        background: #b42318;
        border-color: #b42318;
        color: #ffffff;
    }

    .customer-form .form-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #2f3b34;
        margin-bottom: 6px;
    }

    .customer-form .form-control,
    .customer-form .form-select,
    .customer-toolbar .form-control,
    .customer-toolbar .form-select {
        border-color: #ddd7cb;
        border-radius: 10px;
        font-size: 13.5px;
        background: #fff;
    }

    .customer-form .form-control,
    .customer-form .form-select {
        padding: 10px 13px;
    }

    .customer-form .form-control:focus,
    .customer-form .form-select:focus,
    .customer-toolbar .form-control:focus,
    .customer-toolbar .form-select:focus {
        border-color: #1e4433;
        box-shadow: 0 0 0 3px rgb(233 214 171 / 45%);
    }

    .customer-toolbar {
        background: #faf7f1;
        border: 1px solid #ece5d8;
        border-radius: 12px;
        padding: 14px;
    }

    .badge-customer-vip {
        background: #f8ebd0;
        color: #8a5609;
        border: 1px solid #e6cb93;
    }

    .badge-customer-wholesale {
        background: #e6f1ec;
        color: #1b4b36;
        border: 1px solid #c3ddd0;
    }

    .badge-customer-corporate {
        background: #eaeef5;
        color: #2c4364;
        border: 1px solid #ced8e8;
    }

    .badge-customer-regular {
        background: #eef4f0;
        color: #2c5441;
        border: 1px solid #d1e2d7;
    }

    .badge-customer-walkin {
        background: #f4f2ed;
        color: #5d645f;
        border: 1px solid #e2ddd3;
    }

    .balance-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }

    .balance-badge-due {
        background: #fef2f2;
        color: #b42318;
        border: 1px solid #f7c5c0;
    }

    .balance-badge-clear {
        background: #eef6f1;
        color: #2e6a4b;
        border: 1px solid #d3e7db;
        font-weight: 600;
    }

    .customer-link-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
        background: #f7f1e3;
        color: #1e4433;
        border: 1px solid #e6d7b8;
        transition: background-color .15s ease, border-color .15s ease;
    }

    .customer-link-pill:hover {
        background: #ecdcb9;
        border-color: #d6b676;
        color: #143023;
    }

    .customer-directory-table thead th {
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #5c6860;
        background: #faf8f4;
        border-bottom: 1px solid #ebe4d8;
        padding-top: 11px;
        padding-bottom: 11px;
    }

    .customer-pagination-links .pagination {
        margin-bottom: 0;
    }

    .customer-pagination-links .page-link {
        color: #1e4433;
        border-color: #e3dcd0;
    }

    .customer-pagination-links .page-item.active .page-link {
        background-color: #1e4433;
        border-color: #1e4433;
        color: #ffffff;
    }

    .directory-loading {
        opacity: .55;
        pointer-events: none;
        transition: opacity .15s ease;
    }

    .history-stat-tile {
        background: #faf7f1;
        border: 1px solid #ece5d8;
        border-radius: 12px;
        padding: 12px 14px;
    }

    .customer-kpi-card {
        background: #ffffff;
        border: 1px solid #e7e1d6;
        border-radius: 16px;
        padding: 20px 22px;
        box-shadow: 0 4px 18px rgb(24 36 28 / 5%);
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
        height: 100%;
    }

    .customer-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgb(24 36 28 / 8%);
        border-color: #d9ccb4;
    }

    .customer-kpi-icon {
        width: 46px;
        height: 46px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .customer-kpi-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #5c6860;
        line-height: 1.3;
    }

    .customer-kpi-value {
        font-size: 26px;
        font-weight: 800;
        letter-spacing: -.02em;
        color: #17221b;
        line-height: 1.15;
    }

    @media (max-width: 991.98px) {
        .customer-card-header {
            padding: 16px 20px;
        }
        .customer-card-body {
            padding: 20px;
        }
    }
</style>
@endpush

@section('content')
@php
    $exportParams = array_filter([
        'search' => $search ?? '',
        'customer_type' => $selectedType ?? '',
        'payment_status' => $selectedPaymentStatus ?? '',
    ], static fn (string $value): bool => $value !== '');

    $totalCustomersCount = (int) ($kpiSummary['total_customers'] ?? 0);
    $newCustomersThisMonth = (int) ($kpiSummary['new_this_month'] ?? 0);
    $outstandingCustomersCount = (int) ($kpiSummary['outstanding_customers_count'] ?? 0);
    $totalBalanceDue = (float) ($kpiSummary['total_balance_due'] ?? 0);
    $hasOutstandingBalance = $totalBalanceDue > 0.004;
@endphp

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="customer-kpi-card d-flex align-items-center gap-3">
            <div class="customer-kpi-icon" style="background: #e9f1ec; color: #1e4433;" aria-hidden="true">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="min-w-0">
                <div class="customer-kpi-label">{{ __('dashboard.kpi_total_customers') }}</div>
                <div class="customer-kpi-value mt-1">{{ number_format($totalCustomersCount) }}</div>
                <div class="small text-muted mt-1">{{ __('dashboard.kpi_all_accounts_registered') }}</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="customer-kpi-card d-flex align-items-center gap-3">
            <div class="customer-kpi-icon" style="background: #f6ecd7; color: #9a670f;" aria-hidden="true">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <div class="min-w-0">
                <div class="customer-kpi-label">{{ __('dashboard.kpi_new_customers_month') }}</div>
                <div class="customer-kpi-value mt-1">{{ number_format($newCustomersThisMonth) }}</div>
                <div class="small text-muted mt-1">{{ now()->locale(app()->getLocale())->translatedFormat('F Y') }}</div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="customer-kpi-card d-flex align-items-center gap-3">
            <div class="customer-kpi-icon" style="background: {{ $hasOutstandingBalance ? '#fef2f2' : '#eef6f1' }}; color: {{ $hasOutstandingBalance ? '#b42318' : '#1e6a45' }};" aria-hidden="true">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div class="min-w-0 flex-grow-1">
                <div class="customer-kpi-label">{{ __('dashboard.kpi_outstanding_customers') }}</div>
                <div class="d-flex align-items-baseline flex-wrap gap-2 mt-1">
                    <span class="customer-kpi-value {{ $hasOutstandingBalance ? 'text-danger' : '' }}">{{ number_format($outstandingCustomersCount) }}</span>
                    <span class="balance-badge {{ $hasOutstandingBalance ? 'balance-badge-due' : 'balance-badge-clear' }}">
                        ${{ number_format($totalBalanceDue, 2) }}
                    </span>
                </div>
                <div class="small text-muted mt-1">
                    {{ __('dashboard.kpi_total_balance_due', ['amount' => '$'.number_format($totalBalanceDue, 2)]) }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 align-items-start">
    <div class="col-xl-4 col-lg-5">
        <section class="card customer-card border-0">
            <div class="card-header customer-card-header d-flex justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                          style="width: 34px; height: 34px; background: #f4ead6; color: #1e4433;"
                          aria-hidden="true">
                        <i class="fa-solid {{ isset($customer) ? 'fa-user-pen' : 'fa-user-plus' }}"></i>
                    </span>
                    <h2 class="h5 mb-0 fw-bold">{{ isset($customer) ? __('dashboard.edit_customer') : __('dashboard.add_customer') }}</h2>
                </div>
                @isset($customer)
                    <a href="{{ route('customers.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('dashboard.cancel') }}</a>
                @endisset
            </div>

            <div class="card-body customer-card-body">
                <form id="customerForm"
                      class="customer-form"
                      action="{{ isset($customer) ? route('customers.update', $customer) : route('customers.store') }}"
                      method="POST"
                      novalidate>
                    @csrf
                    @isset($customer)
                        @method('PUT')
                    @endisset

                    <div class="d-flex justify-content-end mb-2">
                        <span class="small text-muted">
                            <span class="text-danger fw-bold" aria-hidden="true">*</span> {{ __('dashboard.required_fields_note') }}
                        </span>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label">
                            {{ __('dashboard.customer_name') }}<span class="text-danger ms-1" aria-hidden="true">*</span>
                        </label>
                        <input id="name"
                               name="name"
                               value="{{ old('name', $customer->name ?? '') }}"
                               maxlength="255"
                               autocomplete="name"
                               class="form-control @error('name') is-invalid @enderror"
                               required>
                        <div class="invalid-feedback">
                            @error('name')
                                {{ $message }}
                            @else
                                {{ __('dashboard.customer_name_required') }}
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="phone" class="form-label">
                                {{ __('dashboard.customer_phone') }}<span class="text-danger ms-1" aria-hidden="true">*</span>
                            </label>
                            <input id="phone"
                                   name="phone"
                                   type="tel"
                                   value="{{ old('phone', $customer->phone ?? '') }}"
                                   maxlength="50"
                                   autocomplete="tel"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   required>
                            <div class="invalid-feedback">
                                @error('phone')
                                    {{ $message }}
                                @else
                                    {{ __('dashboard.customer_phone_required') }}
                                @enderror
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <label for="email" class="form-label">{{ __('dashboard.customer_email') }}</label>
                            <input id="email"
                                   name="email"
                                   type="email"
                                   value="{{ old('email', $customer->email ?? '') }}"
                                   maxlength="255"
                                   autocomplete="email"
                                   class="form-control @error('email') is-invalid @enderror">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    @if ($hasCustomerType ?? false)
                        <div class="mb-3">
                            <label for="customer_type" class="form-label">{{ __('dashboard.customer_type') }}</label>
                            @php
                                $selectedFormType = old('customer_type', $customer->customer_type ?? \App\Models\Customer::TYPE_REGULAR);
                            @endphp
                            <select id="customer_type"
                                    name="customer_type"
                                    class="form-select @error('customer_type') is-invalid @enderror">
                                @foreach (($customerTypes ?? \App\Models\Customer::TYPES) as $typeOption)
                                    <option value="{{ $typeOption }}" @selected($selectedFormType === $typeOption)>
                                        {{ __('dashboard.customer_type_'.$typeOption) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    @if ($hasMapOrTelegram ?? false)
                        <div class="mb-3">
                            <label for="map_or_telegram_link" class="form-label">{{ __('dashboard.customer_map_telegram') }}</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-muted" style="border-color: #ddd7cb; border-top-left-radius: 10px; border-bottom-left-radius: 10px;">
                                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                </span>
                                <input id="map_or_telegram_link"
                                       name="map_or_telegram_link"
                                       type="text"
                                       value="{{ old('map_or_telegram_link', $customer->map_or_telegram_link ?? '') }}"
                                       maxlength="500"
                                       placeholder="{{ __('dashboard.customer_map_telegram_placeholder') }}"
                                       class="form-control @error('map_or_telegram_link') is-invalid @enderror"
                                       style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                                @error('map_or_telegram_link')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text small">{{ __('dashboard.customer_map_telegram_help') }}</div>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="address" class="form-label">{{ __('dashboard.customer_address') }}</label>
                        <textarea id="address"
                                  name="address"
                                  rows="2"
                                  maxlength="2000"
                                  class="form-control @error('address') is-invalid @enderror">{{ old('address', $customer->address ?? '') }}</textarea>
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label">{{ __('dashboard.customer_notes') }}</label>
                        <textarea id="notes"
                                  name="notes"
                                  rows="2"
                                  maxlength="2000"
                                  class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $customer->notes ?? '') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-forest-brand w-100 d-inline-flex align-items-center justify-content-center gap-2">
                        <i class="fa-solid {{ isset($customer) ? 'fa-floppy-disk' : 'fa-user-plus' }}" aria-hidden="true"></i>
                        <span>{{ isset($customer) ? __('dashboard.save_changes') : __('dashboard.save_customer_btn') }}</span>
                    </button>
                </form>
            </div>
        </section>
    </div>

    <div class="col-xl-8 col-lg-7">
        <section class="card customer-card border-0">
            <div class="card-header customer-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h2 class="h5 mb-0 fw-bold">{{ __('dashboard.customer_directory') }}</h2>
                    <span class="small text-muted">{{ __('dashboard.customer_directory_subtitle') }}</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span id="customerTotalBadge" class="badge rounded-pill bg-light text-secondary border px-3 py-2">
                        {{ __('dashboard.items_count', ['count' => number_format($customers->total())]) }}
                    </span>
                    <a id="exportCustomersBtn"
                       href="{{ route('customers.export', $exportParams) }}"
                       class="btn btn-export-brand d-inline-flex align-items-center gap-2">
                        <i class="fa-solid fa-file-csv" aria-hidden="true"></i>
                        <span>{{ __('dashboard.customer_export_csv') }}</span>
                    </a>
                </div>
            </div>

            <div class="card-body customer-card-body">
                <form id="customerFilterForm" action="{{ route('customers.index') }}" method="GET" class="customer-toolbar mb-4">
                    <div class="row g-2 align-items-center">
                        <div class="col-xl-5 col-md-12">
                            <label for="customerSearch" class="visually-hidden">{{ __('dashboard.customer_search_placeholder') }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white text-muted border-end-0 rounded-start-3">
                                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                </span>
                                <input id="customerSearch"
                                       type="search"
                                       name="search"
                                       value="{{ $search ?? '' }}"
                                       placeholder="{{ __('dashboard.customer_search_placeholder') }}"
                                       autocomplete="off"
                                       class="form-control border-start-0 ps-0 bg-white">
                            </div>
                        </div>

                        @if ($hasCustomerType ?? false)
                            <div class="col-xl-3 col-sm-6">
                                <label for="customerTypeFilter" class="visually-hidden">{{ __('dashboard.customer_type') }}</label>
                                <select id="customerTypeFilter" name="customer_type" class="form-select form-select-sm bg-white">
                                    <option value="">{{ __('dashboard.customer_type_all') }}</option>
                                    @foreach (($customerTypes ?? \App\Models\Customer::TYPES) as $typeOption)
                                        <option value="{{ $typeOption }}" @selected(($selectedType ?? '') === $typeOption)>
                                            {{ __('dashboard.customer_type_'.$typeOption) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="{{ ($hasCustomerType ?? false) ? 'col-xl-3 col-sm-6' : 'col-xl-5 col-sm-8' }}">
                            <label for="paymentStatusFilter" class="visually-hidden">{{ __('dashboard.customer_payment_status') }}</label>
                            <select id="paymentStatusFilter" name="payment_status" class="form-select form-select-sm bg-white">
                                <option value="">{{ __('dashboard.customer_payment_all') }}</option>
                                <option value="{{ \App\Http\Controllers\CustomerController::PAYMENT_STATUS_HAS_BALANCE_DUE }}"
                                    @selected(($selectedPaymentStatus ?? '') === \App\Http\Controllers\CustomerController::PAYMENT_STATUS_HAS_BALANCE_DUE)>
                                    {{ __('dashboard.customer_payment_due') }}
                                </option>
                            </select>
                        </div>

                        <div class="{{ ($hasCustomerType ?? false) ? 'col-xl-1 col-12' : 'col-xl-2 col-sm-4' }} d-flex justify-content-end gap-1">
                            <button type="submit" class="btn btn-sm btn-forest-brand py-1 px-2 d-xl-none flex-grow-1">
                                {{ __('dashboard.filter') }}
                            </button>
                            <a id="resetCustomerFiltersBtn"
                               href="{{ route('customers.index') }}"
                               class="btn btn-sm btn-outline-secondary bg-white"
                               title="{{ __('dashboard.reset') }}">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </form>

                <div id="customerDirectoryContainer">
                    @include('customers.partials.directory-table')
                </div>
            </div>
        </section>
    </div>
</div>

{{-- Customer Purchase History Modal --}}
<div class="modal fade" id="customerHistoryModal" tabindex="-1" aria-labelledby="customerHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-bottom px-4 py-3" style="background: #faf7f1; border-top-left-radius: 16px; border-top-right-radius: 16px;">
                <div>
                    <h3 class="modal-title h5 fw-bold mb-0" id="customerHistoryModalLabel">{{ __('dashboard.customer_history_title') }}</h3>
                    <div id="historyCustomerMeta" class="small text-muted mt-1"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('dashboard.close') }}"></button>
            </div>
            <div class="modal-body p-4">
                <div id="historyLoadingState" class="text-center py-5">
                    <div class="spinner-border text-success" role="status"></div>
                    <div class="small text-muted mt-2">{{ __('dashboard.loading_history') }}</div>
                </div>

                <div id="historyErrorState" class="alert alert-danger d-none mb-0" role="alert">
                    {{ __('dashboard.history_load_error') }}
                </div>

                <div id="historyContentState" class="d-none">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-4">
                            <div class="history-stat-tile">
                                <div class="small text-muted">{{ __('dashboard.customer_sales') }}</div>
                                <div id="historyOrdersCount" class="h5 fw-bold mb-0 mt-1">0</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="history-stat-tile">
                                <div class="small text-muted">{{ __('dashboard.customer_total_spent') }}</div>
                                <div id="historyTotalSpent" class="h5 fw-bold mb-0 mt-1 text-dark">$0.00</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="history-stat-tile">
                                <div class="small text-muted">{{ __('dashboard.customer_balance_due') }}</div>
                                <div id="historyBalanceDue" class="h5 fw-bold mb-0 mt-1">$0.00</div>
                            </div>
                        </div>
                    </div>

                    <div id="historyEmptyState" class="text-center py-4 text-muted d-none">
                        <i class="fa-solid fa-receipt fa-2x mb-2 opacity-50" aria-hidden="true"></i>
                        <div class="small">{{ __('dashboard.customer_no_invoices') }}</div>
                    </div>

                    <div id="historyTableWrapper" class="table-responsive d-none">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('dashboard.col_invoice') }}</th>
                                    <th>{{ __('dashboard.col_date') }}</th>
                                    <th class="text-end">{{ __('dashboard.col_total') }}</th>
                                    <th class="text-end">{{ __('dashboard.col_paid') }}</th>
                                    <th class="text-end">{{ __('dashboard.customer_balance_due') }}</th>
                                    <th>{{ __('dashboard.col_status') }}</th>
                                    <th class="text-end">{{ __('dashboard.col_action') }}</th>
                                </tr>
                            </thead>
                            <tbody id="historyOrdersBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('dashboard.close') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- Delete Customer Confirmation Modal --}}
<div class="modal fade" id="deleteCustomerModal" tabindex="-1" aria-labelledby="deleteCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-bottom px-4 py-3">
                <h3 class="modal-title h5 fw-bold text-danger mb-0" id="deleteCustomerModalLabel">
                    <i class="fa-solid fa-triangle-exclamation me-2" aria-hidden="true"></i>{{ __('dashboard.customer_delete_confirm_title') }}
                </h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('dashboard.close') }}"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <p class="mb-2">
                    {{ __('dashboard.customer_delete_confirm_body') }}
                    <strong id="deleteCustomerName"></strong>?
                </p>
                <div id="deleteCustomerOrdersWarning" class="alert alert-warning small py-2 px-3 d-none mb-0">
                    <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>
                    {{ __('dashboard.customer_delete_orders_note') }}
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('dashboard.cancel') }}</button>
                <form id="deleteCustomerForm" method="POST" action="#">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger px-3 fw-semibold">
                        <i class="fa-solid fa-trash-can me-1" aria-hidden="true"></i>{{ __('dashboard.customer_delete') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const customerForm = document.getElementById('customerForm');
    if (customerForm) {
        const nameInput = document.getElementById('name');
        const phoneInput = document.getElementById('phone');
        const emailInput = document.getElementById('email');

        const validateRequiredField = (input) => {
            if (!input) return true;
            const valid = input.value.trim().length > 0;
            input.classList.toggle('is-invalid', !valid);
            return valid;
        };

        const validateEmailField = (input) => {
            if (!input) return true;
            const value = input.value.trim();
            const valid = value === '' || input.checkValidity();
            input.classList.toggle('is-invalid', !valid);
            return valid;
        };

        nameInput?.addEventListener('input', () => validateRequiredField(nameInput));
        phoneInput?.addEventListener('input', () => validateRequiredField(phoneInput));
        emailInput?.addEventListener('input', () => validateEmailField(emailInput));

        customerForm.addEventListener('submit', (event) => {
            const nameValid = validateRequiredField(nameInput);
            const phoneValid = validateRequiredField(phoneInput);
            const emailValid = validateEmailField(emailInput);

            if (!nameValid || !phoneValid || !emailValid) {
                event.preventDefault();
                event.stopPropagation();
                if (!nameValid) {
                    nameInput?.focus();
                } else if (!phoneValid) {
                    phoneInput?.focus();
                } else {
                    emailInput?.focus();
                }
            }
        });
    }

    const filterForm = document.getElementById('customerFilterForm');
    const searchInput = document.getElementById('customerSearch');
    const typeSelect = document.getElementById('customerTypeFilter');
    const paymentSelect = document.getElementById('paymentStatusFilter');
    const directoryContainer = document.getElementById('customerDirectoryContainer');
    const totalBadge = document.getElementById('customerTotalBadge');
    const exportBtn = document.getElementById('exportCustomersBtn');
    const resetBtn = document.getElementById('resetCustomerFiltersBtn');

    const historyModalEl = document.getElementById('customerHistoryModal');
    const deleteModalEl = document.getElementById('deleteCustomerModal');

    let debounceTimer = null;
    let activeController = null;

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const buildQueryUrl = (pageUrl = null) => {
        const url = new URL(pageUrl || filterForm.action, window.location.origin);
        if (!pageUrl) {
            url.search = '';
            const search = (searchInput?.value || '').trim();
            const type = typeSelect?.value || '';
            const payment = paymentSelect?.value || '';
            if (search !== '') url.searchParams.set('search', search);
            if (type !== '') url.searchParams.set('customer_type', type);
            if (payment !== '') url.searchParams.set('payment_status', payment);
        }
        return url;
    };

    const fetchDirectory = async (pageUrl = null) => {
        if (!directoryContainer || !filterForm) return;

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        const targetUrl = buildQueryUrl(pageUrl);
        const fetchUrl = new URL(targetUrl.toString());
        fetchUrl.searchParams.set('partial', '1');

        directoryContainer.classList.add('directory-loading');

        try {
            const response = await fetch(fetchUrl.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                signal: activeController.signal,
            });

            if (!response.ok) {
                throw new Error('Failed to load directory');
            }

            const data = await response.json();
            directoryContainer.innerHTML = data.table_html;
            if (totalBadge && data.total_label) {
                totalBadge.textContent = data.total_label;
            }
            if (exportBtn && data.export_url) {
                exportBtn.setAttribute('href', data.export_url);
            }

            window.history.replaceState({}, '', targetUrl.toString());
        } catch (err) {
            if (err.name !== 'AbortError') {
                window.location.href = targetUrl.toString();
            }
        } finally {
            directoryContainer.classList.remove('directory-loading');
        }
    };

    if (filterForm) {
        filterForm.addEventListener('submit', (event) => {
            event.preventDefault();
            fetchDirectory();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => fetchDirectory(), 280);
        });
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', () => fetchDirectory());
    }

    if (paymentSelect) {
        paymentSelect.addEventListener('change', () => fetchDirectory());
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', (event) => {
            event.preventDefault();
            if (searchInput) searchInput.value = '';
            if (typeSelect) typeSelect.value = '';
            if (paymentSelect) paymentSelect.value = '';
            fetchDirectory();
        });
    }

    // Event delegation for pagination, View History, and Delete buttons
    if (directoryContainer) {
        directoryContainer.addEventListener('click', async (event) => {
            const pageLink = event.target.closest('.customer-pagination-links a.page-link');
            if (pageLink && pageLink.href) {
                event.preventDefault();
                fetchDirectory(pageLink.href);
                return;
            }

            const historyBtn = event.target.closest('.js-view-history');
            if (historyBtn && historyModalEl) {
                openHistoryModal(historyBtn.dataset.historyUrl, historyBtn.dataset.customerName);
                return;
            }

            const deleteBtn = event.target.closest('.js-delete-customer');
            if (deleteBtn && deleteModalEl) {
                openDeleteModal(
                    deleteBtn.dataset.deleteUrl,
                    deleteBtn.dataset.customerName,
                    Number(deleteBtn.dataset.ordersCount || 0)
                );
            }
        });
    }

    const statusBadgeClass = (paymentStatus) => {
        switch (paymentStatus) {
            case 'paid':
                return 'bg-success-subtle text-success border border-success-subtle';
            case 'partial':
                return 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
            case 'cancelled':
                return 'bg-secondary-subtle text-secondary border border-secondary-subtle';
            default:
                return 'bg-danger-subtle text-danger border border-danger-subtle';
        }
    };

    const openHistoryModal = async (url, fallbackName) => {
        const modal = bootstrap.Modal.getOrCreateInstance(historyModalEl);
        const titleEl = document.getElementById('customerHistoryModalLabel');
        const metaEl = document.getElementById('historyCustomerMeta');
        const loadingEl = document.getElementById('historyLoadingState');
        const errorEl = document.getElementById('historyErrorState');
        const contentEl = document.getElementById('historyContentState');
        const emptyEl = document.getElementById('historyEmptyState');
        const tableWrapper = document.getElementById('historyTableWrapper');
        const tbody = document.getElementById('historyOrdersBody');

        titleEl.textContent = fallbackName || @json(__('dashboard.customer_history_title'));
        metaEl.textContent = '';
        loadingEl.classList.remove('d-none');
        errorEl.classList.add('d-none');
        contentEl.classList.add('d-none');
        tbody.innerHTML = '';

        modal.show();

        try {
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error('History request failed');
            }

            const payload = await response.json();
            const c = payload.customer || {};
            const orders = Array.isArray(payload.orders) ? payload.orders : [];

            titleEl.textContent = c.name || fallbackName || '';
            const metaParts = [];
            if (c.type_label) metaParts.push(c.type_label);
            if (c.phone) metaParts.push(c.phone);
            if (c.email) metaParts.push(c.email);
            metaEl.textContent = metaParts.join(' • ');

            document.getElementById('historyOrdersCount').textContent = String(c.orders_count ?? 0);
            document.getElementById('historyTotalSpent').textContent = '$' + (c.total_spent || '0.00');

            const balanceEl = document.getElementById('historyBalanceDue');
            balanceEl.textContent = '$' + (c.balance_due || '0.00');
            balanceEl.className = 'h5 fw-bold mb-0 mt-1 ' + ((c.balance_due_cents ?? 0) > 0 ? 'text-danger' : 'text-success');

            if (orders.length === 0) {
                emptyEl.classList.remove('d-none');
                tableWrapper.classList.add('d-none');
            } else {
                emptyEl.classList.add('d-none');
                tableWrapper.classList.remove('d-none');

                tbody.innerHTML = orders.map((order) => {
                    const dueClass = (order.balance_due_cents ?? 0) > 0 ? 'text-danger fw-semibold' : 'text-muted';
                    return `
                        <tr>
                            <td class="fw-semibold">${escapeHtml(order.invoice_number)}</td>
                            <td class="small text-muted text-nowrap">${escapeHtml(order.created_at)}</td>
                            <td class="text-end text-nowrap">$${escapeHtml(order.net_total)}</td>
                            <td class="text-end text-nowrap">$${escapeHtml(order.amount_paid)}</td>
                            <td class="text-end text-nowrap ${dueClass}">$${escapeHtml(order.balance_due)}</td>
                            <td>
                                <span class="badge rounded-pill ${statusBadgeClass(order.payment_status)}">
                                    ${escapeHtml(order.payment_status_label)}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="${escapeHtml(order.url)}" class="btn btn-sm btn-forest-outline py-0 px-2">
                                    ${escapeHtml(@json(__('dashboard.view')))}
                                </a>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            loadingEl.classList.add('d-none');
            contentEl.classList.remove('d-none');
        } catch (err) {
            loadingEl.classList.add('d-none');
            errorEl.classList.remove('d-none');
        }
    };

    const openDeleteModal = (deleteUrl, customerName, ordersCount) => {
        const modal = bootstrap.Modal.getOrCreateInstance(deleteModalEl);
        document.getElementById('deleteCustomerName').textContent = customerName || '';
        document.getElementById('deleteCustomerForm').setAttribute('action', deleteUrl || '#');

        const warningEl = document.getElementById('deleteCustomerOrdersWarning');
        if (ordersCount > 0) {
            warningEl.classList.remove('d-none');
        } else {
            warningEl.classList.add('d-none');
        }

        modal.show();
    };
})();
</script>
@endpush

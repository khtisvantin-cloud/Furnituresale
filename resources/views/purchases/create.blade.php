@extends('layouts.admin')

@section('page-title', __('dashboard.title_receive_purchase'))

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
        padding: 10px 18px;
        font-weight: 600;
        font-size: 13.5px;
        transition: all .18s ease;
    }

    .btn-pur-forest:hover,
    .btn-pur-forest:focus-visible {
        background: #163527;
        border-color: #d9b574;
        color: #f9eed4;
    }

    .btn-pur-forest:disabled {
        background: #8fa399;
        border-color: #8fa399;
        color: #ffffff;
    }

    .btn-pur-outline {
        background: #f9f2e3;
        color: #1e4433;
        border: 1px solid #dec798;
        border-radius: 10px;
        font-weight: 600;
        font-size: 13px;
        padding: 7px 14px;
        transition: all .15s ease;
    }

    .btn-pur-outline:hover {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
    }

    .pur-info-box {
        background: #f7f4ec;
        border: 1px solid #e3dac7;
        border-radius: 10px;
        color: #3d4a42;
        padding: 12px 14px;
        font-size: 13px;
    }

    .pur-inline-link {
        color: #1e4433;
        font-weight: 600;
        font-size: 13px;
        text-decoration: none;
    }

    .pur-inline-link:hover {
        color: #163527;
        text-decoration: underline;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <form action="{{ route('purchases.store') }}" method="POST">
        @csrf
        <div class="row g-4">
            <div class="col-lg-8">
                <section class="card pur-card border-0">
                    <div class="card-header pur-card-header d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                              style="width: 32px; height: 32px; background: #f4ead6; color: #1e4433;"
                              aria-hidden="true">
                            <i class="fa-solid fa-box-open"></i>
                        </span>
                        <h2 class="h6 mb-0 fw-bold">{{ __('dashboard.pur_items_received') }}</h2>
                    </div>
                    <div class="card-body p-4">
                        <div id="purchase-items" class="vstack gap-3">
                            <div class="row g-2 align-items-end purchase-item">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">{{ __('dashboard.pur_product_label') }}</label>
                                    <select name="items[0][product_id]" class="form-select" required>
                                        <option value="">{{ __('dashboard.pur_select_product') }}</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}" data-cost="{{ number_format((float) $product->price, 2, '.', '') }}">
                                                {{ $product->name }} ({{ __('dashboard.pur_current_stock', ['stock' => $product->stock]) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">{{ __('dashboard.pur_quantity_label') }}</label>
                                    <input name="items[0][quantity]" type="number" min="1" value="1" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">{{ __('dashboard.pur_unit_cost_label') }}</label>
                                    <input name="items[0][unit_cost]" type="number" min="0" max="99999999.99" step="0.01" value="0.00" class="form-control unit-cost" required>
                                </div>
                                <div class="col-md-1">
                                    <button type="button" class="btn btn-outline-danger remove-item" aria-label="{{ __('dashboard.pur_remove_item') }}">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <button id="add-purchase-item" type="button" class="btn btn-pur-outline mt-3">
                            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> {{ __('dashboard.pur_add_item_btn') }}
                        </button>
                        <template id="purchase-item-template">
                            <div class="row g-2 align-items-end purchase-item">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">{{ __('dashboard.pur_product_label') }}</label>
                                    <select name="items[__INDEX__][product_id]" class="form-select" required>
                                        <option value="">{{ __('dashboard.pur_select_product') }}</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}" data-cost="{{ number_format((float) $product->price, 2, '.', '') }}">
                                                {{ $product->name }} ({{ __('dashboard.pur_current_stock', ['stock' => $product->stock]) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">{{ __('dashboard.pur_quantity_label') }}</label>
                                    <input name="items[__INDEX__][quantity]" type="number" min="1" value="1" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">{{ __('dashboard.pur_unit_cost_label') }}</label>
                                    <input name="items[__INDEX__][unit_cost]" type="number" min="0" max="99999999.99" step="0.01" value="0.00" class="form-control unit-cost" required>
                                </div>
                                <div class="col-md-1">
                                    <button type="button" class="btn btn-outline-danger remove-item" aria-label="{{ __('dashboard.pur_remove_item') }}">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>
            </div>

            <div class="col-lg-4">
                <section class="card pur-card border-0">
                    <div class="card-header pur-card-header d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                              style="width: 32px; height: 32px; background: #f4ead6; color: #1e4433;"
                              aria-hidden="true">
                            <i class="fa-solid fa-file-invoice"></i>
                        </span>
                        <h2 class="h6 mb-0 fw-bold">{{ __('dashboard.pur_receipt_details') }}</h2>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="supplier_id" class="form-label small fw-semibold mb-0">{{ __('dashboard.pur_supplier_label') }}</label>
                                <button type="button" class="btn btn-link btn-sm p-0 pur-inline-link" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
                                    <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>{{ __('dashboard.sup_add_title') }}
                                </button>
                            </div>
                            <select id="supplier_id" name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror" required>
                                <option value="">{{ __('dashboard.pur_select_supplier') }}</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected(old('supplier_id', request('supplier_id')) == $supplier->id)>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                            @error('supplier_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($suppliers->isEmpty())
                                <div class="form-text text-danger">
                                    {{ __('dashboard.pur_no_supplier_warning') }}
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="reference" class="form-label small fw-semibold">{{ __('dashboard.pur_reference_label') }}</label>
                            <input id="reference" name="reference" value="{{ old('reference') }}" maxlength="255"
                                   class="form-control @error('reference') is-invalid @enderror"
                                   placeholder="{{ __('dashboard.pur_reference_placeholder') }}">
                            @error('reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label small fw-semibold">{{ __('dashboard.sup_notes') }}</label>
                            <textarea id="notes" name="notes" rows="3" maxlength="2000"
                                      class="form-control @error('notes') is-invalid @enderror"
                                      placeholder="{{ __('dashboard.sup_notes_placeholder') }}">{{ old('notes') }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="pur-info-box mb-3">
                            <i class="fa-solid fa-circle-info me-1" style="color: #1e4433;" aria-hidden="true"></i>
                            {{ __('dashboard.pur_stock_info_alert') }}
                        </div>

                        <button type="submit" class="btn btn-pur-forest w-100" @disabled($suppliers->isEmpty() || $products->isEmpty())>
                            <i class="fa-solid fa-check me-1" aria-hidden="true"></i>
                            {{ __('dashboard.pur_receive_btn') }}
                        </button>
                        <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary w-100 mt-2" style="border-radius: 10px;">
                            {{ __('dashboard.cancel') }}
                        </a>
                    </div>
                </section>
            </div>
        </div>
    </form>
</div>

<div class="modal fade" id="addSupplierModal" tabindex="-1" aria-labelledby="addSupplierModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px; border: 1px solid #e7e1d6;">
            <form action="{{ route('suppliers.store') }}" method="POST">
                @csrf
                <input type="hidden" name="redirect_to" value="purchases.create">
                <div class="modal-header" style="border-bottom: 1px solid #f0ebe2;">
                    <h2 class="modal-title fs-5 fw-bold" id="addSupplierModalLabel">{{ __('dashboard.sup_add_title') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('dashboard.cancel') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="supplier-name" class="form-label small fw-semibold">{{ __('dashboard.sup_company_name') }}</label>
                        <input id="supplier-name" name="name" value="{{ old('name') }}" maxlength="255" class="form-control"
                               placeholder="{{ __('dashboard.sup_company_placeholder') }}" required>
                    </div>
                    <div class="mb-3">
                        <label for="supplier-contact-name" class="form-label small fw-semibold">{{ __('dashboard.sup_contact_person') }}</label>
                        <input id="supplier-contact-name" name="contact_name" value="{{ old('contact_name') }}" maxlength="255" class="form-control"
                               placeholder="{{ __('dashboard.sup_contact_placeholder') }}">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="supplier-phone" class="form-label small fw-semibold">{{ __('dashboard.sup_phone') }}</label>
                            <input id="supplier-phone" name="phone" value="{{ old('phone') }}" maxlength="50" class="form-control"
                                   placeholder="{{ __('dashboard.sup_phone_placeholder') }}">
                        </div>
                        <div class="col-md-6">
                            <label for="supplier-email" class="form-label small fw-semibold">{{ __('dashboard.sup_email') }}</label>
                            <input id="supplier-email" name="email" type="email" value="{{ old('email') }}" maxlength="255" class="form-control"
                                   placeholder="{{ __('dashboard.sup_email_placeholder') }}">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="supplier-address" class="form-label small fw-semibold">{{ __('dashboard.sup_address') }}</label>
                        <textarea id="supplier-address" name="address" rows="2" maxlength="2000" class="form-control"
                                  placeholder="{{ __('dashboard.sup_address_placeholder') }}">{{ old('address') }}</textarea>
                    </div>
                    <div>
                        <label for="supplier-notes" class="form-label small fw-semibold">{{ __('dashboard.sup_notes') }}</label>
                        <textarea id="supplier-notes" name="notes" rows="2" maxlength="2000" class="form-control"
                                  placeholder="{{ __('dashboard.sup_notes_placeholder') }}">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #f0ebe2;">
                    <button type="button" class="btn btn-outline-secondary" style="border-radius: 10px;" data-bs-dismiss="modal">{{ __('dashboard.cancel') }}</button>
                    <button type="submit" class="btn btn-pur-forest">{{ __('dashboard.sup_add_btn') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if ($errors->hasAny(['name', 'contact_name', 'phone', 'email', 'address', 'notes']))
<script>
    const addSupplierModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('addSupplierModal'));
    addSupplierModal.show();
</script>
@endif
@endpush

@push('scripts')
<script>
    (function () {
        const items = document.getElementById('purchase-items');
        const template = document.getElementById('purchase-item-template');
        let nextIndex = 1;

        document.getElementById('add-purchase-item').addEventListener('click', function () {
            items.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__INDEX__/g, String(nextIndex++)));
        });

        items.addEventListener('change', function (event) {
            if (event.target.matches('select')) {
                const costInput = event.target.closest('.purchase-item').querySelector('.unit-cost');
                const cost = event.target.selectedOptions[0]?.dataset.cost;
                if (cost) {
                    costInput.value = cost;
                }
            }
        });

        items.addEventListener('click', function (event) {
            const button = event.target.closest('.remove-item');
            if (button && items.querySelectorAll('.purchase-item').length > 1) {
                button.closest('.purchase-item').remove();
            }
        });
    })();
</script>
@endpush

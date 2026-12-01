@extends('layouts.admin')

@section('page-title', 'Receive Purchase')

@section('content')
<form action="{{ route('purchases.store') }}" method="POST">
    @csrf
    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h5 mb-0 fw-bold">Items received</h2></div>
                <div class="card-body">
                    <div id="purchase-items" class="vstack gap-3">
                        <div class="row g-2 align-items-end purchase-item">
                            <div class="col-md-6">
                                <label class="form-label">Product</label>
                                <select name="items[0][product_id]" class="form-select" required>
                                    <option value="">Select a product</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" data-cost="{{ number_format((float) $product->price, 2, '.', '') }}">
                                            {{ $product->name }} (current stock: {{ $product->stock }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Quantity</label>
                                <input name="items[0][quantity]" type="number" min="1" value="1" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Unit cost (USD)</label>
                                <input name="items[0][unit_cost]" type="number" min="0" max="99999999.99" step="0.01" value="0.00" class="form-control unit-cost" required>
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-outline-danger remove-item" aria-label="Remove item">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <button id="add-purchase-item" type="button" class="btn btn-outline-primary btn-sm mt-3">
                        <i class="fa-solid fa-plus me-1"></i> Add another item
                    </button>
                    <template id="purchase-item-template">
                        <div class="row g-2 align-items-end purchase-item">
                            <div class="col-md-6">
                                <label class="form-label">Product</label>
                                <select name="items[__INDEX__][product_id]" class="form-select" required>
                                    <option value="">Select a product</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" data-cost="{{ number_format((float) $product->price, 2, '.', '') }}">
                                            {{ $product->name }} (current stock: {{ $product->stock }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Quantity</label>
                                <input name="items[__INDEX__][quantity]" type="number" min="1" value="1" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Unit cost (USD)</label>
                                <input name="items[__INDEX__][unit_cost]" type="number" min="0" max="99999999.99" step="0.01" value="0.00" class="form-control unit-cost" required>
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-outline-danger remove-item" aria-label="Remove item">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h5 mb-0 fw-bold">Receipt details</h2></div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="supplier_id" class="form-label">Supplier</label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
                                <i class="fa-solid fa-plus me-1"></i>Add supplier
                            </button>
                        </div>
                        <select id="supplier_id" name="supplier_id" class="form-select" required>
                            <option value="">Select a supplier</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(old('supplier_id', request('supplier_id')) == $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        @if ($suppliers->isEmpty())
                            <div class="form-text text-danger">
                                Add a supplier before receiving a purchase.
                            </div>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label for="reference" class="form-label">Supplier invoice / reference</label>
                        <input id="reference" name="reference" value="{{ old('reference') }}" maxlength="255" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="2000" class="form-control">{{ old('notes') }}</textarea>
                    </div>
                    <div class="alert alert-info small">
                        Stock is increased immediately when this receipt is saved. Enter the supplier's cost for each item.
                    </div>
                    <button type="submit" class="btn btn-primary w-100" @disabled($suppliers->isEmpty() || $products->isEmpty())>Receive purchase</button>
                    <a href="{{ route('purchases.index') }}" class="btn btn-link w-100 mt-2">Cancel</a>
                </div>
            </section>
        </div>
    </div>
</form>

<div class="modal fade" id="addSupplierModal" tabindex="-1" aria-labelledby="addSupplierModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('suppliers.store') }}" method="POST">
                @csrf
                <input type="hidden" name="redirect_to" value="purchases.create">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="addSupplierModalLabel">Add supplier</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="supplier-name" class="form-label">Company name</label>
                        <input id="supplier-name" name="name" value="{{ old('name') }}" maxlength="255" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="supplier-contact-name" class="form-label">Contact person</label>
                        <input id="supplier-contact-name" name="contact_name" value="{{ old('contact_name') }}" maxlength="255" class="form-control">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="supplier-phone" class="form-label">Phone</label>
                            <input id="supplier-phone" name="phone" value="{{ old('phone') }}" maxlength="50" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label for="supplier-email" class="form-label">Email</label>
                            <input id="supplier-email" name="email" type="email" value="{{ old('email') }}" maxlength="255" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="supplier-address" class="form-label">Address</label>
                        <textarea id="supplier-address" name="address" rows="2" maxlength="2000" class="form-control">{{ old('address') }}</textarea>
                    </div>
                    <div>
                        <label for="supplier-notes" class="form-label">Notes</label>
                        <textarea id="supplier-notes" name="notes" rows="2" maxlength="2000" class="form-control">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add supplier</button>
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

@extends('layouts.admin')

@section('page-title', 'Edit product')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header py-3" style="background: #e8d9bc; color: #172720;">
                    <h5 class="mb-0 fw-bold"><i class="fa-solid fa-pen-to-square me-2" aria-hidden="true"></i>Edit Product Information</h5>
                </div>
                <div class="card-body p-4">
                    @unless ($hasReorderLevel)
                        <div class="alert alert-warning">
                            This database uses the default low-stock alert of {{ \App\Models\Product::DEFAULT_REORDER_LEVEL }} units. Apply the new migration to set a different alert level for each product.
                        </div>
                    @endunless

                    <form action="{{ route('showroom.update', $product->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-bold" for="name">Product Name</label>
                            <input id="name" type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $product->name) }}" required maxlength="255">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3 mb-3">
                            @if ($hasSkuColumn)
                                <div class="col-md-6">
                                    <label class="form-label fw-bold" for="sku">SKU</label>
                                    <input id="sku" type="text" name="sku" class="form-control @error('sku') is-invalid @enderror" value="{{ old('sku', $product->sku) }}" maxlength="100" autocomplete="off" placeholder="{{ $product->displaySku() }}">
                                    <div class="form-text">Optional. Defaults to {{ 'SKU-'.str_pad((string) $product->id, 4, '0', STR_PAD_LEFT) }} if blank.</div>
                                    @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endif

                            @if ($hasBarcodeColumn)
                                <div class="{{ $hasSkuColumn ? 'col-md-6' : 'col-12' }}">
                                    <label class="form-label fw-bold" for="barcode">Barcode</label>
                                    <input id="barcode" type="text" name="barcode" class="form-control @error('barcode') is-invalid @enderror" value="{{ old('barcode', $product->barcode) }}" maxlength="100" autocomplete="off">
                                    <div class="form-text">Optional. Must be unique for each product.</div>
                                    @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold" for="category_id">Category</label>
                            <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                                <option value="">Uncategorized</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold" for="image">Product Image</label>
                            <input id="image" type="file" name="image" class="form-control mb-2 @error('image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                            @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror

                            <div class="mt-2 d-flex align-items-center gap-3">
                                @include('showroom.partials.product-image', ['product' => $product, 'width' => 72, 'height' => 72])
                                <span class="text-muted small">{{ $product->image ? 'Current product image (fallback shown if file missing)' : 'No image uploaded yet' }}</span>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="{{ $hasDiscountColumn ? 'col-md-6' : 'col-12' }}">
                                <label class="form-label fw-bold" for="price">Regular Price ($)</label>
                                <input id="price" type="number" step="0.01" min="0" name="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $product->price) }}" required>
                                @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            @if ($hasDiscountColumn)
                                <div class="col-md-6">
                                    <label class="form-label fw-bold" for="discount_percent">Discount (%)</label>
                                    <input id="discount_percent" type="number" step="0.01" min="0" max="100" name="discount_percent" class="form-control @error('discount_percent') is-invalid @enderror" value="{{ old('discount_percent', $product->discount_percent ?? '0.00') }}">
                                    <div id="edit-final-price-preview" class="form-text text-success fw-semibold"></div>
                                    @error('discount_percent')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endif
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="{{ $hasReorderLevel ? 'col-md-6' : 'col-12' }}">
                                <label class="form-label fw-bold" for="stock">Stock Quantity</label>
                                <input id="stock" type="number" min="0" name="stock" class="form-control @error('stock') is-invalid @enderror" value="{{ old('stock', $product->stock) }}" required>
                                @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            @if ($hasReorderLevel)
                                <div class="col-md-6">
                                    <label class="form-label fw-bold" for="reorder_level">Alert when stock reaches</label>
                                    <input id="reorder_level" type="number" min="0" max="100000" name="reorder_level" class="form-control @error('reorder_level') is-invalid @enderror" value="{{ old('reorder_level', $product->reorder_level ?? \App\Models\Product::DEFAULT_REORDER_LEVEL) }}" required>
                                    <div class="form-text">The dashboard will alert when stock is at or below this quantity.</div>
                                    @error('reorder_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold" for="stock_adjustment_reason">Stock adjustment reason</label>
                            <input id="stock_adjustment_reason" type="text" name="stock_adjustment_reason" class="form-control @error('stock_adjustment_reason') is-invalid @enderror" value="{{ old('stock_adjustment_reason') }}" maxlength="500" placeholder="Required only when changing stock">
                            <div class="form-text">Explain why stock is being added or removed.</div>
                            @error('stock_adjustment_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold" for="description">Product Details / Description</label>
                            <textarea id="description" name="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $product->description) }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('showroom.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary" style="background:#244b3a;border-color:#244b3a;">Update Product</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const priceInput = document.getElementById('price');
        const discountInput = document.getElementById('discount_percent');
        const preview = document.getElementById('edit-final-price-preview');
        if (!priceInput || !discountInput || !preview) {
            return;
        }
        const updatePreview = () => {
            const price = parseFloat(priceInput.value) || 0;
            const discount = Math.min(100, Math.max(0, parseFloat(discountInput.value) || 0));
            if (price > 0 && discount > 0) {
                const net = (price - price * (discount / 100)).toFixed(2);
                preview.textContent = `Selling price after ${discount}% discount: $${net}`;
            } else {
                preview.textContent = '';
            }
        };
        priceInput.addEventListener('input', updatePreview);
        discountInput.addEventListener('input', updatePreview);
        updatePreview();
    })();
</script>
@endpush

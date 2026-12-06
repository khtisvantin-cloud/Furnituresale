<form action="{{ route('showroom.index') }}" method="GET" id="productFilterForm" class="mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-medium text-secondary mb-1" for="productSearchInput">{{ __('dashboard.search_products') }}</label>
            <input type="search"
                   id="productSearchInput"
                   name="search"
                   class="form-control form-control-sm bg-white"
                   placeholder="{{ $hasBarcodeColumn ? __('dashboard.search_placeholder_barcode') : __('dashboard.search_placeholder_basic') }}"
                   value="{{ $search }}"
                   autocomplete="off">
        </div>
        <div class="col-md-4 col-6">
            <label class="form-label small fw-medium text-secondary mb-1" for="productCategoryFilter">{{ __('dashboard.category') }}</label>
            <select id="productCategoryFilter" name="category_id" class="form-select form-select-sm bg-white">
                <option value="">{{ __('dashboard.all_categories') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 col-6">
            <label class="form-label small fw-medium text-secondary mb-1" for="productStockStatusFilter">{{ __('dashboard.stock_status') }}</label>
            <select id="productStockStatusFilter" name="stock_status" class="form-select form-select-sm bg-white">
                <option value="">{{ __('dashboard.any_status') }}</option>
                <option value="in_stock" @selected(($filters['stock_status'] ?? '') === 'in_stock')>{{ __('dashboard.in_stock') }}</option>
                <option value="low_stock" @selected(($filters['stock_status'] ?? '') === 'low_stock')>{{ __('dashboard.low_stock') }}</option>
                <option value="out_of_stock" @selected(($filters['stock_status'] ?? '') === 'out_of_stock')>{{ __('dashboard.out_of_stock') }}</option>
            </select>
        </div>

        <div class="col-md-4 col-6">
            <label class="form-label small fw-medium text-secondary mb-1" for="productPriceMin">{{ __('dashboard.minimum_price') }}</label>
            <input type="number"
                   id="productPriceMin"
                   name="price_min"
                   class="form-control form-control-sm bg-white"
                   min="0"
                   step="0.01"
                   value="{{ $filters['price_min'] ?? '' }}">
            @error('price_min')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-md-4 col-6">
            <label class="form-label small fw-medium text-secondary mb-1" for="productPriceMax">{{ __('dashboard.maximum_price') }}</label>
            <input type="number"
                   id="productPriceMax"
                   name="price_max"
                   class="form-control form-control-sm bg-white"
                   min="0"
                   step="0.01"
                   value="{{ $filters['price_max'] ?? '' }}">
            @error('price_max')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-md-4 d-flex gap-1 align-items-end">
            <select id="productPerPage" name="per_page" class="form-select form-select-sm bg-white" aria-label="{{ __('dashboard.per_page') }}" style="max-width: 82px;">
                @foreach ([10, 25, 50] as $size)
                    <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 10) === $size)>{{ $size }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm text-white flex-grow-1" style="background:#1e4433;border-color:#1e4433;">{{ __('dashboard.apply') }}</button>
            <a href="{{ route('showroom.index') }}" class="btn btn-outline-secondary btn-sm bg-white" title="{{ __('dashboard.clear_filters') }}" aria-label="{{ __('dashboard.clear_filters') }}">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</form>
